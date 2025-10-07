<?php
/**
 * Sponsorship Manager Class
 * 
 * Handles all sponsorship-related operations and data management
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class AnimalSponsorship_Sponsorship_Manager {

    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
    }

    /**
     * Initialize the sponsorship manager
     */
    public function init() {
        // Add admin menu for managing sponsorships
        add_action('admin_menu', array($this, 'add_admin_menu'));
        
        // Add admin notices for pending payments
        add_action('admin_notices', array($this, 'show_pending_payments_notice'));
        
        // Schedule cleanup of old sponsorship records
        if (!wp_next_scheduled('animal_sponsorship_cleanup')) {
            wp_schedule_event(time(), 'weekly', 'animal_sponsorship_cleanup');
        }
        add_action('animal_sponsorship_cleanup', array($this, 'cleanup_old_records'));
    }

    /**
     * Create a new sponsorship
     * 
     * @param array $data Sponsorship data
     * @return int|WP_Error Sponsorship ID on success, WP_Error on failure
     */
    public function create_sponsorship($data) {
        global $wpdb;

        // Validate required fields
        $required_fields = array('animal_id', 'sponsor_name', 'sponsor_email', 'sponsor_type');
        foreach ($required_fields as $field) {
            if (empty($data[$field])) {
                return new WP_Error('missing_field', sprintf(__('Field %s is required.', 'animal-sponsorship'), $field));
            }
        }

        // Validate animal exists and is not sponsored
        $animal = get_post($data['animal_id']);
        if (!$animal || $animal->post_type !== 'animal') {
            return new WP_Error('invalid_animal', __('Invalid animal ID.', 'animal-sponsorship'));
        }

        $is_sponsored = get_post_meta($data['animal_id'], '_is_sponsored', true);
        if ($is_sponsored) {
            return new WP_Error('already_sponsored', __('This animal is already sponsored.', 'animal-sponsorship'));
        }

        // Validate email
        if (!is_email($data['sponsor_email'])) {
            return new WP_Error('invalid_email', __('Invalid email address.', 'animal-sponsorship'));
        }

        // Validate sponsor type
        $valid_types = array('individual', 'family', 'company');
        if (!in_array($data['sponsor_type'], $valid_types)) {
            return new WP_Error('invalid_sponsor_type', __('Invalid sponsor type.', 'animal-sponsorship'));
        }

        // Check for duplicate sponsorship (same email + animal)
        $table_name = $wpdb->prefix . 'animal_sponsorships';
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table_name WHERE animal_id = %d AND sponsor_email = %s AND status IN ('pending', 'confirmed')",
            $data['animal_id'],
            $data['sponsor_email']
        ));

        if ($existing) {
            return new WP_Error('duplicate_sponsorship', __('You have already created a sponsorship for this animal.', 'animal-sponsorship'));
        }

        // Insert sponsorship record
        $result = $wpdb->insert(
            $table_name,
            array(
                'animal_id' => intval($data['animal_id']),
                'sponsor_name' => sanitize_text_field($data['sponsor_name']),
                'sponsor_email' => sanitize_email($data['sponsor_email']),
                'sponsor_type' => sanitize_text_field($data['sponsor_type']),
                'sponsor_phone' => isset($data['sponsor_phone']) ? sanitize_text_field($data['sponsor_phone']) : '',
                'sponsor_company' => isset($data['sponsor_company']) ? sanitize_text_field($data['sponsor_company']) : '',
                'sponsor_message' => isset($data['sponsor_message']) ? sanitize_textarea_field($data['sponsor_message']) : '',
                'status' => 'pending',
                'created_at' => current_time('mysql')
            ),
            array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s')
        );

        if ($result === false) {
            return new WP_Error('db_error', __('Failed to create sponsorship record.', 'animal-sponsorship'));
        }

        $sponsorship_id = $wpdb->insert_id;

        // Send notification email to admin
        $this->send_admin_notification($sponsorship_id);

        // Send confirmation email to sponsor
        $this->send_sponsor_confirmation($sponsorship_id);

        return $sponsorship_id;
    }

    /**
     * Get sponsorship by ID
     * 
     * @param int $sponsorship_id Sponsorship ID
     * @return object|null Sponsorship data or null if not found
     */
    public function get_sponsorship($sponsorship_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'animal_sponsorships';

        $sponsorship = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE id = %d",
            $sponsorship_id
        ));

        if ($sponsorship) {
            // Add animal data
            $animal_data = get_post($sponsorship->animal_id);
            if ($animal_data) {
                $sponsorship->animal_name = $animal_data->post_title;
                $sponsorship->animal_price = get_post_meta($sponsorship->animal_id, '_sponsorship_price', true);
                $sponsorship->animal_species = get_post_meta($sponsorship->animal_id, '_animal_species', true);
            }
        }

        return $sponsorship;
    }

    /**
     * Get all sponsorships with optional filters
     * 
     * @param array $args Query arguments
     * @return array Array of sponsorship records
     */
    public function get_sponsorships($args = array()) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'animal_sponsorships';

        $defaults = array(
            'status' => '',
            'animal_id' => 0,
            'sponsor_email' => '',
            'limit' => 50,
            'offset' => 0,
            'orderby' => 'created_at',
            'order' => 'DESC'
        );

        $args = wp_parse_args($args, $defaults);

        $where_conditions = array();
        $where_values = array();

        if (!empty($args['status'])) {
            $where_conditions[] = "status = %s";
            $where_values[] = $args['status'];
        }

        if (!empty($args['animal_id'])) {
            $where_conditions[] = "animal_id = %d";
            $where_values[] = $args['animal_id'];
        }

        if (!empty($args['sponsor_email'])) {
            $where_conditions[] = "sponsor_email = %s";
            $where_values[] = $args['sponsor_email'];
        }

        $where_clause = '';
        if (!empty($where_conditions)) {
            $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
        }

        $order_clause = sprintf(
            'ORDER BY %s %s',
            sanitize_sql_orderby($args['orderby']),
            $args['order'] === 'ASC' ? 'ASC' : 'DESC'
        );

        $limit_clause = sprintf('LIMIT %d OFFSET %d', intval($args['limit']), intval($args['offset']));

        $query = "SELECT * FROM $table_name $where_clause $order_clause $limit_clause";

        if (!empty($where_values)) {
            $sponsorships = $wpdb->get_results($wpdb->prepare($query, $where_values));
        } else {
            $sponsorships = $wpdb->get_results($query);
        }

        // Add animal data to each sponsorship
        foreach ($sponsorships as $sponsorship) {
            $animal_data = get_post($sponsorship->animal_id);
            if ($animal_data) {
                $sponsorship->animal_name = $animal_data->post_title;
                $sponsorship->animal_price = get_post_meta($sponsorship->animal_id, '_sponsorship_price', true);
                $sponsorship->animal_species = get_post_meta($sponsorship->animal_id, '_animal_species', true);
            }
        }

        return $sponsorships;
    }

    /**
     * Confirm sponsorship payment
     * 
     * @param int $sponsorship_id Sponsorship ID
     * @return bool|WP_Error True on success, WP_Error on failure
     */
    public function confirm_payment($sponsorship_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'animal_sponsorships';

        $sponsorship = $this->get_sponsorship($sponsorship_id);
        if (!$sponsorship) {
            return new WP_Error('not_found', __('Sponsorship not found.', 'animal-sponsorship'));
        }

        if ($sponsorship->status === 'confirmed') {
            return new WP_Error('already_confirmed', __('Payment already confirmed.', 'animal-sponsorship'));
        }

        // Check if animal is still available
        $is_sponsored = get_post_meta($sponsorship->animal_id, '_is_sponsored', true);
        if ($is_sponsored) {
            return new WP_Error('already_sponsored', __('This animal has already been sponsored by someone else.', 'animal-sponsorship'));
        }

        // Update sponsorship status
        $result = $wpdb->update(
            $table_name,
            array(
                'status' => 'confirmed',
                'confirmed_at' => current_time('mysql')
            ),
            array('id' => $sponsorship_id),
            array('%s', '%s'),
            array('%d')
        );

        if ($result === false) {
            return new WP_Error('db_error', __('Failed to update sponsorship status.', 'animal-sponsorship'));
        }

        // Update animal meta
        update_post_meta($sponsorship->animal_id, '_is_sponsored', '1');
        update_post_meta($sponsorship->animal_id, '_sponsor_name', $sponsorship->sponsor_name);
        update_post_meta($sponsorship->animal_id, '_sponsor_type', $sponsorship->sponsor_type);

        // Send confirmation email to sponsor
        $this->send_payment_confirmation($sponsorship_id);

        // Cancel any other pending sponsorships for this animal
        $wpdb->update(
            $table_name,
            array('status' => 'cancelled'),
            array('animal_id' => $sponsorship->animal_id, 'status' => 'pending'),
            array('%s'),
            array('%d', '%s')
        );

        return true;
    }

    /**
     * Cancel sponsorship
     * 
     * @param int $sponsorship_id Sponsorship ID
     * @return bool|WP_Error True on success, WP_Error on failure
     */
    public function cancel_sponsorship($sponsorship_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'animal_sponsorships';

        $sponsorship = $this->get_sponsorship($sponsorship_id);
        if (!$sponsorship) {
            return new WP_Error('not_found', __('Sponsorship not found.', 'animal-sponsorship'));
        }

        if ($sponsorship->status === 'confirmed') {
            // Remove sponsorship from animal
            update_post_meta($sponsorship->animal_id, '_is_sponsored', '0');
            delete_post_meta($sponsorship->animal_id, '_sponsor_name');
            delete_post_meta($sponsorship->animal_id, '_sponsor_type');
        }

        // Update sponsorship status
        $result = $wpdb->update(
            $table_name,
            array('status' => 'cancelled'),
            array('id' => $sponsorship_id),
            array('%s'),
            array('%d')
        );

        if ($result === false) {
            return new WP_Error('db_error', __('Failed to cancel sponsorship.', 'animal-sponsorship'));
        }

        return true;
    }

    /**
     * Get sponsorship statistics
     * 
     * @return array Statistics data
     */
    public function get_statistics() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'animal_sponsorships';

        $stats = array();

        // Total sponsorships by status
        $status_counts = $wpdb->get_results("
            SELECT status, COUNT(*) as count 
            FROM $table_name 
            GROUP BY status
        ");

        foreach ($status_counts as $status) {
            $stats['by_status'][$status->status] = (int)$status->count;
        }

        // Sponsorships by type
        $type_counts = $wpdb->get_results("
            SELECT sponsor_type, COUNT(*) as count 
            FROM $table_name 
            WHERE status = 'confirmed'
            GROUP BY sponsor_type
        ");

        foreach ($type_counts as $type) {
            $stats['by_type'][$type->sponsor_type] = (int)$type->count;
        }

        // Recent activity (last 30 days)
        $recent_activity = $wpdb->get_var("
            SELECT COUNT(*) 
            FROM $table_name 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ");

        $stats['recent_activity'] = (int)$recent_activity;

        // Total revenue
        $total_revenue = $wpdb->get_var("
            SELECT SUM(CAST(pm.meta_value AS DECIMAL(10,2)))
            FROM $table_name s
            INNER JOIN {$wpdb->postmeta} pm ON s.animal_id = pm.post_id
            WHERE s.status = 'confirmed'
            AND pm.meta_key = '_sponsorship_price'
        ");

        $stats['total_revenue'] = floatval($total_revenue);

        return $stats;
    }

    /**
     * Send admin notification about new sponsorship
     * 
     * @param int $sponsorship_id Sponsorship ID
     */
    private function send_admin_notification($sponsorship_id) {
        $sponsorship = $this->get_sponsorship($sponsorship_id);
        if (!$sponsorship) {
            return;
        }

        $admin_email = get_option('admin_email');
        $site_name = get_bloginfo('name');

        $subject = sprintf(__('[%s] New Animal Sponsorship Request', 'animal-sponsorship'), $site_name);

        $message = sprintf(__("A new sponsorship request has been received:\n\n"), 'animal-sponsorship');
        $message .= sprintf(__("Animal: %s\n", 'animal-sponsorship'), $sponsorship->animal_name);
        $message .= sprintf(__("Sponsor: %s (%s)\n", 'animal-sponsorship'), $sponsorship->sponsor_name, $sponsorship->sponsor_type);
        $message .= sprintf(__("Email: %s\n", 'animal-sponsorship'), $sponsorship->sponsor_email);
        $message .= sprintf(__("Amount: %s SEK\n\n", 'animal-sponsorship'), number_format($sponsorship->animal_price, 0, ',', ' '));
        $message .= sprintf(__("Please verify the payment and confirm the sponsorship in the admin panel:\n%s", 'animal-sponsorship'), admin_url('admin.php?page=animal-sponsorships'));

        wp_mail($admin_email, $subject, $message);
    }

    /**
     * Send confirmation email to sponsor
     * 
     * @param int $sponsorship_id Sponsorship ID
     */
    private function send_sponsor_confirmation($sponsorship_id) {
        $sponsorship = $this->get_sponsorship($sponsorship_id);
        if (!$sponsorship) {
            return;
        }

        $site_name = get_bloginfo('name');
        $subject = sprintf(__('[%s] Sponsorship Request Received', 'animal-sponsorship'), $site_name);

        $message = sprintf(__("Dear %s,\n\n", 'animal-sponsorship'), $sponsorship->sponsor_name);
        $message .= sprintf(__("Thank you for your interest in sponsoring %s!\n\n", 'animal-sponsorship'), $sponsorship->animal_name);
        $message .= sprintf(__("We have received your sponsorship request. Please complete the payment of %s SEK using the SWISH QR code provided.\n\n", 'animal-sponsorship'), number_format($sponsorship->animal_price, 0, ',', ' '));
        $message .= __("Once we verify your payment, your name will be displayed next to the animal and you will receive a confirmation email.\n\n", 'animal-sponsorship');
        $message .= sprintf(__("Best regards,\nThe %s Team", 'animal-sponsorship'), $site_name);

        wp_mail($sponsorship->sponsor_email, $subject, $message);
    }

    /**
     * Send payment confirmation email
     * 
     * @param int $sponsorship_id Sponsorship ID
     */
    private function send_payment_confirmation($sponsorship_id) {
        $sponsorship = $this->get_sponsorship($sponsorship_id);
        if (!$sponsorship) {
            return;
        }

        $site_name = get_bloginfo('name');
        $subject = sprintf(__('[%s] Sponsorship Confirmed!', 'animal-sponsorship'), $site_name);

        $message = sprintf(__("Dear %s,\n\n", 'animal-sponsorship'), $sponsorship->sponsor_name);
        $message .= sprintf(__("Congratulations! Your sponsorship of %s has been confirmed.\n\n", 'animal-sponsorship'), $sponsorship->animal_name);
        $message .= __("Your name is now displayed next to your sponsored animal on our website. Thank you for supporting our 4H farm and helping us care for our animals during 2026.\n\n", 'animal-sponsorship');
        $message .= __("You will receive updates about your sponsored animal throughout the year.\n\n", 'animal-sponsorship');
        $message .= sprintf(__("Best regards,\nThe %s Team", 'animal-sponsorship'), $site_name);

        wp_mail($sponsorship->sponsor_email, $subject, $message);
    }

    /**
     * Add admin menu for sponsorship management
     */
    public function add_admin_menu() {
        add_submenu_page(
            'edit.php?post_type=animal',
            __('Sponsorships', 'animal-sponsorship'),
            __('Sponsorships', 'animal-sponsorship'),
            'manage_options',
            'animal-sponsorships',
            array($this, 'admin_page')
        );

        add_submenu_page(
            'edit.php?post_type=animal',
            __('Sponsorship Statistics', 'animal-sponsorship'),
            __('Statistics', 'animal-sponsorship'),
            'manage_options',
            'animal-sponsorship-stats',
            array($this, 'stats_page')
        );
    }

    /**
     * Admin page for managing sponsorships
     */
    public function admin_page() {
        include ANIMAL_SPONSORSHIP_PLUGIN_DIR . 'admin/sponsorships-page.php';
    }

    /**
     * Statistics page
     */
    public function stats_page() {
        include ANIMAL_SPONSORSHIP_PLUGIN_DIR . 'admin/statistics-page.php';
    }

    /**
     * Show admin notice for pending payments
     */
    public function show_pending_payments_notice() {
        $screen = get_current_screen();
        if ($screen && strpos($screen->id, 'animal') !== false) {
            global $wpdb;
            $table_name = $wpdb->prefix . 'animal_sponsorships';
            
            $pending_count = $wpdb->get_var("
                SELECT COUNT(*) 
                FROM $table_name 
                WHERE status = 'pending'
            ");

            if ($pending_count > 0) {
                echo '<div class="notice notice-warning is-dismissible">';
                echo '<p>';
                printf(
                    _n(
                        'There is %d pending sponsorship payment awaiting verification.',
                        'There are %d pending sponsorship payments awaiting verification.',
                        $pending_count,
                        'animal-sponsorship'
                    ),
                    $pending_count
                );
                echo ' <a href="' . admin_url('edit.php?post_type=animal&page=animal-sponsorships') . '">' . __('Review now', 'animal-sponsorship') . '</a>';
                echo '</p>';
                echo '</div>';
            }
        }
    }

    /**
     * Cleanup old sponsorship records
     */
    public function cleanup_old_records() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'animal_sponsorships';

        // Delete cancelled sponsorships older than 3 months
        $wpdb->query("
            DELETE FROM $table_name 
            WHERE status = 'cancelled' 
            AND created_at < DATE_SUB(NOW(), INTERVAL 3 MONTH)
        ");

        // Delete pending sponsorships older than 1 week
        $wpdb->query("
            DELETE FROM $table_name 
            WHERE status = 'pending' 
            AND created_at < DATE_SUB(NOW(), INTERVAL 1 WEEK)
        ");
    }
}