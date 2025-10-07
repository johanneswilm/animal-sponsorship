<?php
/**
 * Animal Manager Class
 * 
 * Handles all animal-related operations and data management
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class AnimalSponsorship_Animal_Manager {

    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
    }

    /**
     * Initialize the animal manager
     */
    public function init() {
        // Add custom columns to animal post type admin list
        add_filter('manage_animal_posts_columns', array($this, 'add_animal_columns'));
        add_action('manage_animal_posts_custom_column', array($this, 'display_animal_columns'), 10, 2);
        
        // Make columns sortable
        add_filter('manage_edit-animal_sortable_columns', array($this, 'make_animal_columns_sortable'));
        add_action('pre_get_posts', array($this, 'handle_animal_column_sorting'));
    }

    /**
     * Get all animals with optional filters
     * 
     * @param array $args Query arguments
     * @return array Array of animal posts
     */
    public function get_animals($args = array()) {
        $defaults = array(
            'post_type' => 'animal',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'meta_query' => array()
        );

        $args = wp_parse_args($args, $defaults);

        // Filter by sponsorship status if specified
        if (isset($args['sponsored']) && $args['sponsored'] !== '') {
            $args['meta_query'][] = array(
                'key' => '_is_sponsored',
                'value' => $args['sponsored'] ? '1' : '0',
                'compare' => '='
            );
            unset($args['sponsored']);
        }

        // Filter by species if specified
        if (isset($args['species']) && !empty($args['species'])) {
            $args['meta_query'][] = array(
                'key' => '_animal_species',
                'value' => $args['species'],
                'compare' => 'LIKE'
            );
            unset($args['species']);
        }

        // Filter by sponsorship year if specified
        if (isset($args['year']) && !empty($args['year'])) {
            $args['meta_query'][] = array(
                'key' => '_sponsorship_year',
                'value' => $args['year'],
                'compare' => '='
            );
            unset($args['year']);
        }

        // Filter by price range if specified
        if (isset($args['min_price']) && !empty($args['min_price'])) {
            $args['meta_query'][] = array(
                'key' => '_sponsorship_price',
                'value' => floatval($args['min_price']),
                'type' => 'NUMERIC',
                'compare' => '>='
            );
            unset($args['min_price']);
        }

        if (isset($args['max_price']) && !empty($args['max_price'])) {
            $args['meta_query'][] = array(
                'key' => '_sponsorship_price',
                'value' => floatval($args['max_price']),
                'type' => 'NUMERIC',
                'compare' => '<='
            );
            unset($args['max_price']);
        }

        $query = new WP_Query($args);
        return $query->posts;
    }

    /**
     * Get animal data including meta fields
     * 
     * @param int|WP_Post $animal Animal ID or post object
     * @return array|false Animal data or false if not found
     */
    public function get_animal_data($animal) {
        if (is_numeric($animal)) {
            $animal = get_post($animal);
        }

        if (!$animal || $animal->post_type !== 'animal') {
            return false;
        }

        $species = get_post_meta($animal->ID, '_animal_species', true);
        $birth_date = get_post_meta($animal->ID, '_animal_birth_date', true);
        $sponsorship_year = get_post_meta($animal->ID, '_sponsorship_year', true);
        $price = get_post_meta($animal->ID, '_sponsorship_price', true);
        $is_sponsored = get_post_meta($animal->ID, '_is_sponsored', true);
        $sponsor_name = get_post_meta($animal->ID, '_sponsor_name', true);
        $sponsor_type = get_post_meta($animal->ID, '_sponsor_type', true);

        // Calculate age from birth date
        $age = $this->calculate_age($birth_date);

        // Get featured image
        $featured_image = '';
        if (has_post_thumbnail($animal->ID)) {
            $featured_image = get_the_post_thumbnail_url($animal->ID, 'medium');
        }

        return array(
            'id' => $animal->ID,
            'title' => $animal->post_title,
            'description' => $animal->post_content,
            'excerpt' => $animal->post_excerpt,
            'species' => $species,
            'birth_date' => $birth_date,
            'age' => $age,
            'sponsorship_year' => intval($sponsorship_year),
            'price' => floatval($price),
            'is_sponsored' => (bool)$is_sponsored,
            'sponsor_name' => $sponsor_name,
            'sponsor_type' => $sponsor_type,
            'featured_image' => $featured_image,
            'permalink' => get_permalink($animal->ID),
            'edit_link' => current_user_can('edit_posts') ? get_edit_post_link($animal->ID) : ''
        );
    }

    /**
     * Create or update an animal
     * 
     * @param array $data Animal data
     * @param int $animal_id Optional animal ID for updates
     * @return int|WP_Error Animal ID on success, WP_Error on failure
     */
    public function save_animal($data, $animal_id = 0) {
        $post_data = array(
            'post_type' => 'animal',
            'post_status' => 'publish'
        );

        // Set post data
        if (!empty($data['title'])) {
            $post_data['post_title'] = sanitize_text_field($data['title']);
        }

        if (!empty($data['description'])) {
            $post_data['post_content'] = wp_kses_post($data['description']);
        }

        if (!empty($data['excerpt'])) {
            $post_data['post_excerpt'] = sanitize_text_field($data['excerpt']);
        }

        // Update existing animal or create new one
        if ($animal_id > 0) {
            $post_data['ID'] = $animal_id;
            $result = wp_update_post($post_data, true);
        } else {
            $result = wp_insert_post($post_data, true);
        }

        if (is_wp_error($result)) {
            return $result;
        }

        $animal_id = $result;

        // Save meta fields
        $meta_fields = array(
            '_animal_species' => 'species',
            '_animal_birth_date' => 'birth_date',
            '_sponsorship_year' => 'sponsorship_year',
            '_sponsorship_price' => 'price',
            '_is_sponsored' => 'is_sponsored',
            '_sponsor_name' => 'sponsor_name',
            '_sponsor_type' => 'sponsor_type'
        );

        foreach ($meta_fields as $meta_key => $data_key) {
            if (isset($data[$data_key])) {
                if ($data_key === 'price') {
                    update_post_meta($animal_id, $meta_key, floatval($data[$data_key]));
                } elseif ($data_key === 'sponsorship_year') {
                    update_post_meta($animal_id, $meta_key, intval($data[$data_key]));
                } elseif ($data_key === 'is_sponsored') {
                    update_post_meta($animal_id, $meta_key, (bool)$data[$data_key] ? '1' : '0');
                } else {
                    update_post_meta($animal_id, $meta_key, sanitize_text_field($data[$data_key]));
                }
            }
        }

        return $animal_id;
    }

    /**
     * Delete an animal
     * 
     * @param int $animal_id Animal ID
     * @return bool True on success, false on failure
     */
    public function delete_animal($animal_id) {
        $animal = get_post($animal_id);
        
        if (!$animal || $animal->post_type !== 'animal') {
            return false;
        }

        // Check if animal has active sponsorship
        global $wpdb;
        $table_name = $wpdb->prefix . 'animal_sponsorships';
        
        $active_sponsorship = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table_name WHERE animal_id = %d AND status = 'confirmed'",
            $animal_id
        ));

        if ($active_sponsorship > 0) {
            return new WP_Error('has_sponsorship', __('Cannot delete animal with active sponsorship.', 'animal-sponsorship'));
        }

        // Delete associated sponsorship records
        $wpdb->delete($table_name, array('animal_id' => $animal_id), array('%d'));

        // Delete the post
        return wp_delete_post($animal_id, true) !== false;
    }

    /**
     * Get available animal species
     * 
     * @return array Array of unique species
     */
    public function get_species_list() {
        global $wpdb;
        
        $species = $wpdb->get_col("
            SELECT DISTINCT meta_value 
            FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
            WHERE pm.meta_key = '_animal_species' 
            AND p.post_type = 'animal' 
            AND p.post_status = 'publish'
            AND meta_value != ''
            ORDER BY meta_value
        ");

        return array_filter($species);
    }

    /**
     * Calculate age from birth date
     * 
     * @param string $birth_date Birth date in Y-m-d format
     * @return string Formatted age string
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
     * Get sponsorship statistics for a specific year
     * 
     * @param int $year Sponsorship year
     * @return array Statistics data
     */
    public function get_sponsorship_stats($year = null) {
        global $wpdb;

        if (!$year) {
            $year = get_option('animal_sponsorship_current_year', date('Y') + 1);
        }

        // Get total animals for the specified year
        $total_animals = $wpdb->get_var($wpdb->prepare("
            SELECT COUNT(*) 
            FROM {$wpdb->posts} p
            INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
            WHERE p.post_type = 'animal' 
            AND p.post_status = 'publish'
            AND pm.meta_key = '_sponsorship_year'
            AND pm.meta_value = %d
        ", $year));
        
        $sponsored_animals = $wpdb->get_var($wpdb->prepare("
            SELECT COUNT(*) 
            FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
            INNER JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id
            WHERE pm.meta_key = '_is_sponsored' 
            AND pm.meta_value = '1'
            AND pm2.meta_key = '_sponsorship_year'
            AND pm2.meta_value = %d
            AND p.post_type = 'animal' 
            AND p.post_status = 'publish'
        ", $year));

        $total_revenue = $wpdb->get_var($wpdb->prepare("
            SELECT SUM(CAST(pm.meta_value AS DECIMAL(10,2)))
            FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
            INNER JOIN {$wpdb->postmeta} pm2 ON pm.post_id = pm2.post_id
            INNER JOIN {$wpdb->postmeta} pm3 ON pm.post_id = pm3.post_id
            WHERE pm.meta_key = '_sponsorship_price'
            AND pm2.meta_key = '_is_sponsored'
            AND pm2.meta_value = '1'
            AND pm3.meta_key = '_sponsorship_year'
            AND pm3.meta_value = %d
            AND p.post_type = 'animal' 
            AND p.post_status = 'publish'
        ", $year));

        $sponsorship_table = $wpdb->prefix . 'animal_sponsorships';
        $pending_payments = $wpdb->get_var("
            SELECT COUNT(*) 
            FROM $sponsorship_table 
            WHERE status = 'pending'
        ");

        return array(
            'year' => $year,
            'total_animals' => (int)$total_animals,
            'sponsored_animals' => (int)$sponsored_animals,
            'available_animals' => (int)$total_animals - (int)$sponsored_animals,
            'sponsorship_rate' => $total_animals > 0 ? round(($sponsored_animals / $total_animals) * 100, 1) : 0,
            'total_revenue' => floatval($total_revenue),
            'pending_payments' => (int)$pending_payments
        );
    }

    /**
     * Add custom columns to animal admin list
     * 
     * @param array $columns Existing columns
     * @return array Modified columns
     */
    public function add_animal_columns($columns) {
        $new_columns = array();
        
        foreach ($columns as $key => $title) {
            $new_columns[$key] = $title;
            
            // Add custom columns after title
            if ($key === 'title') {
                $new_columns['species'] = __('Species', 'animal-sponsorship');
                $new_columns['age'] = __('Age', 'animal-sponsorship');
                $new_columns['year'] = __('Year', 'animal-sponsorship');
                $new_columns['price'] = __('Price (SEK)', 'animal-sponsorship');
                $new_columns['sponsored'] = __('Sponsored', 'animal-sponsorship');
                $new_columns['sponsor'] = __('Sponsor', 'animal-sponsorship');
            }
        }
        
        return $new_columns;
    }

    /**
     * Display custom column content
     * 
     * @param string $column Column name
     * @param int $post_id Post ID
     */
    public function display_animal_columns($column, $post_id) {
        switch ($column) {
            case 'species':
                echo esc_html(get_post_meta($post_id, '_animal_species', true));
                break;
                
            case 'age':
                $birth_date = get_post_meta($post_id, '_animal_birth_date', true);
                if ($birth_date) {
                    echo esc_html($this->calculate_age($birth_date));
                }
                break;
                
            case 'year':
                $year = get_post_meta($post_id, '_sponsorship_year', true);
                echo $year ? esc_html($year) : get_option('animal_sponsorship_current_year', date('Y') + 1);
                break;
                
            case 'price':
                $price = get_post_meta($post_id, '_sponsorship_price', true);
                if ($price) {
                    echo number_format($price, 0, ',', ' ') . ' SEK';
                }
                break;
                
            case 'sponsored':
                $is_sponsored = get_post_meta($post_id, '_is_sponsored', true);
                if ($is_sponsored) {
                    echo '<span style="color: green;">✓ ' . __('Yes', 'animal-sponsorship') . '</span>';
                } else {
                    echo '<span style="color: red;">✗ ' . __('No', 'animal-sponsorship') . '</span>';
                }
                break;
                
            case 'sponsor':
                $sponsor_name = get_post_meta($post_id, '_sponsor_name', true);
                $sponsor_type = get_post_meta($post_id, '_sponsor_type', true);
                if ($sponsor_name) {
                    echo esc_html($sponsor_name);
                    if ($sponsor_type) {
                        $types = array(
                            'individual' => __('Individual', 'animal-sponsorship'),
                            'family' => __('Family', 'animal-sponsorship'),
                            'company' => __('Company', 'animal-sponsorship')
                        );
                        echo '<br><small>(' . esc_html($types[$sponsor_type] ?? $sponsor_type) . ')</small>';
                    }
                }
                break;
        }
    }

    /**
     * Make custom columns sortable
     * 
     * @param array $columns Sortable columns
     * @return array Modified sortable columns
     */
    public function make_animal_columns_sortable($columns) {
        $columns['species'] = 'species';
        $columns['age'] = 'birth_date';
        $columns['year'] = 'sponsorship_year';
        $columns['price'] = 'price';
        $columns['sponsored'] = 'sponsored';
        
        return $columns;
    }

    /**
     * Handle custom column sorting
     * 
     * @param WP_Query $query Query object
     */
    public function handle_animal_column_sorting($query) {
        if (!is_admin() || !$query->is_main_query() || $query->get('post_type') !== 'animal') {
            return;
        }

        $orderby = $query->get('orderby');
        
        switch ($orderby) {
            case 'species':
                $query->set('meta_key', '_animal_species');
                $query->set('orderby', 'meta_value');
                break;
                
            case 'birth_date':
                $query->set('meta_key', '_animal_birth_date');
                $query->set('orderby', 'meta_value');
                break;
                
            case 'sponsorship_year':
                $query->set('meta_key', '_sponsorship_year');
                $query->set('orderby', 'meta_value_num');
                break;
                
            case 'price':
                $query->set('meta_key', '_sponsorship_price');
                $query->set('orderby', 'meta_value_num');
                break;
                
            case 'sponsored':
                $query->set('meta_key', '_is_sponsored');
                $query->set('orderby', 'meta_value');
                break;
        }
    }
}