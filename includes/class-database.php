<?php
/**
 * Database Management Class
 * 
 * Handles database operations and schema management for the plugin
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class AnimalSponsorship_Database {

    /**
     * Database version
     */
    const DB_VERSION = '1.0.0';

    /**
     * Constructor
     */
    public function __construct() {
        add_action('plugins_loaded', array($this, 'check_database_version'));
    }

    /**
     * Check if database needs to be updated
     */
    public function check_database_version() {
        $installed_version = get_option('animal_sponsorship_db_version', '0');
        
        if (version_compare($installed_version, self::DB_VERSION, '<')) {
            $this->create_tables();
            $this->update_database_version();
        }
    }

    /**
     * Create or update database tables
     */
    public function create_tables() {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();

        // Sponsorships table
        $sponsorships_table = $wpdb->prefix . 'animal_sponsorships';
        $sponsorships_sql = "CREATE TABLE $sponsorships_table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            animal_id bigint(20) NOT NULL,
            sponsor_name varchar(255) NOT NULL,
            sponsor_email varchar(255) NOT NULL,
            sponsor_type enum('individual','family','company') NOT NULL DEFAULT 'individual',
            sponsor_phone varchar(50) DEFAULT NULL,
            sponsor_company varchar(255) DEFAULT NULL,
            sponsor_message text DEFAULT NULL,
            sponsor_address text DEFAULT NULL,
            status enum('pending','confirmed','cancelled','expired') NOT NULL DEFAULT 'pending',
            payment_reference varchar(100) DEFAULT NULL,
            amount decimal(10,2) DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            confirmed_at datetime DEFAULT NULL,
            expires_at datetime DEFAULT NULL,
            notes text DEFAULT NULL,
            PRIMARY KEY (id),
            KEY animal_id (animal_id),
            KEY sponsor_email (sponsor_email),
            KEY status (status),
            KEY created_at (created_at)
        ) $charset_collate;";

        // Payment logs table for tracking payment verification attempts
        $payment_logs_table = $wpdb->prefix . 'animal_sponsorship_payment_logs';
        $payment_logs_sql = "CREATE TABLE $payment_logs_table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            sponsorship_id mediumint(9) NOT NULL,
            action varchar(50) NOT NULL,
            details text DEFAULT NULL,
            user_id bigint(20) DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY sponsorship_id (sponsorship_id),
            KEY action (action),
            KEY created_at (created_at)
        ) $charset_collate;";

        // Settings table for plugin configuration
        $settings_table = $wpdb->prefix . 'animal_sponsorship_settings';
        $settings_sql = "CREATE TABLE $settings_table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            setting_key varchar(100) NOT NULL,
            setting_value longtext DEFAULT NULL,
            autoload enum('yes','no') NOT NULL DEFAULT 'yes',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY setting_key (setting_key),
            KEY autoload (autoload)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        
        dbDelta($sponsorships_sql);
        dbDelta($payment_logs_sql);
        dbDelta($settings_sql);

        // Insert default settings
        $this->insert_default_settings();
    }

    /**
     * Insert default plugin settings
     */
    private function insert_default_settings() {
        global $wpdb;
        $settings_table = $wpdb->prefix . 'animal_sponsorship_settings';

        $default_settings = array(
            'swish_number' => '1234567890',
            'admin_email' => get_option('admin_email'),
            'farm_name' => '4H Farm Sweden',
            'sponsorship_year' => '2026',
            'email_from_name' => get_bloginfo('name'),
            'email_from_address' => get_option('admin_email'),
            'payment_timeout_days' => '7',
            'allow_company_sponsorship' => 'yes',
            'allow_family_sponsorship' => 'yes',
            'currency_symbol' => 'SEK',
            'qr_code_size' => '300',
            'enable_email_notifications' => 'yes',
            'cleanup_old_records' => 'yes',
            'cleanup_interval_days' => '90'
        );

        foreach ($default_settings as $key => $value) {
            $existing = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM $settings_table WHERE setting_key = %s",
                $key
            ));

            if (!$existing) {
                $wpdb->insert(
                    $settings_table,
                    array(
                        'setting_key' => $key,
                        'setting_value' => $value
                    ),
                    array('%s', '%s')
                );
            }
        }
    }

    /**
     * Get plugin setting
     * 
     * @param string $key Setting key
     * @param mixed $default Default value if setting not found
     * @return mixed Setting value
     */
    public function get_setting($key, $default = null) {
        global $wpdb;
        $settings_table = $wpdb->prefix . 'animal_sponsorship_settings';

        $value = $wpdb->get_var($wpdb->prepare(
            "SELECT setting_value FROM $settings_table WHERE setting_key = %s",
            $key
        ));

        return $value !== null ? $value : $default;
    }

    /**
     * Update plugin setting
     * 
     * @param string $key Setting key
     * @param mixed $value Setting value
     * @return bool True on success, false on failure
     */
    public function update_setting($key, $value) {
        global $wpdb;
        $settings_table = $wpdb->prefix . 'animal_sponsorship_settings';

        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $settings_table WHERE setting_key = %s",
            $key
        ));

        if ($existing) {
            $result = $wpdb->update(
                $settings_table,
                array('setting_value' => $value),
                array('setting_key' => $key),
                array('%s'),
                array('%s')
            );
        } else {
            $result = $wpdb->insert(
                $settings_table,
                array(
                    'setting_key' => $key,
                    'setting_value' => $value
                ),
                array('%s', '%s')
            );
        }

        return $result !== false;
    }

    /**
     * Log payment action
     * 
     * @param int $sponsorship_id Sponsorship ID
     * @param string $action Action performed
     * @param string $details Action details
     * @param int $user_id User who performed action
     * @return bool True on success, false on failure
     */
    public function log_payment_action($sponsorship_id, $action, $details = '', $user_id = null) {
        global $wpdb;
        $payment_logs_table = $wpdb->prefix . 'animal_sponsorship_payment_logs';

        if ($user_id === null) {
            $user_id = get_current_user_id();
        }

        $result = $wpdb->insert(
            $payment_logs_table,
            array(
                'sponsorship_id' => $sponsorship_id,
                'action' => $action,
                'details' => $details,
                'user_id' => $user_id
            ),
            array('%d', '%s', '%s', '%d')
        );

        return $result !== false;
    }

    /**
     * Get payment logs for a sponsorship
     * 
     * @param int $sponsorship_id Sponsorship ID
     * @return array Payment logs
     */
    public function get_payment_logs($sponsorship_id) {
        global $wpdb;
        $payment_logs_table = $wpdb->prefix . 'animal_sponsorship_payment_logs';

        return $wpdb->get_results($wpdb->prepare(
            "SELECT pl.*, u.display_name as user_name 
             FROM $payment_logs_table pl
             LEFT JOIN {$wpdb->users} u ON pl.user_id = u.ID
             WHERE pl.sponsorship_id = %d
             ORDER BY pl.created_at DESC",
            $sponsorship_id
        ));
    }

    /**
     * Clean up expired sponsorships
     * 
     * @return int Number of records cleaned up
     */
    public function cleanup_expired_sponsorships() {
        global $wpdb;
        $sponsorships_table = $wpdb->prefix . 'animal_sponsorships';

        // Mark pending sponsorships as expired if they're older than the timeout period
        $timeout_days = $this->get_setting('payment_timeout_days', 7);
        
        $expired_count = $wpdb->query($wpdb->prepare(
            "UPDATE $sponsorships_table 
             SET status = 'expired' 
             WHERE status = 'pending' 
             AND created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
            $timeout_days
        ));

        // Log the cleanup action
        if ($expired_count > 0) {
            $this->log_payment_action(
                0, 
                'cleanup_expired', 
                sprintf('Marked %d sponsorships as expired', $expired_count),
                0
            );
        }

        return $expired_count;
    }

    /**
     * Delete old records based on settings
     * 
     * @return array Cleanup results
     */
    public function cleanup_old_records() {
        global $wpdb;
        $sponsorships_table = $wpdb->prefix . 'animal_sponsorships';
        $payment_logs_table = $wpdb->prefix . 'animal_sponsorship_payment_logs';

        $cleanup_enabled = $this->get_setting('cleanup_old_records', 'yes') === 'yes';
        if (!$cleanup_enabled) {
            return array('sponsorships' => 0, 'logs' => 0);
        }

        $cleanup_days = intval($this->get_setting('cleanup_interval_days', 90));

        // Delete old cancelled and expired sponsorships
        $deleted_sponsorships = $wpdb->query($wpdb->prepare(
            "DELETE FROM $sponsorships_table 
             WHERE status IN ('cancelled', 'expired') 
             AND created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
            $cleanup_days
        ));

        // Delete old payment logs (keep logs for confirmed sponsorships)
        $deleted_logs = $wpdb->query($wpdb->prepare(
            "DELETE pl FROM $payment_logs_table pl
             LEFT JOIN $sponsorships_table s ON pl.sponsorship_id = s.id
             WHERE pl.created_at < DATE_SUB(NOW(), INTERVAL %d DAY)
             AND (s.id IS NULL OR s.status != 'confirmed')",
            $cleanup_days
        ));

        return array(
            'sponsorships' => intval($deleted_sponsorships),
            'logs' => intval($deleted_logs)
        );
    }

    /**
     * Get database statistics
     * 
     * @return array Database statistics
     */
    public function get_database_stats() {
        global $wpdb;
        $sponsorships_table = $wpdb->prefix . 'animal_sponsorships';
        $payment_logs_table = $wpdb->prefix . 'animal_sponsorship_payment_logs';

        $stats = array();

        // Total records
        $stats['total_sponsorships'] = intval($wpdb->get_var("SELECT COUNT(*) FROM $sponsorships_table"));
        $stats['total_payment_logs'] = intval($wpdb->get_var("SELECT COUNT(*) FROM $payment_logs_table"));

        // Records by status
        $status_counts = $wpdb->get_results("
            SELECT status, COUNT(*) as count 
            FROM $sponsorships_table 
            GROUP BY status
        ");

        foreach ($status_counts as $status) {
            $stats['by_status'][$status->status] = intval($status->count);
        }

        // Database size
        $table_sizes = $wpdb->get_results("
            SELECT 
                table_name,
                ROUND(((data_length + index_length) / 1024 / 1024), 2) AS size_mb
            FROM information_schema.TABLES 
            WHERE table_schema = DATABASE()
            AND table_name IN ('$sponsorships_table', '$payment_logs_table')
        ");

        foreach ($table_sizes as $table) {
            $stats['table_sizes'][$table->table_name] = floatval($table->size_mb);
        }

        return $stats;
    }

    /**
     * Update database version
     */
    private function update_database_version() {
        update_option('animal_sponsorship_db_version', self::DB_VERSION);
    }

    /**
     * Drop all plugin tables (used during uninstall)
     */
    public function drop_tables() {
        global $wpdb;

        $tables = array(
            $wpdb->prefix . 'animal_sponsorships',
            $wpdb->prefix . 'animal_sponsorship_payment_logs',
            $wpdb->prefix . 'animal_sponsorship_settings'
        );

        foreach ($tables as $table) {
            $wpdb->query("DROP TABLE IF EXISTS $table");
        }

        delete_option('animal_sponsorship_db_version');
    }

    /**
     * Export sponsorship data to CSV
     * 
     * @param array $filters Optional filters
     * @return string CSV data
     */
    public function export_sponsorships_csv($filters = array()) {
        global $wpdb;
        $sponsorships_table = $wpdb->prefix . 'animal_sponsorships';

        $where_conditions = array();
        $where_values = array();

        if (!empty($filters['status'])) {
            $where_conditions[] = "s.status = %s";
            $where_values[] = $filters['status'];
        }

        if (!empty($filters['from_date'])) {
            $where_conditions[] = "s.created_at >= %s";
            $where_values[] = $filters['from_date'];
        }

        if (!empty($filters['to_date'])) {
            $where_conditions[] = "s.created_at <= %s";
            $where_values[] = $filters['to_date'];
        }

        $where_clause = '';
        if (!empty($where_conditions)) {
            $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
        }

        $query = "
            SELECT 
                s.*,
                p.post_title as animal_name,
                pm.meta_value as animal_price
            FROM $sponsorships_table s
            LEFT JOIN {$wpdb->posts} p ON s.animal_id = p.ID
            LEFT JOIN {$wpdb->postmeta} pm ON s.animal_id = pm.post_id AND pm.meta_key = '_sponsorship_price'
            $where_clause
            ORDER BY s.created_at DESC
        ";

        if (!empty($where_values)) {
            $results = $wpdb->get_results($wpdb->prepare($query, $where_values), ARRAY_A);
        } else {
            $results = $wpdb->get_results($query, ARRAY_A);
        }

        // Generate CSV
        $csv = '';
        
        // Headers
        if (!empty($results)) {
            $headers = array_keys($results[0]);
            $csv .= implode(',', array_map(array($this, 'csv_escape'), $headers)) . "\n";
            
            // Data rows
            foreach ($results as $row) {
                $csv .= implode(',', array_map(array($this, 'csv_escape'), $row)) . "\n";
            }
        }

        return $csv;
    }

    /**
     * Escape CSV field
     * 
     * @param string $field Field value
     * @return string Escaped field
     */
    private function csv_escape($field) {
        if (is_null($field)) {
            return '';
        }
        
        $field = str_replace('"', '""', $field);
        
        if (strpos($field, ',') !== false || strpos($field, '"') !== false || strpos($field, "\n") !== false) {
            $field = '"' . $field . '"';
        }
        
        return $field;
    }
}