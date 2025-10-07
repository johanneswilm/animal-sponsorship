<?php
/**
 * Plugin Name: 4H Animal Sponsorship
 * Plugin URI: https://github.com/4h-sweden/animal-sponsorship
 * Description: A WordPress plugin for managing animal sponsorships at 4H farms in Sweden. Allows visitors to sponsor animals with SWISH payments.
 * Version: 1.0.0
 * Author: 4H Sweden
 * Author URI: https://4h.se
 * Text Domain: animal-sponsorship
 * Domain Path: /languages
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('ANIMAL_SPONSORSHIP_VERSION', '1.1.0');
define('ANIMAL_SPONSORSHIP_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('ANIMAL_SPONSORSHIP_PLUGIN_URL', plugin_dir_url(__FILE__));
define('ANIMAL_SPONSORSHIP_PLUGIN_FILE', __FILE__);

/**
 * Main plugin class
 */
class AnimalSponsorship {

    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        
        // Activation and deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }

    /**
     * Initialize the plugin
     */
    public function init() {
        // Load required files
        $this->load_dependencies();
        
        // Initialize components
        $this->init_hooks();
        
        // Create custom post types
        $this->create_post_types();
        
        // Add rewrite rules for overview page
        $this->add_rewrite_rules();
    }

    /**
     * Load plugin dependencies
     */
    private function load_dependencies() {
        require_once ANIMAL_SPONSORSHIP_PLUGIN_DIR . 'includes/class-animal-manager.php';
        require_once ANIMAL_SPONSORSHIP_PLUGIN_DIR . 'includes/class-sponsorship-manager.php';
        require_once ANIMAL_SPONSORSHIP_PLUGIN_DIR . 'includes/class-swish-qr.php';
        require_once ANIMAL_SPONSORSHIP_PLUGIN_DIR . 'includes/class-admin.php';
        require_once ANIMAL_SPONSORSHIP_PLUGIN_DIR . 'includes/class-public.php';
        require_once ANIMAL_SPONSORSHIP_PLUGIN_DIR . 'includes/class-database.php';
    }

    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Enqueue scripts and styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_public_assets'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        
        // AJAX handlers
        add_action('wp_ajax_create_sponsorship', array($this, 'handle_create_sponsorship'));
        add_action('wp_ajax_nopriv_create_sponsorship', array($this, 'handle_create_sponsorship'));
        add_action('wp_ajax_verify_payment', array($this, 'handle_verify_payment'));
        
        // Shortcodes
        add_shortcode('animal_sponsorship_list', array($this, 'display_animals_shortcode'));
        add_shortcode('animal_sponsorship_form', array($this, 'display_sponsorship_form'));
        
        // Template redirect for overview page
        add_action('template_redirect', array($this, 'handle_overview_page'));
    }

    /**
     * Create custom post types
     */
    public function create_post_types() {
        // Register Animal post type
        $animal_args = array(
            'label' => __('Animals', 'animal-sponsorship'),
            'labels' => array(
                'name' => __('Animals', 'animal-sponsorship'),
                'singular_name' => __('Animal', 'animal-sponsorship'),
                'add_new' => __('Add New Animal', 'animal-sponsorship'),
                'add_new_item' => __('Add New Animal', 'animal-sponsorship'),
                'edit_item' => __('Edit Animal', 'animal-sponsorship'),
                'new_item' => __('New Animal', 'animal-sponsorship'),
                'view_item' => __('View Animal', 'animal-sponsorship'),
                'search_items' => __('Search Animals', 'animal-sponsorship'),
                'not_found' => __('No animals found', 'animal-sponsorship'),
                'not_found_in_trash' => __('No animals found in trash', 'animal-sponsorship'),
            ),
            'public' => true,
            'has_archive' => true,
            'menu_icon' => 'dashicons-pets',
            'supports' => array('title', 'editor', 'thumbnail', 'custom-fields'),
            'show_in_rest' => true,
            'rewrite' => array('slug' => 'animals'),
        );
        register_post_type('animal', $animal_args);

        // Add custom meta boxes
        add_action('add_meta_boxes', array($this, 'add_animal_meta_boxes'));
        add_action('save_post', array($this, 'save_animal_meta'));
    }

    /**
     * Add meta boxes for animal post type
     */
    public function add_animal_meta_boxes() {
        add_meta_box(
            'animal_details',
            __('Animal Details', 'animal-sponsorship'),
            array($this, 'animal_details_meta_box'),
            'animal',
            'normal',
            'high'
        );
    }

    /**
     * Animal details meta box content
     */
    public function animal_details_meta_box($post) {
        wp_nonce_field('animal_details_nonce', 'animal_details_nonce');
        
        $species = get_post_meta($post->ID, '_animal_species', true);
        $birth_date = get_post_meta($post->ID, '_animal_birth_date', true);
        $price = get_post_meta($post->ID, '_sponsorship_price', true);
        $sponsorship_year = get_post_meta($post->ID, '_sponsorship_year', true);
        $is_sponsored = get_post_meta($post->ID, '_is_sponsored', true);
        $sponsor_name = get_post_meta($post->ID, '_sponsor_name', true);
        $sponsor_type = get_post_meta($post->ID, '_sponsor_type', true);
        
        // Get current sponsorship year from settings or default to current year + 1
        $current_year = get_option('animal_sponsorship_current_year', date('Y') + 1);
        if (empty($sponsorship_year)) {
            $sponsorship_year = $current_year;
        }
        
        echo '<table class="form-table">';
        
        // Species
        echo '<tr>';
        echo '<th><label for="animal_species">' . __('Species', 'animal-sponsorship') . '</label></th>';
        echo '<td><input type="text" id="animal_species" name="animal_species" value="' . esc_attr($species) . '" class="regular-text" /></td>';
        echo '</tr>';
        
        // Birth Date
        echo '<tr>';
        echo '<th><label for="animal_birth_date">' . __('Birth Date', 'animal-sponsorship') . '</label></th>';
        echo '<td>';
        echo '<input type="date" id="animal_birth_date" name="animal_birth_date" value="' . esc_attr($birth_date) . '" class="regular-text" />';
        if ($birth_date) {
            $age = $this->calculate_age($birth_date);
            echo '<p class="description">' . sprintf(__('Current age: %s', 'animal-sponsorship'), $age) . '</p>';
        }
        echo '</td>';
        echo '</tr>';
        
        // Sponsorship year
        echo '<tr>';
        echo '<th><label for="sponsorship_year">' . __('Sponsorship Year', 'animal-sponsorship') . '</label></th>';
        echo '<td>';
        echo '<select id="sponsorship_year" name="sponsorship_year" class="regular-text">';
        for ($year = date('Y'); $year <= date('Y') + 5; $year++) {
            echo '<option value="' . $year . '"' . selected($sponsorship_year, $year, false) . '>' . $year . '</option>';
        }
        echo '</select>';
        echo '</td>';
        echo '</tr>';
        
        // Sponsorship price
        echo '<tr>';
        echo '<th><label for="sponsorship_price">' . __('Sponsorship Price (SEK)', 'animal-sponsorship') . '</label></th>';
        echo '<td><input type="number" id="sponsorship_price" name="sponsorship_price" value="' . esc_attr($price) . '" class="regular-text" step="0.01" /></td>';
        echo '</tr>';
        
        // Sponsored status
        echo '<tr>';
        echo '<th><label for="is_sponsored">' . __('Sponsored', 'animal-sponsorship') . '</label></th>';
        echo '<td><input type="checkbox" id="is_sponsored" name="is_sponsored" value="1" ' . checked($is_sponsored, 1, false) . ' /></td>';
        echo '</tr>';
        
        // Sponsor name
        echo '<tr>';
        echo '<th><label for="sponsor_name">' . __('Sponsor Name', 'animal-sponsorship') . '</label></th>';
        echo '<td><input type="text" id="sponsor_name" name="sponsor_name" value="' . esc_attr($sponsor_name) . '" class="regular-text" /></td>';
        echo '</tr>';
        
        // Sponsor type
        echo '<tr>';
        echo '<th><label for="sponsor_type">' . __('Sponsor Type', 'animal-sponsorship') . '</label></th>';
        echo '<td>';
        echo '<select id="sponsor_type" name="sponsor_type">';
        echo '<option value="">' . __('Select Type', 'animal-sponsorship') . '</option>';
        echo '<option value="individual"' . selected($sponsor_type, 'individual', false) . '>' . __('Individual', 'animal-sponsorship') . '</option>';
        echo '<option value="family"' . selected($sponsor_type, 'family', false) . '>' . __('Family', 'animal-sponsorship') . '</option>';
        echo '<option value="company"' . selected($sponsor_type, 'company', false) . '>' . __('Company', 'animal-sponsorship') . '</option>';
        echo '</select>';
        echo '</td>';
        echo '</tr>';
        
        echo '</table>';
    }

    /**
     * Save animal meta data
     */
    public function save_animal_meta($post_id) {
        if (!isset($_POST['animal_details_nonce']) || !wp_verify_nonce($_POST['animal_details_nonce'], 'animal_details_nonce')) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        $fields = array(
            '_animal_species' => 'animal_species',
            '_animal_birth_date' => 'animal_birth_date',
            '_sponsorship_year' => 'sponsorship_year',
            '_sponsorship_price' => 'sponsorship_price',
            '_is_sponsored' => 'is_sponsored',
            '_sponsor_name' => 'sponsor_name',
            '_sponsor_type' => 'sponsor_type'
        );

        foreach ($fields as $meta_key => $post_key) {
            if (isset($_POST[$post_key])) {
                if ($post_key === 'sponsorship_price') {
                    update_post_meta($post_id, $meta_key, floatval($_POST[$post_key]));
                } elseif ($post_key === 'sponsorship_year') {
                    update_post_meta($post_id, $meta_key, intval($_POST[$post_key]));
                } else {
                    update_post_meta($post_id, $meta_key, sanitize_text_field($_POST[$post_key]));
                }
            } else {
                delete_post_meta($post_id, $meta_key);
            }
        }
    }

    /**
     * Load plugin text domain for translations
     */
    public function load_textdomain() {
        load_plugin_textdomain('animal-sponsorship', false, dirname(plugin_basename(__FILE__)) . '/languages/');
    }

    /**
     * Enqueue public assets
     */
    public function enqueue_public_assets() {
        wp_enqueue_style('animal-sponsorship-public', ANIMAL_SPONSORSHIP_PLUGIN_URL . 'assets/css/public.css', array(), ANIMAL_SPONSORSHIP_VERSION);
        wp_enqueue_script('animal-sponsorship-public', ANIMAL_SPONSORSHIP_PLUGIN_URL . 'assets/js/public.js', array('jquery'), ANIMAL_SPONSORSHIP_VERSION, true);
        
        wp_localize_script('animal-sponsorship-public', 'animalSponsorship', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('animal_sponsorship_nonce'),
            'strings' => array(
                'loading' => __('Loading...', 'animal-sponsorship'),
                'error' => __('An error occurred. Please try again.', 'animal-sponsorship'),
                'success' => __('Sponsorship request created successfully!', 'animal-sponsorship'),
            )
        ));
    }

    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        global $post_type;
        
        if ($post_type == 'animal' || strpos($hook, 'animal-sponsorship') !== false) {
            wp_enqueue_style('animal-sponsorship-admin', ANIMAL_SPONSORSHIP_PLUGIN_URL . 'assets/css/admin.css', array(), ANIMAL_SPONSORSHIP_VERSION);
            wp_enqueue_script('animal-sponsorship-admin', ANIMAL_SPONSORSHIP_PLUGIN_URL . 'assets/js/admin.js', array('jquery'), ANIMAL_SPONSORSHIP_VERSION, true);
        }
    }

    /**
     * Display animals shortcode
     */
    public function display_animals_shortcode($atts) {
        $atts = shortcode_atts(array(
            'per_page' => 12,
            'show_sponsored' => 'yes',
            'year' => get_option('animal_sponsorship_current_year', date('Y') + 1)
        ), $atts);

        ob_start();
        include ANIMAL_SPONSORSHIP_PLUGIN_DIR . 'templates/animals-grid.php';
        return ob_get_clean();
    }

    /**
     * Display sponsorship form shortcode
     */
    public function display_sponsorship_form($atts) {
        $atts = shortcode_atts(array(
            'animal_id' => 0
        ), $atts);

        ob_start();
        include ANIMAL_SPONSORSHIP_PLUGIN_DIR . 'templates/sponsorship-form.php';
        return ob_get_clean();
    }

    /**
     * Handle create sponsorship AJAX request
     */
    public function handle_create_sponsorship() {
        check_ajax_referer('animal_sponsorship_nonce', 'nonce');

        $animal_id = intval($_POST['animal_id']);
        $sponsor_name = sanitize_text_field($_POST['sponsor_name']);
        $sponsor_email = sanitize_email($_POST['sponsor_email']);
        $sponsor_type = sanitize_text_field($_POST['sponsor_type']);
        $sponsor_phone = sanitize_text_field($_POST['sponsor_phone']);

        // Validate inputs
        if (empty($animal_id) || empty($sponsor_name) || empty($sponsor_email) || empty($sponsor_type)) {
            wp_send_json_error(__('Please fill in all required fields.', 'animal-sponsorship'));
        }

        // Check if animal is already sponsored
        $is_sponsored = get_post_meta($animal_id, '_is_sponsored', true);
        if ($is_sponsored) {
            wp_send_json_error(__('This animal is already sponsored.', 'animal-sponsorship'));
        }

        // Create sponsorship record
        global $wpdb;
        $table_name = $wpdb->prefix . 'animal_sponsorships';
        
        $result = $wpdb->insert(
            $table_name,
            array(
                'animal_id' => $animal_id,
                'sponsor_name' => $sponsor_name,
                'sponsor_email' => $sponsor_email,
                'sponsor_type' => $sponsor_type,
                'sponsor_phone' => $sponsor_phone,
                'status' => 'pending',
                'created_at' => current_time('mysql')
            ),
            array('%d', '%s', '%s', '%s', '%s', '%s', '%s')
        );

        if ($result === false) {
            wp_send_json_error(__('Failed to create sponsorship record.', 'animal-sponsorship'));
        }

        $sponsorship_id = $wpdb->insert_id;

        // Generate SWISH QR code
        $swish_qr = new AnimalSponsorship_Swish_QR();
        $price = get_post_meta($animal_id, '_sponsorship_price', true);
        $qr_code_url = $swish_qr->generate_qr_code($price, $sponsorship_id);

        wp_send_json_success(array(
            'sponsorship_id' => $sponsorship_id,
            'qr_code_url' => $qr_code_url,
            'message' => __('Sponsorship request created! Please complete payment using the QR code.', 'animal-sponsorship')
        ));
    }

    /**
     * Handle verify payment AJAX request
     */
    public function handle_verify_payment() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions.', 'animal-sponsorship'));
        }

        check_ajax_referer('animal_sponsorship_nonce', 'nonce');

        $sponsorship_id = intval($_POST['sponsorship_id']);
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'animal_sponsorships';
        
        // Get sponsorship details
        $sponsorship = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE id = %d",
            $sponsorship_id
        ));

        if (!$sponsorship) {
            wp_send_json_error(__('Sponsorship not found.', 'animal-sponsorship'));
        }

        // Update sponsorship status
        $wpdb->update(
            $table_name,
            array('status' => 'confirmed', 'confirmed_at' => current_time('mysql')),
            array('id' => $sponsorship_id),
            array('%s', '%s'),
            array('%d')
        );

        // Update animal meta
        update_post_meta($sponsorship->animal_id, '_is_sponsored', 1);
        update_post_meta($sponsorship->animal_id, '_sponsor_name', $sponsorship->sponsor_name);
        update_post_meta($sponsorship->animal_id, '_sponsor_type', $sponsorship->sponsor_type);

        wp_send_json_success(__('Payment verified and sponsorship confirmed!', 'animal-sponsorship'));
    return true;
}

/**
 * Calculate age from birth date
 */
public function calculate_age($birth_date) {
    if (empty($birth_date)) {
        return '';
    }
        
    $birth = new DateTime($birth_date);
    $today = new DateTime();
    $age = $birth->diff($today);
        
    if ($age->y > 0) {
        return sprintf(_n('%d year', '%d years', $age->y, 'animal-sponsorship'), $age->y);
    } elseif ($age->m > 0) {
        return sprintf(_n('%d month', '%d months', $age->m, 'animal-sponsorship'), $age->m);
    } else {
        return sprintf(_n('%d day', '%d days', $age->d, 'animal-sponsorship'), $age->d);
    }
}

/**
 * Add rewrite rules for overview page
 */
public function add_rewrite_rules() {
    add_rewrite_rule('^animals/?$', 'index.php?animal_overview=1', 'top');
    add_filter('query_vars', function($vars) {
        $vars[] = 'animal_overview';
        return $vars;
    });
}

/**
 * Handle overview page display
 */
public function handle_overview_page() {
    if (get_query_var('animal_overview')) {
        include ANIMAL_SPONSORSHIP_PLUGIN_DIR . 'templates/animals-overview.php';
        exit;
    }
}

/**
 * Plugin activation
 */
public function activate() {
    // Create database tables
    $this->create_tables();
        
    // Set default sponsorship year
    if (!get_option('animal_sponsorship_current_year')) {
        update_option('animal_sponsorship_current_year', date('Y') + 1);
    }
        
    // Add rewrite rules
    $this->add_rewrite_rules();
        
    // Flush rewrite rules
    flush_rewrite_rules();
}

    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Create database tables
     */
    private function create_tables() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$wpdb->prefix}animal_sponsorships (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            animal_id bigint(20) NOT NULL,
            sponsor_name varchar(255) NOT NULL,
            sponsor_email varchar(255) NOT NULL,
            sponsor_type varchar(50) NOT NULL,
            sponsor_phone varchar(50),
            status varchar(20) DEFAULT 'pending',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            confirmed_at datetime,
            PRIMARY KEY (id),
            KEY animal_id (animal_id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
}

// Initialize the plugin
new AnimalSponsorship();