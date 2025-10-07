<?php
/**
 * Admin Class
 * 
 * Handles all WordPress admin interface functionality
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class AnimalSponsorship_Admin {

    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menus'));
        add_action('admin_notices', array($this, 'show_admin_notices'));
        add_action('wp_ajax_verify_sponsorship_payment', array($this, 'handle_verify_payment'));
        add_action('wp_ajax_cancel_sponsorship', array($this, 'handle_cancel_sponsorship'));
        add_action('wp_ajax_export_sponsorships', array($this, 'handle_export_sponsorships'));
    }

    /**
     * Initialize admin functionality
     */
    public function init() {
        // Register settings
        register_setting('animal_sponsorship_settings', 'animal_sponsorship_options');
        
        // Add settings sections
        add_settings_section(
            'general_settings',
            __('General Settings', 'animal-sponsorship'),
            array($this, 'general_settings_section'),
            'animal_sponsorship_settings'
        );

        add_settings_section(
            'payment_settings',
            __('Payment Settings', 'animal-sponsorship'),
            array($this, 'payment_settings_section'),
            'animal_sponsorship_settings'
        );

        add_settings_section(
            'email_settings',
            __('Email Settings', 'animal-sponsorship'),
            array($this, 'email_settings_section'),
            'animal_sponsorship_settings'
        );

        // Add settings fields
        $this->add_settings_fields();
    }

    /**
     * Add settings fields
     */
    private function add_settings_fields() {
        // General settings
        add_settings_field(
            'farm_name',
            __('Farm Name', 'animal-sponsorship'),
            array($this, 'text_field_callback'),
            'animal_sponsorship_settings',
            'general_settings',
            array('field' => 'farm_name', 'default' => '4H Farm Sweden')
        );

        add_settings_field(
            'current_sponsorship_year',
            __('Current Sponsorship Year', 'animal-sponsorship'),
            array($this, 'year_field_callback'),
            'animal_sponsorship_settings',
            'general_settings',
            array('field' => 'current_sponsorship_year', 'default' => date('Y') + 1)
        );

        add_settings_field(
            'currency_symbol',
            __('Currency Symbol', 'animal-sponsorship'),
            array($this, 'text_field_callback'),
            'animal_sponsorship_settings',
            'general_settings',
            array('field' => 'currency_symbol', 'default' => 'SEK')
        );

        // Payment settings
        add_settings_field(
            'swish_number',
            __('SWISH Phone Number', 'animal-sponsorship'),
            array($this, 'text_field_callback'),
            'animal_sponsorship_settings',
            'payment_settings',
            array('field' => 'swish_number', 'default' => '1234567890')
        );

        add_settings_field(
            'payment_timeout_days',
            __('Payment Timeout (Days)', 'animal-sponsorship'),
            array($this, 'number_field_callback'),
            'animal_sponsorship_settings',
            'payment_settings',
            array('field' => 'payment_timeout_days', 'default' => '7', 'min' => 1, 'max' => 30)
        );

        add_settings_field(
            'qr_code_size',
            __('QR Code Size (pixels)', 'animal-sponsorship'),
            array($this, 'number_field_callback'),
            'animal_sponsorship_settings',
            'payment_settings',
            array('field' => 'qr_code_size', 'default' => '300', 'min' => 100, 'max' => 500)
        );

        // Email settings
        add_settings_field(
            'admin_email',
            __('Admin Email', 'animal-sponsorship'),
            array($this, 'email_field_callback'),
            'animal_sponsorship_settings',
            'email_settings',
            array('field' => 'admin_email', 'default' => get_option('admin_email'))
        );

        add_settings_field(
            'email_from_name',
            __('Email From Name', 'animal-sponsorship'),
            array($this, 'text_field_callback'),
            'animal_sponsorship_settings',
            'email_settings',
            array('field' => 'email_from_name', 'default' => get_bloginfo('name'))
        );

        add_settings_field(
            'enable_email_notifications',
            __('Enable Email Notifications', 'animal-sponsorship'),
            array($this, 'checkbox_field_callback'),
            'animal_sponsorship_settings',
            'email_settings',
            array('field' => 'enable_email_notifications', 'default' => 'yes')
        );
    }

    /**
     * Add admin menus
     */
    public function add_admin_menus() {
        // Main settings page
        add_submenu_page(
            'edit.php?post_type=animal',
            __('Sponsorship Settings', 'animal-sponsorship'),
            __('Settings', 'animal-sponsorship'),
            'manage_options',
            'animal-sponsorship-settings',
            array($this, 'settings_page')
        );

        // Dashboard page
        add_submenu_page(
            'edit.php?post_type=animal',
            __('Sponsorship Dashboard', 'animal-sponsorship'),
            __('Dashboard', 'animal-sponsorship'),
            'manage_options',
            'animal-sponsorship-dashboard',
            array($this, 'dashboard_page')
        );

        add_submenu_page(
            'edit.php?post_type=animal',
            __('Year Management', 'animal-sponsorship'),
            __('Year Management', 'animal-sponsorship'),
            'manage_options',
            'animal-sponsorship-years',
            array($this, 'year_management_page')
        );
    }

    /**
     * Settings page callback
     */
    public function settings_page() {
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <form method="post" action="options.php">
                <?php
                settings_fields('animal_sponsorship_settings');
                do_settings_sections('animal_sponsorship_settings');
                submit_button();
                ?>
            </form>

            <h2><?php _e('Shortcodes', 'animal-sponsorship'); ?></h2>
            <p><?php _e('Use these shortcodes to display animals and sponsorship forms on your website:', 'animal-sponsorship'); ?></p>
            
            <table class="widefat">
                <thead>
                    <tr>
                        <th><?php _e('Shortcode', 'animal-sponsorship'); ?></th>
                        <th><?php _e('Description', 'animal-sponsorship'); ?></th>
                        <th><?php _e('Parameters', 'animal-sponsorship'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>[animal_sponsorship_list]</code></td>
                        <td><?php _e('Display all animals in a grid layout', 'animal-sponsorship'); ?></td>
                        <td>
                            <code>per_page</code> - <?php _e('Animals per page (default: 12)', 'animal-sponsorship'); ?><br>
                            <code>show_sponsored</code> - <?php _e('Show sponsored animals (default: yes)', 'animal-sponsorship'); ?>
                        </td>
                    </tr>
                    <tr>
                        <td><code>[animal_sponsorship_form]</code></td>
                        <td><?php _e('Display sponsorship form for a specific animal', 'animal-sponsorship'); ?></td>
                        <td>
                            <code>animal_id</code> - <?php _e('ID of the animal to sponsor', 'animal-sponsorship'); ?>
                        </td>
                    </tr>
                </tbody>
            </table>

            <h2><?php _e('SWISH Integration', 'animal-sponsorship'); ?></h2>
            <p><?php _e('This plugin generates QR codes for SWISH payments. Make sure to:', 'animal-sponsorship'); ?></p>
            <ul>
                <li><?php _e('Set your correct SWISH phone number above', 'animal-sponsorship'); ?></li>
                <li><?php _e('Test payments with small amounts first', 'animal-sponsorship'); ?></li>
                <li><?php _e('Manually verify payments in your SWISH app', 'animal-sponsorship'); ?></li>
                <li><?php _e('Confirm sponsorships in the admin panel after receiving payment', 'animal-sponsorship'); ?></li>
            </ul>
        </div>
        <?php
    }

    /**
     * Dashboard page callback
     */
    public function dashboard_page() {
        $animal_manager = new AnimalSponsorship_Animal_Manager();
        $sponsorship_manager = new AnimalSponsorship_Sponsorship_Manager();
        $database = new AnimalSponsorship_Database();
        
        $current_year = get_option('animal_sponsorship_current_year', date('Y') + 1);
        $selected_year = isset($_GET['year']) ? intval($_GET['year']) : $current_year;
        
        $stats = $animal_manager->get_sponsorship_stats($selected_year);
        $sponsorship_stats = $sponsorship_manager->get_statistics();
        $db_stats = $database->get_database_stats();
        
        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            
            <!-- Year Selector -->
            <div class="year-selector-admin">
                <label for="admin-year-select"><?php _e('Select Year:', 'animal-sponsorship'); ?></label>
                <select id="admin-year-select" onchange="changeAdminYear(this.value)">
                    <?php for ($year = date('Y'); $year <= date('Y') + 5; $year++): ?>
                        <option value="<?php echo $year; ?>" <?php selected($selected_year, $year); ?>>
                            <?php echo $year; ?>
                        </option>
                    <?php endfor; ?>
                </select>
                <span class="year-info">
                    <?php if ($selected_year == $current_year): ?>
                        <span class="current-year-badge"><?php _e('Current', 'animal-sponsorship'); ?></span>
                    <?php endif; ?>
                </span>
            </div>
            
            <div class="animal-sponsorship-dashboard">
                <!-- Statistics Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3><?php printf(__('Total Animals (%d)', 'animal-sponsorship'), $selected_year); ?></h3>
                        <div class="stat-number"><?php echo $stats['total_animals']; ?></div>
                    </div>
                    
                    <div class="stat-card">
                        <h3><?php _e('Sponsored Animals', 'animal-sponsorship'); ?></h3>
                        <div class="stat-number"><?php echo $stats['sponsored_animals']; ?></div>
                        <div class="stat-subtitle"><?php echo $stats['sponsorship_rate']; ?>% <?php _e('sponsored', 'animal-sponsorship'); ?></div>
                    </div>
                    
                    <div class="stat-card">
                        <h3><?php _e('Available Animals', 'animal-sponsorship'); ?></h3>
                        <div class="stat-number"><?php echo $stats['available_animals']; ?></div>
                    </div>
                    
                    <div class="stat-card">
                        <h3><?php _e('Total Revenue', 'animal-sponsorship'); ?></h3>
                        <div class="stat-number"><?php echo number_format($stats['total_revenue'], 0, ',', ' '); ?> SEK</div>
                    </div>
                    
                    <div class="stat-card">
                        <h3><?php _e('Pending Payments', 'animal-sponsorship'); ?></h3>
                        <div class="stat-number"><?php echo $stats['pending_payments']; ?></div>
                        <?php if ($stats['pending_payments'] > 0): ?>
                            <a href="<?php echo admin_url('edit.php?post_type=animal&page=animal-sponsorships'); ?>" class="button button-primary">
                                <?php _e('Review Payments', 'animal-sponsorship'); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="dashboard-section">
                    <h2><?php _e('Recent Sponsorships', 'animal-sponsorship'); ?></h2>
                    <?php
                    $recent_sponsorships = $sponsorship_manager->get_sponsorships(array(
                        'limit' => 10,
                        'orderby' => 'created_at',
                        'order' => 'DESC'
                    ));
                    
                    if (!empty($recent_sponsorships)): ?>
                        <table class="wp-list-table widefat fixed striped">
                            <thead>
                                <tr>
                                    <th><?php _e('Animal', 'animal-sponsorship'); ?></th>
                                    <th><?php _e('Sponsor', 'animal-sponsorship'); ?></th>
                                    <th><?php _e('Type', 'animal-sponsorship'); ?></th>
                                    <th><?php _e('Amount', 'animal-sponsorship'); ?></th>
                                    <th><?php _e('Status', 'animal-sponsorship'); ?></th>
                                    <th><?php _e('Date', 'animal-sponsorship'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_sponsorships as $sponsorship): ?>
                                    <tr>
                                        <td><?php echo esc_html($sponsorship->animal_name); ?></td>
                                        <td><?php echo esc_html($sponsorship->sponsor_name); ?></td>
                                        <td><?php echo esc_html(ucfirst($sponsorship->sponsor_type)); ?></td>
                                        <td><?php echo number_format($sponsorship->animal_price, 0, ',', ' '); ?> SEK</td>
                                        <td>
                                            <span class="status status-<?php echo esc_attr($sponsorship->status); ?>">
                                                <?php echo esc_html(ucfirst($sponsorship->status)); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date_i18n(get_option('date_format'), strtotime($sponsorship->created_at)); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p><?php _e('No sponsorships yet.', 'animal-sponsorship'); ?></p>
                    <?php endif; ?>
                </div>

                <!-- Quick Actions -->
                <div class="dashboard-section">
                    <h2><?php _e('Quick Actions', 'animal-sponsorship'); ?></h2>
                    <div class="quick-actions">
                        <a href="<?php echo admin_url('post-new.php?post_type=animal'); ?>" class="button button-primary">
                            <?php _e('Add New Animal', 'animal-sponsorship'); ?>
                        </a>
                        <a href="<?php echo admin_url('edit.php?post_type=animal&page=animal-sponsorships'); ?>" class="button">
                            <?php _e('Manage Sponsorships', 'animal-sponsorship'); ?>
                        </a>
                        <a href="<?php echo admin_url('edit.php?post_type=animal&page=animal-sponsorship-stats'); ?>" class="button">
                            <?php _e('View Statistics', 'animal-sponsorship'); ?>
                        </a>
                        <a href="<?php echo admin_url('edit.php?post_type=animal&page=animal-sponsorship-years'); ?>" class="button">
                            <?php _e('Manage Years', 'animal-sponsorship'); ?>
                        </a>
                        <button type="button" class="button" onclick="exportSponsorships()">
                            <?php _e('Export Data', 'animal-sponsorship'); ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <script>
        function exportSponsorships() {
            if (confirm('<?php _e('Export all sponsorship data to CSV?', 'animal-sponsorship'); ?>')) {
                var form = document.createElement('form');
                form.method = 'POST';
                form.action = ajaxurl;
                
                var actionField = document.createElement('input');
                actionField.type = 'hidden';
                actionField.name = 'action';
                actionField.value = 'export_sponsorships';
                
                var nonceField = document.createElement('input');
                nonceField.type = 'hidden';
                nonceField.name = 'nonce';
                nonceField.value = '<?php echo wp_create_nonce('export_sponsorships'); ?>';
                
                form.appendChild(actionField);
                form.appendChild(nonceField);
                document.body.appendChild(form);
                form.submit();
                document.body.removeChild(form);
            }
        }
        
        function changeAdminYear(year) {
            var url = new URL(window.location);
            url.searchParams.set('year', year);
            window.location.href = url.toString();
        }
        </script>
        <?php
    }

    /**
     * Year management page
     */
    public function year_management_page() {
        if (isset($_POST['set_current_year']) && wp_verify_nonce($_POST['year_nonce'], 'set_current_year')) {
            $new_year = intval($_POST['current_year']);
            if ($new_year >= date('Y') && $new_year <= date('Y') + 10) {
                update_option('animal_sponsorship_current_year', $new_year);
                echo '<div class="notice notice-success"><p>' . __('Current sponsorship year updated successfully!', 'animal-sponsorship') . '</p></div>';
            }
        }
        
        $current_year = get_option('animal_sponsorship_current_year', date('Y') + 1);
        $animal_manager = new AnimalSponsorship_Animal_Manager();
        
        ?>
        <div class="wrap">
            <h1><?php _e('Year Management', 'animal-sponsorship'); ?></h1>
            
            <div class="year-management-container">
                <div class="current-year-section">
                    <h2><?php _e('Current Sponsorship Year', 'animal-sponsorship'); ?></h2>
                    <form method="post">
                        <?php wp_nonce_field('set_current_year', 'year_nonce'); ?>
                        <table class="form-table">
                            <tr>
                                <th scope="row"><?php _e('Active Year', 'animal-sponsorship'); ?></th>
                                <td>
                                    <select name="current_year">
                                        <?php for ($year = date('Y'); $year <= date('Y') + 10; $year++): ?>
                                            <option value="<?php echo $year; ?>" <?php selected($current_year, $year); ?>>
                                                <?php echo $year; ?>
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                    <p class="description">
                                        <?php _e('This is the year that new animals will be assigned to by default and the year shown in the frontend overview.', 'animal-sponsorship'); ?>
                                    </p>
                                </td>
                            </tr>
                        </table>
                        <p class="submit">
                            <input type="submit" name="set_current_year" class="button button-primary" value="<?php _e('Update Current Year', 'animal-sponsorship'); ?>">
                        </p>
                    </form>
                </div>
                
                <div class="years-overview-section">
                    <h2><?php _e('Years Overview', 'animal-sponsorship'); ?></h2>
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th><?php _e('Year', 'animal-sponsorship'); ?></th>
                                <th><?php _e('Total Animals', 'animal-sponsorship'); ?></th>
                                <th><?php _e('Sponsored', 'animal-sponsorship'); ?></th>
                                <th><?php _e('Available', 'animal-sponsorship'); ?></th>
                                <th><?php _e('Progress', 'animal-sponsorship'); ?></th>
                                <th><?php _e('Actions', 'animal-sponsorship'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php for ($year = date('Y'); $year <= date('Y') + 5; $year++): 
                                $stats = $animal_manager->get_sponsorship_stats($year);
                                ?>
                                <tr<?php if ($year == $current_year) echo ' class="current-year-row"'; ?>>
                                    <td>
                                        <?php echo $year; ?>
                                        <?php if ($year == $current_year): ?>
                                            <span class="current-badge"><?php _e('Current', 'animal-sponsorship'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $stats['total_animals']; ?></td>
                                    <td><?php echo $stats['sponsored_animals']; ?></td>
                                    <td><?php echo $stats['available_animals']; ?></td>
                                    <td>
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?php echo $stats['sponsorship_rate']; ?>%"></div>
                                        </div>
                                        <?php echo $stats['sponsorship_rate']; ?>%
                                    </td>
                                    <td>
                                        <a href="<?php echo admin_url('edit.php?post_type=animal&page=animal-sponsorship-dashboard&year=' . $year); ?>" class="button button-small">
                                            <?php _e('View Dashboard', 'animal-sponsorship'); ?>
                                        </a>
                                        <a href="<?php echo home_url('/animals/?year=' . $year); ?>" class="button button-small" target="_blank">
                                            <?php _e('View Frontend', 'animal-sponsorship'); ?>
                                        </a>
                                    </td>
                                </tr>
                            <?php endfor; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <style>
        .year-management-container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-top: 20px;
        }
        
        .current-year-section {
            margin-bottom: 40px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e1e1e1;
        }
        
        .current-year-row {
            background: #f0f8ff !important;
        }
        
        .current-badge {
            background: #007cba;
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            margin-left: 8px;
        }
        
        .progress-bar {
            width: 100px;
            height: 10px;
            background: #e1e1e1;
            border-radius: 5px;
            overflow: hidden;
            display: inline-block;
            margin-right: 8px;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #007cba, #00a0d2);
            transition: width 0.3s ease;
        }
        </style>
        <?php
    }

    /**
     * Show admin notices
     */
    public function show_admin_notices() {
        // Check if SWISH number is set
        $options = get_option('animal_sponsorship_options', array());
        if (empty($options['swish_number']) || $options['swish_number'] === '1234567890') {
            ?>
            <div class="notice notice-warning">
                <p>
                    <?php _e('Please configure your SWISH phone number in the', 'animal-sponsorship'); ?>
                    <a href="<?php echo admin_url('edit.php?post_type=animal&page=animal-sponsorship-settings'); ?>">
                        <?php _e('Animal Sponsorship settings', 'animal-sponsorship'); ?>
                    </a>.
                </p>
            </div>
            <?php
        }
    }

    /**
     * Handle verify payment AJAX request
     */
    public function handle_verify_payment() {
        check_ajax_referer('verify_payment_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions.', 'animal-sponsorship'));
        }

        $sponsorship_id = intval($_POST['sponsorship_id']);
        $sponsorship_manager = new AnimalSponsorship_Sponsorship_Manager();
        $database = new AnimalSponsorship_Database();

        $result = $sponsorship_manager->confirm_payment($sponsorship_id);

        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }

        // Log the action
        $database->log_payment_action($sponsorship_id, 'payment_verified', 'Payment manually verified by admin');

        wp_send_json_success(__('Payment verified and sponsorship confirmed!', 'animal-sponsorship'));
    }

    /**
     * Handle cancel sponsorship AJAX request
     */
    public function handle_cancel_sponsorship() {
        check_ajax_referer('cancel_sponsorship_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Insufficient permissions.', 'animal-sponsorship'));
        }

        $sponsorship_id = intval($_POST['sponsorship_id']);
        $sponsorship_manager = new AnimalSponsorship_Sponsorship_Manager();
        $database = new AnimalSponsorship_Database();

        $result = $sponsorship_manager->cancel_sponsorship($sponsorship_id);

        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }

        // Log the action
        $database->log_payment_action($sponsorship_id, 'sponsorship_cancelled', 'Sponsorship cancelled by admin');

        wp_send_json_success(__('Sponsorship cancelled successfully!', 'animal-sponsorship'));
    }

    /**
     * Handle export sponsorships request
     */
    public function handle_export_sponsorships() {
        check_ajax_referer('export_sponsorships', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_die(__('Insufficient permissions.', 'animal-sponsorship'));
        }

        $database = new AnimalSponsorship_Database();
        $csv_data = $database->export_sponsorships_csv();

        $filename = 'animal-sponsorships-' . date('Y-m-d') . '.csv';

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache, must-revalidate');
        header('Expires: 0');

        echo $csv_data;
        exit;
    }

    /**
     * Settings sections callbacks
     */
    public function general_settings_section() {
        echo '<p>' . __('General plugin settings for your 4H farm.', 'animal-sponsorship') . '</p>';
    }

    public function payment_settings_section() {
        echo '<p>' . __('Configure SWISH payment settings.', 'animal-sponsorship') . '</p>';
    }

    public function email_settings_section() {
        echo '<p>' . __('Email notification settings.', 'animal-sponsorship') . '</p>';
    }

    /**
     * Field callbacks
     */
    public function text_field_callback($args) {
        $options = get_option('animal_sponsorship_options', array());
        $value = isset($options[$args['field']]) ? $options[$args['field']] : $args['default'];
        echo '<input type="text" name="animal_sponsorship_options[' . $args['field'] . ']" value="' . esc_attr($value) . '" class="regular-text" />';
    }

    public function number_field_callback($args) {
        $options = get_option('animal_sponsorship_options', array());
        $value = isset($options[$args['field']]) ? $options[$args['field']] : $args['default'];
        $min = isset($args['min']) ? ' min="' . $args['min'] . '"' : '';
        $max = isset($args['max']) ? ' max="' . $args['max'] . '"' : '';
        echo '<input type="number" name="animal_sponsorship_options[' . $args['field'] . ']" value="' . esc_attr($value) . '" class="small-text"' . $min . $max . ' />';
    }

    public function email_field_callback($args) {
        $options = get_option('animal_sponsorship_options', array());
        $value = isset($options[$args['field']]) ? $options[$args['field']] : $args['default'];
        echo '<input type="email" name="animal_sponsorship_options[' . $args['field'] . ']" value="' . esc_attr($value) . '" class="regular-text" />';
    }

    public function checkbox_field_callback($args) {
        $options = get_option('animal_sponsorship_options', array());
        $value = isset($options[$args['field']]) ? $options[$args['field']] : $args['default'];
        $checked = ($value === 'yes') ? 'checked="checked"' : '';
        echo '<input type="checkbox" name="animal_sponsorship_options[' . $args['field'] . ']" value="yes" ' . $checked . ' />';
        echo '<label for="animal_sponsorship_options[' . $args['field'] . ']">' . __('Enable', 'animal-sponsorship') . '</label>';
    }

    public function year_field_callback($args) {
        $options = get_option('animal_sponsorship_options', array());
        $value = isset($options[$args['field']]) ? $options[$args['field']] : $args['default'];
        
        echo '<select name="animal_sponsorship_options[' . $args['field'] . ']" class="regular-text">';
        for ($year = date('Y'); $year <= date('Y') + 10; $year++) {
            echo '<option value="' . $year . '"' . selected($value, $year, false) . '>' . $year . '</option>';
        }
        echo '</select>';
        echo '<p class="description">' . __('The current year for new sponsorships. This affects which animals are shown by default.', 'animal-sponsorship') . '</p>';
        
        // Sync with the separate option
        if (isset($_POST['animal_sponsorship_options']) && isset($_POST['animal_sponsorship_options'][$args['field']])) {
            update_option('animal_sponsorship_current_year', intval($_POST['animal_sponsorship_options'][$args['field']]));
        }
    }
}