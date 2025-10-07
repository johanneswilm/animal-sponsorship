<?php
/**
 * SWISH QR Code Generator Class
 * 
 * Generates QR codes for SWISH payments in Sweden
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class AnimalSponsorship_Swish_QR {

    /**
     * SWISH phone number for the 4H farm
     * This should be configured in WordPress admin
     */
    private $swish_number;

    /**
     * Constructor
     */
    public function __construct() {
        $this->swish_number = get_option('animal_sponsorship_swish_number', '1234567890');
    }

    /**
     * Generate SWISH QR code for payment
     * 
     * @param float $amount Payment amount in SEK
     * @param int $sponsorship_id Unique sponsorship ID for reference
     * @return string QR code data URL or external service URL
     */
    public function generate_qr_code($amount, $sponsorship_id) {
        // Format amount to 2 decimal places
        $formatted_amount = number_format((float)$amount, 2, '.', '');
        
        // Create message for payment reference
        $message = sprintf(
            __('Animal sponsorship #%d - 4H Farm', 'animal-sponsorship'), 
            $sponsorship_id
        );
        
        // Limit message to 50 characters (SWISH limit)
        $message = substr($message, 0, 50);
        
        // Create SWISH payment URL according to SWISH specifications
        // Format: swish://payment?phone=XXXXXXXXXX&amount=XXX.XX&message=XXXXXXXX
        $swish_url = sprintf(
            'swish://payment?phone=%s&amount=%s&message=%s',
            urlencode($this->swish_number),
            urlencode($formatted_amount),
            urlencode($message)
        );
        
        // Generate QR code using online service (you can replace with local library)
        $qr_code_url = $this->generate_qr_image($swish_url, $sponsorship_id);
        
        return $qr_code_url;
    }

    /**
     * Generate QR code image
     * 
     * @param string $data Data to encode in QR code
     * @param int $sponsorship_id Sponsorship ID for filename
     * @return string URL to QR code image
     */
    private function generate_qr_image($data, $sponsorship_id) {
        // Option 1: Use Google Charts API (simple but requires internet)
        $google_charts_url = sprintf(
            'https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl=%s&choe=UTF-8',
            urlencode($data)
        );
        
        // Option 2: Save QR code locally using a PHP QR library
        // This would require installing a QR code library like endroid/qr-code
        $local_qr_path = $this->save_qr_code_locally($data, $sponsorship_id);
        
        // Return local path if available, otherwise use Google Charts
        return $local_qr_path ? $local_qr_path : $google_charts_url;
    }

    /**
     * Save QR code locally (requires QR code library)
     * 
     * @param string $data Data to encode
     * @param int $sponsorship_id Sponsorship ID
     * @return string|false Local URL or false if failed
     */
    private function save_qr_code_locally($data, $sponsorship_id) {
        // Check if we have a QR code library available
        if (!class_exists('Endroid\QrCode\QrCode')) {
            return false;
        }
        
        try {
            // Create uploads directory for QR codes
            $upload_dir = wp_upload_dir();
            $qr_dir = $upload_dir['basedir'] . '/animal-sponsorship-qr/';
            
            if (!file_exists($qr_dir)) {
                wp_mkdir_p($qr_dir);
            }
            
            // Generate QR code
            $qr_code = new \Endroid\QrCode\QrCode($data);
            $qr_code->setSize(300);
            $qr_code->setMargin(10);
            
            // Save to file
            $filename = 'qr-' . $sponsorship_id . '-' . time() . '.png';
            $file_path = $qr_dir . $filename;
            $qr_code->writeFile($file_path);
            
            // Return URL
            return $upload_dir['baseurl'] . '/animal-sponsorship-qr/' . $filename;
            
        } catch (Exception $e) {
            error_log('QR Code generation error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get SWISH payment details for display
     * 
     * @param float $amount Payment amount
     * @param int $sponsorship_id Sponsorship ID
     * @return array Payment details
     */
    public function get_payment_details($amount, $sponsorship_id) {
        $formatted_amount = number_format((float)$amount, 2, ',', ' ');
        
        return array(
            'phone' => $this->swish_number,
            'amount' => $formatted_amount . ' SEK',
            'message' => sprintf(
                __('Animal sponsorship #%d - 4H Farm', 'animal-sponsorship'), 
                $sponsorship_id
            ),
            'instructions' => array(
                __('1. Open the SWISH app on your phone', 'animal-sponsorship'),
                __('2. Scan the QR code or enter the payment details manually', 'animal-sponsorship'),
                __('3. Confirm the payment in your SWISH app', 'animal-sponsorship'),
                __('4. Your sponsorship will be confirmed once payment is received', 'animal-sponsorship')
            )
        );
    }

    /**
     * Validate SWISH phone number format
     * 
     * @param string $phone Phone number to validate
     * @return bool True if valid Swedish phone number
     */
    public function validate_swish_number($phone) {
        // Remove spaces and dashes
        $clean_phone = preg_replace('/[\s\-]/', '', $phone);
        
        // Swedish phone number validation
        // Should be 10 digits, starting with 07 for mobile
        return preg_match('/^07\d{8}$/', $clean_phone);
    }

    /**
     * Format phone number for display
     * 
     * @param string $phone Phone number
     * @return string Formatted phone number
     */
    public function format_phone_number($phone) {
        $clean_phone = preg_replace('/[\s\-]/', '', $phone);
        
        if (strlen($clean_phone) == 10) {
            return substr($clean_phone, 0, 3) . '-' . substr($clean_phone, 3, 3) . ' ' . substr($clean_phone, 6, 2) . ' ' . substr($clean_phone, 8, 2);
        }
        
        return $phone;
    }

    /**
     * Clean up old QR code files
     * Called by cron job to remove old QR codes
     */
    public function cleanup_old_qr_codes() {
        $upload_dir = wp_upload_dir();
        $qr_dir = $upload_dir['basedir'] . '/animal-sponsorship-qr/';
        
        if (!file_exists($qr_dir)) {
            return;
        }
        
        $files = glob($qr_dir . 'qr-*.png');
        $week_ago = time() - (7 * 24 * 60 * 60); // 7 days ago
        
        foreach ($files as $file) {
            if (filemtime($file) < $week_ago) {
                unlink($file);
            }
        }
    }

    /**
     * Get SWISH deep link for mobile browsers
     * 
     * @param float $amount Payment amount
     * @param int $sponsorship_id Sponsorship ID
     * @return string SWISH deep link URL
     */
    public function get_swish_deep_link($amount, $sponsorship_id) {
        $formatted_amount = number_format((float)$amount, 2, '.', '');
        $message = sprintf(
            __('Animal sponsorship #%d - 4H Farm', 'animal-sponsorship'), 
            $sponsorship_id
        );
        $message = substr($message, 0, 50);
        
        return sprintf(
            'swish://payment?phone=%s&amount=%s&message=%s',
            urlencode($this->swish_number),
            urlencode($formatted_amount),
            urlencode($message)
        );
    }
}