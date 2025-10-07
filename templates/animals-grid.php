<?php
/**
 * Animals Grid Template
 * 
 * Displays animals in a grid layout with filters and sponsorship options
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

$animal_manager = new AnimalSponsorship_Animal_Manager();

// Get shortcode attributes
$per_page = isset($atts['per_page']) ? intval($atts['per_page']) : 12;
$show_sponsored = isset($atts['show_sponsored']) ? $atts['show_sponsored'] : 'yes';

// Query animals
$args = array(
    'posts_per_page' => $per_page,
    'orderby' => 'title',
    'order' => 'ASC'
);

if ($show_sponsored === 'no') {
    $args['sponsored'] = false;
}

$animals = $animal_manager->get_animals($args);
$species_list = $animal_manager->get_species_list();
?>

<div class="animal-sponsorship-container">
    <div class="animals-header">
        <h2 class="animals-title"><?php _e('Support Our Animals', 'animal-sponsorship'); ?></h2>
        <p class="animals-description">
            <?php _e('Choose an animal to sponsor for 2026. Your contribution helps us provide food, care, and a loving home for these amazing animals at our 4H farm.', 'animal-sponsorship'); ?>
        </p>
    </div>

    <?php if (!empty($animals)): ?>
        <!-- Filters Section -->
        <div class="animals-filters">
            <div class="filters-wrapper">
                <div class="filter-group">
                    <label for="species-filter"><?php _e('Species:', 'animal-sponsorship'); ?></label>
                    <select id="species-filter" class="animal-filter">
                        <option value=""><?php _e('All Species', 'animal-sponsorship'); ?></option>
                        <?php foreach ($species_list as $species): ?>
                            <option value="<?php echo esc_attr(strtolower($species)); ?>">
                                <?php echo esc_html($species); ?>
                            </option>
                        <?php endforeach; ?>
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
                
                <div class="filter-group">
                    <button type="button" class="reset-filters-btn" onclick="resetFilters()">
                        <?php _e('Reset Filters', 'animal-sponsorship'); ?>
                    </button>
                </div>
            </div>
        </div>

        <!-- Animals Grid -->
        <div class="animals-grid" id="animals-grid">
            <?php foreach ($animals as $animal): ?>
                <?php 
                $animal_data = $animal_manager->get_animal_data($animal);
                $is_sponsored = $animal_data['is_sponsored'];
                ?>
                <div class="animal-card <?php echo $is_sponsored ? 'sponsored' : 'available'; ?>" 
                     data-species="<?php echo esc_attr(strtolower($animal_data['species'] ?? '')); ?>"
                     data-price="<?php echo esc_attr($animal_data['price']); ?>"
                     data-status="<?php echo $is_sponsored ? 'sponsored' : 'available'; ?>"
                     data-title="<?php echo esc_attr(strtolower($animal_data['title'])); ?>">
                    
                    <div class="animal-image">
                        <?php if ($animal_data['featured_image']): ?>
                            <img src="<?php echo esc_url($animal_data['featured_image']); ?>" 
                                 alt="<?php echo esc_attr($animal_data['title']); ?>" 
                                 loading="lazy" />
                        <?php else: ?>
                            <div class="placeholder-image">
                                <div class="placeholder-icon">
                                    <svg width="60" height="60" viewBox="0 0 24 24" fill="currentColor">
                                        <path d="M4.5 12.75l6 6 9-13.5" stroke="currentColor" stroke-width="2" fill="none"/>
                                        <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2" fill="none"/>
                                    </svg>
                                </div>
                                <span><?php _e('No Image', 'animal-sponsorship'); ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($is_sponsored): ?>
                            <div class="sponsored-badge">
                                <span><?php _e('Sponsored', 'animal-sponsorship'); ?></span>
                            </div>
                        <?php else: ?>
                            <div class="available-badge">
                                <span><?php _e('Available', 'animal-sponsorship'); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="animal-content">
                        <h3 class="animal-name"><?php echo esc_html($animal_data['title']); ?></h3>
                        
                        <div class="animal-meta">
                            <?php if ($animal_data['species']): ?>
                                <span class="species">
                                    <strong><?php _e('Species:', 'animal-sponsorship'); ?></strong> 
                                    <?php echo esc_html($animal_data['species']); ?>
                                </span>
                            <?php endif; ?>
                            
                            <?php if ($animal_data['age']): ?>
                                <span class="age">
                                    <strong><?php _e('Age:', 'animal-sponsorship'); ?></strong> 
                                    <?php echo esc_html($animal_data['age']); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($animal_data['excerpt']): ?>
                            <p class="animal-excerpt"><?php echo wp_trim_words($animal_data['excerpt'], 15); ?></p>
                        <?php elseif ($animal_data['description']): ?>
                            <p class="animal-excerpt"><?php echo wp_trim_words(strip_tags($animal_data['description']), 15); ?></p>
                        <?php endif; ?>
                        
                        <div class="animal-price">
                            <span class="price-amount"><?php echo number_format($animal_data['price'], 0, ',', ' '); ?> SEK</span>
                            <span class="price-period"><?php _e('for 2026', 'animal-sponsorship'); ?></span>
                        </div>
                        
                        <?php if ($is_sponsored): ?>
                            <div class="sponsor-info">
                                <div class="sponsor-details">
                                    <p class="sponsor-text">
                                        <?php printf(
                                            __('Proudly sponsored by %s', 'animal-sponsorship'),
                                            '<strong>' . esc_html($animal_data['sponsor_name']) . '</strong>'
                                        ); ?>
                                    </p>
                                    
                                    <?php if ($animal_data['sponsor_type']): ?>
                                        <span class="sponsor-type sponsor-type-<?php echo esc_attr($animal_data['sponsor_type']); ?>">
                                            <?php
                                            $sponsor_types = array(
                                                'individual' => __('Individual Sponsor', 'animal-sponsorship'),
                                                'family' => __('Family Sponsor', 'animal-sponsorship'),
                                                'company' => __('Corporate Sponsor', 'animal-sponsorship')
                                            );
                                            echo esc_html($sponsor_types[$animal_data['sponsor_type']] ?? ucfirst($animal_data['sponsor_type']));
                                            ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="sponsored-message">
                                    <p><?php _e('Thank you for your support!', 'animal-sponsorship'); ?></p>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="animal-actions">
                                <button type="button" class="sponsor-btn" 
                                        data-animal-id="<?php echo esc_attr($animal_data['id']); ?>"
                                        data-animal-name="<?php echo esc_attr($animal_data['title']); ?>"
                                        data-animal-price="<?php echo esc_attr($animal_data['price']); ?>"
                                        data-animal-species="<?php echo esc_attr($animal_data['species']); ?>">
                                    <span class="btn-text"><?php _e('Sponsor This Animal', 'animal-sponsorship'); ?></span>
                                    <span class="btn-icon">❤️</span>
                                </button>
                                
                                <a href="<?php echo esc_url($animal_data['permalink']); ?>" class="learn-more-btn">
                                    <?php _e('Learn More', 'animal-sponsorship'); ?>
                                    <span class="btn-arrow">→</span>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Load More Button (if needed) -->
        <?php if (count($animals) >= $per_page): ?>
            <div class="load-more-section">
                <button type="button" class="load-more-btn" data-page="2" data-per-page="<?php echo esc_attr($per_page); ?>">
                    <?php _e('Load More Animals', 'animal-sponsorship'); ?>
                </button>
            </div>
        <?php endif; ?>

        <!-- Statistics Summary -->
        <div class="animals-stats">
            <?php 
            $stats = $animal_manager->get_sponsorship_stats();
            ?>
            <div class="stats-grid">
                <div class="stat-item">
                    <span class="stat-number"><?php echo $stats['total_animals']; ?></span>
                    <span class="stat-label"><?php _e('Total Animals', 'animal-sponsorship'); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo $stats['sponsored_animals']; ?></span>
                    <span class="stat-label"><?php _e('Sponsored', 'animal-sponsorship'); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo $stats['available_animals']; ?></span>
                    <span class="stat-label"><?php _e('Available', 'animal-sponsorship'); ?></span>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?php echo $stats['sponsorship_rate']; ?>%</span>
                    <span class="stat-label"><?php _e('Sponsored', 'animal-sponsorship'); ?></span>
                </div>
            </div>
        </div>

    <?php else: ?>
        <!-- No Animals Message -->
        <div class="no-animals-message">
            <div class="no-animals-content">
                <div class="no-animals-icon">🐾</div>
                <h3><?php _e('No Animals Available', 'animal-sponsorship'); ?></h3>
                <p><?php _e('We don\'t have any animals available for sponsorship at the moment. Please check back soon!', 'animal-sponsorship'); ?></p>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Sponsorship Modal -->
<div id="sponsorship-modal" class="sponsorship-modal" style="display: none;">
    <div class="modal-backdrop" onclick="closeModal()"></div>
    <div class="modal-content">
        <div class="modal-header">
            <h2><?php _e('Sponsor an Animal', 'animal-sponsorship'); ?></h2>
            <button type="button" class="modal-close" onclick="closeModal()">
                <span>&times;</span>
            </button>
        </div>
        
        <div class="modal-body">
            <div class="animal-summary">
                <div class="summary-content">
                    <h3 class="selected-animal-name"></h3>
                    <div class="selected-animal-details">
                        <span class="selected-animal-species"></span>
                        <span class="selected-animal-price"></span>
                    </div>
                </div>
            </div>
            
            <form id="sponsorship-form" method="post">
                <div class="form-section">
                    <h4><?php _e('Sponsorship Type', 'animal-sponsorship'); ?></h4>
                    <div class="sponsor-type-options">
                        <label class="type-option">
                            <input type="radio" name="sponsor_type" value="individual" required>
                            <div class="option-content">
                                <span class="option-title"><?php _e('Individual', 'animal-sponsorship'); ?></span>
                                <span class="option-desc"><?php _e('Personal sponsorship', 'animal-sponsorship'); ?></span>
                            </div>
                        </label>
                        
                        <label class="type-option">
                            <input type="radio" name="sponsor_type" value="family" required>
                            <div class="option-content">
                                <span class="option-title"><?php _e('Family', 'animal-sponsorship'); ?></span>
                                <span class="option-desc"><?php _e('Family sponsorship', 'animal-sponsorship'); ?></span>
                            </div>
                        </label>
                        
                        <label class="type-option">
                            <input type="radio" name="sponsor_type" value="company" required>
                            <div class="option-content">
                                <span class="option-title"><?php _e('Company', 'animal-sponsorship'); ?></span>
                                <span class="option-desc"><?php _e('Corporate sponsorship', 'animal-sponsorship'); ?></span>
                            </div>
                        </label>
                    </div>
                </div>
                
                <div class="form-section">
                    <h4><?php _e('Contact Information', 'animal-sponsorship'); ?></h4>
                    
                    <div class="form-row">
                        <label for="sponsor_name"><?php _e('Full Name', 'animal-sponsorship'); ?> *</label>
                        <input type="text" id="sponsor_name" name="sponsor_name" required 
                               placeholder="<?php _e('Enter your full name', 'animal-sponsorship'); ?>" />
                    </div>
                    
                    <div class="form-row company-field" style="display: none;">
                        <label for="sponsor_company"><?php _e('Company Name', 'animal-sponsorship'); ?></label>
                        <input type="text" id="sponsor_company" name="sponsor_company" 
                               placeholder="<?php _e('Enter company name', 'animal-sponsorship'); ?>" />
                    </div>
                    
                    <div class="form-row">
                        <label for="sponsor_email"><?php _e('Email Address', 'animal-sponsorship'); ?> *</label>
                        <input type="email" id="sponsor_email" name="sponsor_email" required 
                               placeholder="<?php _e('your@email.com', 'animal-sponsorship'); ?>" />
                    </div>
                    
                    <div class="form-row">
                        <label for="sponsor_phone"><?php _e('Phone Number', 'animal-sponsorship'); ?></label>
                        <input type="tel" id="sponsor_phone" name="sponsor_phone" 
                               placeholder="<?php _e('070-123 45 67', 'animal-sponsorship'); ?>" />
                    </div>
                </div>
                
                <div class="form-section">
                    <h4><?php _e('Message (Optional)', 'animal-sponsorship'); ?></h4>
                    <div class="form-row">
                        <label for="sponsor_message"><?php _e('Why do you want to sponsor this animal?', 'animal-sponsorship'); ?></label>
                        <textarea id="sponsor_message" name="sponsor_message" rows="3" 
                                  placeholder="<?php _e('Tell us about your motivation for sponsoring...', 'animal-sponsorship'); ?>"></textarea>
                    </div>
                </div>
                
                <div class="form-section">
                    <div class="agreement-section">
                        <label class="checkbox-label">
                            <input type="checkbox" id="agree_terms" name="agree_terms" required />
                            <span class="checkmark"></span>
                            <span class="agreement-text">
                                <?php printf(
                                    __('I agree to sponsor this animal for 2026 and understand that payment via SWISH is required to complete the sponsorship. I have read and agree to the %s.', 'animal-sponsorship'),
                                    '<a href="#" target="_blank">' . __('terms and conditions', 'animal-sponsorship') . '</a>'
                                ); ?>
                            </span>
                        </label>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">
                        <?php _e('Cancel', 'animal-sponsorship'); ?>
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <span class="btn-text"><?php _e('Submit Sponsorship Request', 'animal-sponsorship'); ?></span>
                        <span class="btn-loading" style="display: none;"><?php _e('Submitting...', 'animal-sponsorship'); ?></span>
                    </button>
                </div>
                
                <input type="hidden" id="animal_id" name="animal_id" value="" />
                <?php wp_nonce_field('animal_sponsorship_nonce', 'sponsorship_nonce'); ?>
            </form>
        </div>
    </div>
</div>

<script>
// JavaScript for modal and filtering functionality
document.addEventListener('DOMContentLoaded', function() {
    // Modal functionality
    window.openModal = function(animalId, animalName, animalPrice, animalSpecies) {
        document.getElementById('animal_id').value = animalId;
        document.querySelector('.selected-animal-name').textContent = animalName;
        document.querySelector('.selected-animal-species').textContent = animalSpecies;
        document.querySelector('.selected-animal-price').textContent = animalPrice + ' SEK';
        document.getElementById('sponsorship-modal').style.display = 'block';
        document.body.style.overflow = 'hidden';
    };
    
    window.closeModal = function() {
        document.getElementById('sponsorship-modal').style.display = 'none';
        document.body.style.overflow = 'auto';
        document.getElementById('sponsorship-form').reset();
    };
    
    // Sponsor button clicks
    document.querySelectorAll('.sponsor-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const animalId = this.dataset.animalId;
            const animalName = this.dataset.animalName;
            const animalPrice = this.dataset.animalPrice;
            const animalSpecies = this.dataset.animalSpecies;
            openModal(animalId, animalName, animalPrice, animalSpecies);
        });
    });
    
    // Show/hide company field based on sponsor type
    document.querySelectorAll('input[name="sponsor_type"]').forEach(function(radio) {
        radio.addEventListener('change', function() {
            const companyField = document.querySelector('.company-field');
            if (this.value === 'company') {
                companyField.style.display = 'block';
                document.getElementById('sponsor_company').required = true;
            } else {
                companyField.style.display = 'none';
                document.getElementById('sponsor_company').required = false;
            }
        });
    });
    
    // Filtering functionality
    const filters = document.querySelectorAll('.animal-filter');
    const cards = document.querySelectorAll('.animal-card');
    
    filters.forEach(function(filter) {
        filter.addEventListener('change', function() {
            filterAnimals();
        });
    });
    
    window.resetFilters = function() {
        filters.forEach(function(filter) {
            filter.value = '';
        });
        filterAnimals();
    };
    
    function filterAnimals() {
        const speciesFilter = document.getElementById('species-filter').value;
        const statusFilter = document.getElementById('status-filter').value;
        const sortFilter = document.getElementById('sort-filter').value;
        
        let visibleCards = Array.from(cards).filter(function(card) {
            const species = card.dataset.species;
            const status = card.dataset.status;
            
            const speciesMatch = !speciesFilter || species === speciesFilter;
            const statusMatch = !statusFilter || status === statusFilter;
            
            return speciesMatch && statusMatch;
        });
        
        // Sort cards
        if (sortFilter) {
            const [sortBy, sortOrder] = sortFilter.split('-');
            visibleCards.sort(function(a, b) {
                let aValue, bValue;
                
                if (sortBy === 'title') {
                    aValue = a.dataset.title;
                    bValue = b.dataset.title;
                } else if (sortBy === 'price') {
                    aValue = parseFloat(a.dataset.price);
                    bValue = parseFloat(b.dataset.price);
                }
                
                if (sortOrder === 'asc') {
                    return aValue < bValue ? -1 : aValue > bValue ? 1 : 0;
                } else {
                    return aValue > bValue ? -1 : aValue < bValue ? 1 : 0;
                }
            });
        }
        
        // Hide all cards first
        cards.forEach(function(card) {
            card.style.display = 'none';
        });
        
        // Show filtered and sorted cards
        visibleCards.forEach(function(card) {
            card.style.display = 'block';
        });
    }
});
</script>