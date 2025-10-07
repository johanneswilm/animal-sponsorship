<?php
/**
 * Public Class
 * 
 * Handles all public-facing functionality and display
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class AnimalSponsorship_Public {

    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
    }

    /**
     * Initialize public functionality
     */
    public function init() {
        // Add custom body classes
        add_filter('body_class', array($this, 'add_body_classes'));
        
        // Handle form submissions
        add_action('wp_ajax_submit_sponsorship', array($this, 'handle_sponsorship_submission'));
        add_action('wp_ajax_nopriv_submit_sponsorship', array($this, 'handle_sponsorship_submission'));
        
        // Add custom query vars
        add_filter('query_vars', array($this, 'add_query_vars'));
        
        // Handle custom endpoints
        add_action('template_redirect', array($this, 'handle_custom_endpoints'));
        
        // Add meta tags for sponsored animals
        add_action('wp_head', array($this, 'add_animal_meta_tags'));
    }

    /**
     * Add custom body classes
     * 
     * @param array $classes Existing body classes
     * @return array Modified body classes
     */
    public function add_body_classes($classes) {
        if (is_singular('animal')) {
            $classes[] = 'animal-sponsorship-single';
            
            $is_sponsored = get_post_meta(get_the_ID(), '_is_sponsored', true);
            if ($is_sponsored) {
                $classes[] = 'animal-sponsored';
            } else {
                $classes[] = 'animal-available';
            }
        }
        
        if (is_post_type_archive('animal')) {
            $classes[] = 'animal-sponsorship-archive';
        }
        
        return $classes;
    }

    /**
     * Add custom query vars
     * 
     * @param array $vars Existing query vars
     * @return array Modified query vars
     */
    public function add_query_vars($vars) {
        $vars[] = 'sponsorship_success';
        $vars[] = 'sponsorship_id';
        return $vars;
    }

    /**
     * Handle custom endpoints
     */
    public function handle_custom_endpoints() {
        $sponsorship_success = get_query_var('sponsorship_success');
        $sponsorship_id = get_query_var('sponsorship_id');
        
        if ($sponsorship_success && $sponsorship_id) {
            $this->display_sponsorship_success_page($sponsorship_id);
            exit;
        }
    }

    /**
     * Display sponsorship success page
     * 
     * @param int $sponsorship_id Sponsorship ID
     */
    private function display_sponsorship_success_page($sponsorship_id) {
        $sponsorship_manager = new AnimalSponsorship_Sponsorship_Manager();
        $sponsorship = $sponsorship_manager->get_sponsorship($sponsorship_id);
        
        if (!$sponsorship) {
            wp_redirect(home_url());
            exit;
        }
        
        get_header();
        ?>
        <div class="animal-sponsorship-success">
            <div class="container">
                <h1><?php _e('Sponsorship Request Submitted!', 'animal-sponsorship'); ?></h1>
                
                <div class="success-message">
                    <p class="lead">
                        <?php printf(
                            __('Thank you %s for your interest in sponsoring %s!', 'animal-sponsorship'),
                            esc_html($sponsorship->sponsor_name),
                            esc_html($sponsorship->animal_name)
                        ); ?>
                    </p>
                    
                    <div class="payment-instructions">
                        <h2><?php _e('Complete Your Payment', 'animal-sponsorship'); ?></h2>
                        
                        <?php
                        $swish_qr = new AnimalSponsorship_Swish_QR();
                        $payment_details = $swish_qr->get_payment_details($sponsorship->animal_price, $sponsorship_id);
                        $qr_code_url = $swish_qr->generate_qr_code($sponsorship->animal_price, $sponsorship_id);
                        ?>
                        
                        <div class="payment-details">
                            <div class="qr-code-section">
                                <h3><?php _e('Scan QR Code with SWISH', 'animal-sponsorship'); ?></h3>
                                <img src="<?php echo esc_url($qr_code_url); ?>" alt="<?php _e('SWISH QR Code', 'animal-sponsorship'); ?>" class="swish-qr-code" />
                                
                                <p class="mobile-payment">
                                    <a href="<?php echo esc_url($swish_qr->get_swish_deep_link($sponsorship->animal_price, $sponsorship_id)); ?>" class="button button-primary">
                                        <?php _e('Pay with SWISH App', 'animal-sponsorship'); ?>
                                    </a>
                                </p>
                            </div>
                            
                            <div class="manual-payment">
                                <h3><?php _e('Or Pay Manually', 'animal-sponsorship'); ?></h3>
                                <table class="payment-info">
                                    <tr>
                                        <td><?php _e('Phone Number:', 'animal-sponsorship'); ?></td>
                                        <td><strong><?php echo esc_html($swish_qr->format_phone_number($payment_details['phone'])); ?></strong></td>
                                    </tr>
                                    <tr>
                                        <td><?php _e('Amount:', 'animal-sponsorship'); ?></td>
                                        <td><strong><?php echo esc_html($payment_details['amount']); ?></strong></td>
                                    </tr>
                                    <tr>
                                        <td><?php _e('Message:', 'animal-sponsorship'); ?></td>
                                        <td><strong><?php echo esc_html($payment_details['message']); ?></strong></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        
                        <div class="payment-steps">
                            <h3><?php _e('Payment Instructions', 'animal-sponsorship'); ?></h3>
                            <ol>
                                <?php foreach ($payment_details['instructions'] as $instruction): ?>
                                    <li><?php echo esc_html($instruction); ?></li>
                                <?php endforeach; ?>
                            </ol>
                        </div>
                        
                        <div class="important-note">
                            <p><strong><?php _e('Important:', 'animal-sponsorship'); ?></strong> 
                            <?php _e('Your sponsorship will be confirmed once we verify your payment. You will receive a confirmation email when the payment is processed.', 'animal-sponsorship'); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
        get_footer();
    }

    /**
     * Display animals grid
     * 
     * @param array $atts Shortcode attributes
     * @return string HTML output
     */
    public function display_animals_grid($atts) {
        $atts = shortcode_atts(array(
            'per_page' => 12,
            'show_sponsored' => 'yes',
            'species' => '',
            'min_price' => '',
            'max_price' => '',
            'order' => 'ASC',
            'orderby' => 'title'
        ), $atts);

        $animal_manager = new AnimalSponsorship_Animal_Manager();
        
        $args = array(
            'posts_per_page' => intval($atts['per_page']),
            'order' => $atts['order'],
            'orderby' => $atts['orderby']
        );

        if ($atts['show_sponsored'] === 'no') {
            $args['sponsored'] = false;
        }

        if (!empty($atts['species'])) {
            $args['species'] = $atts['species'];
        }

        if (!empty($atts['min_price'])) {
            $args['min_price'] = $atts['min_price'];
        }

        if (!empty($atts['max_price'])) {
            $args['max_price'] = $atts['max_price'];
        }

        $animals = $animal_manager->get_animals($args);

        ob_start();
        ?>
        <div class="animal-sponsorship-grid" data-per-page="<?php echo esc_attr($atts['per_page']); ?>">
            <?php if (!empty($animals)): ?>
                <div class="animals-filters">
                    <div class="filter-group">
                        <label for="species-filter"><?php _e('Filter by Species:', 'animal-sponsorship'); ?></label>
                        <select id="species-filter" class="animal-filter">
                            <option value=""><?php _e('All Species', 'animal-sponsorship'); ?></option>
                            <?php
                            $species_list = $animal_manager->get_species_list();
                            foreach ($species_list as $species) {
                                echo '<option value="' . esc_attr($species) . '">' . esc_html($species) . '</option>';
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="status-filter"><?php _e('Availability:', 'animal-sponsorship'); ?></label>
                        <select id="status-filter" class="animal-filter">
                            <option value=""><?php _e('All Animals', 'animal-sponsorship'); ?></option>
                            <option value="available"><?php _e('Available for Sponsorship', 'animal-sponsorship'); ?></option>
                            <option value="sponsored"><?php _e('Already Sponsored', 'animal-sponsorship'); ?></option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="sort-filter"><?php _e('Sort by:', 'animal-sponsorship'); ?></label>
                        <select id="sort-filter" class="animal-filter">
                            <option value="title-asc"><?php _e('Name (A-Z)', 'animal-sponsorship'); ?></option>
                            <option value="title-desc"><?php _e('Name (Z-A)', 'animal-sponsorship'); ?></option>
                            <option value="price-asc"><?php _e('Price (Low to High)', 'animal-sponsorship'); ?></option>
                            <option value="price-desc"><?php _e('Price (High to Low)', 'animal-sponsorship'); ?></option>
                        </select>
                    </div>
                </div>

                <div class="animals-grid">
                    <?php foreach ($animals as $animal): ?>
                        <?php $animal_data = $animal_manager->get_animal_data($animal); ?>
                        <div class="animal-card <?php echo $animal_data['is_sponsored'] ? 'sponsored' : 'available'; ?>" 
                             data-species="<?php echo esc_attr(strtolower($animal_data['species'])); ?>"
                             data-price="<?php echo esc_attr($animal_data['price']); ?>"
                             data-status="<?php echo $animal_data['is_sponsored'] ? 'sponsored' : 'available'; ?>">
                            
                            <div class="animal-image">
                                <?php if ($animal_data['featured_image']): ?>
                                    <img src="<?php echo esc_url($animal_data['featured_image']); ?>" 
                                         alt="<?php echo esc_attr($animal_data['title']); ?>" />
                                <?php else: ?>
                                    <div class="placeholder-image">
                                        <span class="dashicons dashicons-pets"></span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($animal_data['is_sponsored']): ?>
                                    <div class="sponsored-badge">
                                        <span><?php _e('Sponsored', 'animal-sponsorship'); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="animal-content">
                                <h3 class="animal-name"><?php echo esc_html($animal_data['title']); ?></h3>
                                
                                <div class="animal-meta">
                                    <?php if ($animal_data['species']): ?>
                                        <span class="species"><?php echo esc_html($animal_data['species']); ?></span>
                                    <?php endif; ?>
                                    
                                    <?php if ($animal_data['age']): ?>
                                        <span class="age"><?php echo esc_html($animal_data['age']); ?></span>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if ($animal_data['excerpt']): ?>
                                    <p class="animal-excerpt"><?php echo esc_html($animal_data['excerpt']); ?></p>
                                <?php endif; ?>
                                
                                <div class="animal-price">
                                    <span class="price-amount"><?php echo number_format($animal_data['price'], 0, ',', ' '); ?> SEK</span>
                                    <span class="price-period"><?php _e('for 2026', 'animal-sponsorship'); ?></span>
                                </div>
                                
                                <?php if ($animal_data['is_sponsored']): ?>
                                    <div class="sponsor-info">
                                        <p class="sponsor-text">
                                            <?php printf(
                                                __('Sponsored by %s', 'animal-sponsorship'),
                                                '<strong>' . esc_html($animal_data['sponsor_name']) . '</strong>'
                                            ); ?>
                                        </p>
                                        
                                        <?php if ($animal_data['sponsor_type']): ?>
                                            <span class="sponsor-type sponsor-type-<?php echo esc_attr($animal_data['sponsor_type']); ?>">
                                                <?php
                                                $sponsor_types = array(
                                                    'individual' => __('Individual', 'animal-sponsorship'),
                                                    'family' => __('Family', 'animal-sponsorship'),
                                                    'company' => __('Company', 'animal-sponsorship')
                                                );
                                                echo esc_html($sponsor_types[$animal_data['sponsor_type']] ?? $animal_data['sponsor_type']);
                                                ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="animal-actions">
                                        <button type="button" class="button button-primary sponsor-animal-btn" 
                                                data-animal-id="<?php echo esc_attr($animal_data['id']); ?>"
                                                data-animal-name="<?php echo esc_attr($animal_data['title']); ?>"
                                                data-animal-price="<?php echo esc_attr($animal_data['price']); ?>">
                                            <?php _e('Sponsor This Animal', 'animal-sponsorship'); ?>
                                        </button>
                                        
                                        <a href="<?php echo esc_url($animal_data['permalink']); ?>" class="button button-secondary">
                                            <?php _e('Learn More', 'animal-sponsorship'); ?>
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="animals-pagination">
                    <!-- Pagination will be handled by JavaScript for filtering -->
                </div>
            <?php else: ?>
                <div class="no-animals-message">
                    <p><?php _e('No animals available for sponsorship at the moment.', 'animal-sponsorship'); ?></p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Sponsorship Modal -->
        <div id="sponsorship-modal" class="animal-sponsorship-modal" style="display: none;">
            <div class="modal-content">
                <div class="modal-header">
                    <h2><?php _e('Sponsor an Animal', 'animal-sponsorship'); ?></h2>
                    <button type="button" class="modal-close">&times;</button>
                </div>
                
                <div class="modal-body">
                    <form id="sponsorship-form" method="post">
                        <div class="form-section">
                            <h3><?php _e('Animal Information', 'animal-sponsorship'); ?></h3>
                            <div class="animal-summary">
                                <span class="animal-name-display"></span>
                                <span class="animal-price-display"></span>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3><?php _e('Your Information', 'animal-sponsorship'); ?></h3>
                            
                            <div class="form-row">
                                <label for="sponsor_type"><?php _e('Sponsorship Type', 'animal-sponsorship'); ?> *</label>
                                <select id="sponsor_type" name="sponsor_type" required>
                                    <option value=""><?php _e('Select Type', 'animal-sponsorship'); ?></option>
                                    <option value="individual"><?php _e('Individual', 'animal-sponsorship'); ?></option>
                                    <option value="family"><?php _e('Family', 'animal-sponsorship'); ?></option>
                                    <option value="company"><?php _e('Company', 'animal-sponsorship'); ?></option>
                                </select>
                            </div>
                            
                            <div class="form-row">
                                <label for="sponsor_name"><?php _e('Name', 'animal-sponsorship'); ?> *</label>
                                <input type="text" id="sponsor_name" name="sponsor_name" required />
                            </div>
                            
                            <div class="form-row company-field" style="display: none;">
                                <label for="sponsor_company"><?php _e('Company Name', 'animal-sponsorship'); ?></label>
                                <input type="text" id="sponsor_company" name="sponsor_company" />
                            </div>
                            
                            <div class="form-row">
                                <label for="sponsor_email"><?php _e('Email Address', 'animal-sponsorship'); ?> *</label>
                                <input type="email" id="sponsor_email" name="sponsor_email" required />
                            </div>
                            
                            <div class="form-row">
                                <label for="sponsor_phone"><?php _e('Phone Number', 'animal-sponsorship'); ?></label>
                                <input type="tel" id="sponsor_phone" name="sponsor_phone" />
                            </div>
                            
                            <div class="form-row">
                                <label for="sponsor_message"><?php _e('Message (Optional)', 'animal-sponsorship'); ?></label>
                                <textarea id="sponsor_message" name="sponsor_message" rows="3" 
                                          placeholder="<?php _e('Tell us why you want to sponsor this animal...', 'animal-sponsorship'); ?>"></textarea>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <div class="form-row">
                                <label class="checkbox-label">
                                    <input type="checkbox" id="agree_terms" name="agree_terms" required />
                                    <?php printf(
                                        __('I agree to the %s and understand that payment is required to complete the sponsorship.', 'animal-sponsorship'),
                                        '<a href="#" target="_blank">' . __('terms and conditions', 'animal-sponsorship') . '</a>'
                                    ); ?>
                                </label>
                            </div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="button" class="button button-secondary" onclick="closeModal()">
                                <?php _e('Cancel', 'animal-sponsorship'); ?>
                            </button>
                            <button type="submit" class="button button-primary">
                                <?php _e('Submit Sponsorship Request', 'animal-sponsorship'); ?>
                            </button>
                        </div>
                        
                        <input type="hidden" id="animal_id" name="animal_id" value="" />
                        <?php wp_nonce_field('animal_sponsorship_nonce', 'sponsorship_nonce'); ?>
                    </form>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Handle sponsorship form submission
     */
    public function handle_sponsorship_submission() {
        check_ajax_referer('animal_sponsorship_nonce', 'sponsorship_nonce');

        $sponsorship_manager = new AnimalSponsorship_Sponsorship_Manager();
        
        $data = array(
            'animal_id' => intval($_POST['animal_id']),
            'sponsor_name' => sanitize_text_field($_POST['sponsor_name']),
            'sponsor_email' => sanitize_email($_POST['sponsor_email']),
            'sponsor_type' => sanitize_text_field($_POST['sponsor_type']),
            'sponsor_phone' => sanitize_text_field($_POST['sponsor_phone']),
            'sponsor_company' => sanitize_text_field($_POST['sponsor_company']),
            'sponsor_message' => sanitize_textarea_field($_POST['sponsor_message'])
        );

        $result = $sponsorship_manager->create_sponsorship($data);

        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }

        $success_url = add_query_arg(array(
            'sponsorship_success' => '1',
            'sponsorship_id' => $result
        ), home_url());

        wp_send_json_success(array(
            'message' => __('Sponsorship request submitted successfully!', 'animal-sponsorship'),
            'redirect_url' => $success_url
        ));
    }

    /**
     * Add meta tags for animal pages
     */
    public function add_animal_meta_tags() {
        if (is_singular('animal')) {
            $animal_manager = new AnimalSponsorship_Animal_Manager();
            $animal_data = $animal_manager->get_animal_data(get_the_ID());
            
            if ($animal_data) {
                echo '<meta property="og:type" content="article" />' . "\n";
                echo '<meta property="og:title" content="' . esc_attr($animal_data['title']) . '" />' . "\n";
                
                if ($animal_data['excerpt']) {
                    echo '<meta property="og:description" content="' . esc_attr($animal_data['excerpt']) . '" />' . "\n";
                }
                
                if ($animal_data['featured_image']) {
                    echo '<meta property="og:image" content="' . esc_url($animal_data['featured_image']) . '" />' . "\n";
                }
                
                echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
            }
        }
    }

    /**
     * Get sponsorship form for specific animal
     * 
     * @param array $atts Shortcode attributes
     * @return string HTML output
     */
    public function get_sponsorship_form($atts) {
        $atts = shortcode_atts(array(
            'animal_id' => 0
        ), $atts);

        if (empty($atts['animal_id'])) {
            return '<p>' . __('Animal ID is required.', 'animal-sponsorship') . '</p>';
        }

        $animal_manager = new AnimalSponsorship_Animal_Manager();
        $animal_data = $animal_manager->get_animal_data($atts['animal_id']);

        if (!$animal_data) {
            return '<p>' . __('Animal not found.', 'animal-sponsorship') . '</p>';
        }

        if ($animal_data['is_sponsored']) {
            return '<p>' . __('This animal is already sponsored.', 'animal-sponsorship') . '</p>';
        }

        ob_start();
        ?>
        <div class="animal-sponsorship-form-container">
            <div class="animal-info">
                <h3><?php echo esc_html($animal_data['title']); ?></h3>
                <p class="price"><?php echo number_format($animal_data['price'], 0, ',', ' '); ?> SEK <?php _e('for 2026', 'animal-sponsorship'); ?></p>
            </div>
            
            <!-- Same form structure as in the modal, but embedded in page -->
            <form id="embedded-sponsorship-form" method="post" class="animal-sponsorship-form">
                <!-- Form fields here - same as modal form -->
                <input type="hidden" name="animal_id" value="<?php echo esc_attr($animal_data['id']); ?>" />
                <?php wp_nonce_field('animal_sponsorship_nonce', 'sponsorship_nonce'); ?>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }
}