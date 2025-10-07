<?php
/**
 * Animals Overview Page Template
 * 
 * Displays all animals with sponsorship status for the frontend
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get current sponsorship year
$current_year = get_option('animal_sponsorship_current_year', date('Y') + 1);
$requested_year = isset($_GET['year']) ? intval($_GET['year']) : $current_year;

// Initialize managers
$animal_manager = new AnimalSponsorship_Animal_Manager();
$sponsorship_manager = new AnimalSponsorship_Sponsorship_Manager();

// Get animals for the requested year
$animals = $animal_manager->get_animals(array(
    'posts_per_page' => -1,
    'year' => $requested_year,
    'orderby' => 'title',
    'order' => 'ASC'
));

// Get statistics
$stats = $animal_manager->get_sponsorship_stats($requested_year);

// Available years for dropdown
$available_years = array();
for ($year = date('Y'); $year <= date('Y') + 5; $year++) {
    $year_count = count($animal_manager->get_animals(array('year' => $year, 'posts_per_page' => -1)));
    if ($year_count > 0 || $year == $current_year) {
        $available_years[$year] = $year;
    }
}

get_header();
?>

<div class="animal-sponsorship-overview">
    <div class="container">
        <!-- Page Header -->
        <div class="overview-header">
            <h1 class="overview-title"><?php printf(__('Animal Sponsorship Overview - %d', 'animal-sponsorship'), $requested_year); ?></h1>
            <p class="overview-description">
                <?php printf(
                    __('Support our 4H farm by sponsoring an animal for %d. Each sponsorship helps provide food, care, and a loving home for our animals throughout the year.', 'animal-sponsorship'),
                    $requested_year
                ); ?>
            </p>
        </div>

        <!-- Year Selector -->
        <div class="year-selector">
            <div class="year-selector-wrapper">
                <label for="sponsorship-year-select"><?php _e('Select Year:', 'animal-sponsorship'); ?></label>
                <select id="sponsorship-year-select" onchange="changeYear(this.value)">
                    <?php foreach ($available_years as $year): ?>
                        <option value="<?php echo $year; ?>" <?php selected($requested_year, $year); ?>>
                            <?php echo $year; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <!-- Statistics Summary -->
        <div class="overview-stats">
            <div class="stats-grid">
                <div class="stat-card total">
                    <div class="stat-icon">🐾</div>
                    <div class="stat-content">
                        <span class="stat-number"><?php echo $stats['total_animals']; ?></span>
                        <span class="stat-label"><?php _e('Total Animals', 'animal-sponsorship'); ?></span>
                    </div>
                </div>
                
                <div class="stat-card sponsored">
                    <div class="stat-icon">❤️</div>
                    <div class="stat-content">
                        <span class="stat-number"><?php echo $stats['sponsored_animals']; ?></span>
                        <span class="stat-label"><?php _e('Sponsored', 'animal-sponsorship'); ?></span>
                    </div>
                </div>
                
                <div class="stat-card available">
                    <div class="stat-icon">🏠</div>
                    <div class="stat-content">
                        <span class="stat-number"><?php echo $stats['available_animals']; ?></span>
                        <span class="stat-label"><?php _e('Available', 'animal-sponsorship'); ?></span>
                    </div>
                </div>
                
                <div class="stat-card progress">
                    <div class="stat-icon">📊</div>
                    <div class="stat-content">
                        <span class="stat-number"><?php echo $stats['sponsorship_rate']; ?>%</span>
                        <span class="stat-label"><?php _e('Progress', 'animal-sponsorship'); ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Progress Bar -->
            <div class="progress-bar-container">
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?php echo $stats['sponsorship_rate']; ?>%"></div>
                </div>
                <p class="progress-text">
                    <?php printf(
                        __('%d of %d animals sponsored for %d', 'animal-sponsorship'),
                        $stats['sponsored_animals'],
                        $stats['total_animals'],
                        $requested_year
                    ); ?>
                </p>
            </div>
        </div>

        <?php if (!empty($animals)): ?>
            <!-- Filter and Sort Options -->
            <div class="overview-controls">
                <div class="controls-wrapper">
                    <div class="filter-group">
                        <label for="status-filter"><?php _e('Status:', 'animal-sponsorship'); ?></label>
                        <select id="status-filter" class="overview-filter">
                            <option value=""><?php _e('All Animals', 'animal-sponsorship'); ?></option>
                            <option value="available"><?php _e('Available for Sponsorship', 'animal-sponsorship'); ?></option>
                            <option value="sponsored"><?php _e('Already Sponsored', 'animal-sponsorship'); ?></option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="species-filter"><?php _e('Species:', 'animal-sponsorship'); ?></label>
                        <select id="species-filter" class="overview-filter">
                            <option value=""><?php _e('All Species', 'animal-sponsorship'); ?></option>
                            <?php
                            $species_list = $animal_manager->get_species_list();
                            foreach ($species_list as $species): ?>
                                <option value="<?php echo esc_attr(strtolower($species)); ?>">
                                    <?php echo esc_html($species); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="sort-filter"><?php _e('Sort by:', 'animal-sponsorship'); ?></label>
                        <select id="sort-filter" class="overview-filter">
                            <option value="name-asc"><?php _e('Name (A-Z)', 'animal-sponsorship'); ?></option>
                            <option value="name-desc"><?php _e('Name (Z-A)', 'animal-sponsorship'); ?></option>
                            <option value="price-asc"><?php _e('Price (Low to High)', 'animal-sponsorship'); ?></option>
                            <option value="price-desc"><?php _e('Price (High to Low)', 'animal-sponsorship'); ?></option>
                            <option value="age-asc"><?php _e('Age (Young to Old)', 'animal-sponsorship'); ?></option>
                            <option value="age-desc"><?php _e('Age (Old to Young)', 'animal-sponsorship'); ?></option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <button type="button" class="reset-filters-btn" onclick="resetOverviewFilters()">
                            <?php _e('Reset', 'animal-sponsorship'); ?>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Animals Grid -->
            <div class="overview-animals-grid" id="overview-animals-grid">
                <?php foreach ($animals as $animal): ?>
                    <?php 
                    $animal_data = $animal_manager->get_animal_data($animal);
                    $is_sponsored = $animal_data['is_sponsored'];
                    ?>
                    <div class="overview-animal-card <?php echo $is_sponsored ? 'sponsored' : 'available'; ?>" 
                         data-species="<?php echo esc_attr(strtolower($animal_data['species'] ?? '')); ?>"
                         data-price="<?php echo esc_attr($animal_data['price']); ?>"
                         data-status="<?php echo $is_sponsored ? 'sponsored' : 'available'; ?>"
                         data-name="<?php echo esc_attr(strtolower($animal_data['title'])); ?>"
                         data-birth-date="<?php echo esc_attr($animal_data['birth_date']); ?>">
                        
                        <div class="card-header">
                            <div class="animal-image">
                                <?php if ($animal_data['featured_image']): ?>
                                    <img src="<?php echo esc_url($animal_data['featured_image']); ?>" 
                                         alt="<?php echo esc_attr($animal_data['title']); ?>" 
                                         loading="lazy" />
                                <?php else: ?>
                                    <div class="placeholder-image">
                                        <div class="placeholder-icon">🐾</div>
                                        <span><?php _e('No Image', 'animal-sponsorship'); ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="status-badge <?php echo $is_sponsored ? 'sponsored' : 'available'; ?>">
                                    <?php echo $is_sponsored ? __('Sponsored', 'animal-sponsorship') : __('Available', 'animal-sponsorship'); ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="card-content">
                            <h3 class="animal-name">
                                <a href="<?php echo esc_url($animal_data['permalink']); ?>">
                                    <?php echo esc_html($animal_data['title']); ?>
                                </a>
                            </h3>
                            
                            <div class="animal-details">
                                <div class="detail-row">
                                    <span class="detail-label"><?php _e('Species:', 'animal-sponsorship'); ?></span>
                                    <span class="detail-value"><?php echo esc_html($animal_data['species']); ?></span>
                                </div>
                                
                                <?php if ($animal_data['age']): ?>
                                    <div class="detail-row">
                                        <span class="detail-label"><?php _e('Age:', 'animal-sponsorship'); ?></span>
                                        <span class="detail-value"><?php echo esc_html($animal_data['age']); ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="detail-row price-row">
                                    <span class="detail-label"><?php _e('Sponsorship:', 'animal-sponsorship'); ?></span>
                                    <span class="detail-value price">
                                        <?php echo number_format($animal_data['price'], 0, ',', ' '); ?> SEK
                                    </span>
                                </div>
                            </div>
                            
                            <?php if ($animal_data['excerpt']): ?>
                                <p class="animal-excerpt"><?php echo esc_html(wp_trim_words($animal_data['excerpt'], 20)); ?></p>
                            <?php endif; ?>
                            
                            <?php if ($is_sponsored): ?>
                                <div class="sponsor-info">
                                    <div class="sponsor-badge">
                                        <span class="sponsor-icon">❤️</span>
                                        <div class="sponsor-details">
                                            <p class="sponsor-name"><?php echo esc_html($animal_data['sponsor_name']); ?></p>
                                            <p class="sponsor-type">
                                                <?php
                                                $sponsor_types = array(
                                                    'individual' => __('Individual Sponsor', 'animal-sponsorship'),
                                                    'family' => __('Family Sponsor', 'animal-sponsorship'),
                                                    'company' => __('Corporate Sponsor', 'animal-sponsorship')
                                                );
                                                echo esc_html($sponsor_types[$animal_data['sponsor_type']] ?? ucfirst($animal_data['sponsor_type']));
                                                ?>
                                            </p>
                                        </div>
                                    </div>
                                    <p class="thank-you"><?php _e('Thank you for your support!', 'animal-sponsorship'); ?></p>
                                </div>
                            <?php else: ?>
                                <div class="card-actions">
                                    <button type="button" class="sponsor-btn primary" 
                                            data-animal-id="<?php echo esc_attr($animal_data['id']); ?>"
                                            data-animal-name="<?php echo esc_attr($animal_data['title']); ?>"
                                            data-animal-price="<?php echo esc_attr($animal_data['price']); ?>"
                                            data-animal-species="<?php echo esc_attr($animal_data['species']); ?>">
                                        <span class="btn-icon">❤️</span>
                                        <span class="btn-text"><?php _e('Sponsor Now', 'animal-sponsorship'); ?></span>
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

            <!-- No results message (hidden by default) -->
            <div id="no-results-message" class="no-results" style="display: none;">
                <div class="no-results-content">
                    <div class="no-results-icon">🔍</div>
                    <h3><?php _e('No animals found', 'animal-sponsorship'); ?></h3>
                    <p><?php _e('Try adjusting your filters to see more animals.', 'animal-sponsorship'); ?></p>
                </div>
            </div>

        <?php else: ?>
            <!-- No animals for this year -->
            <div class="no-animals-year">
                <div class="no-animals-content">
                    <div class="no-animals-icon">🐾</div>
                    <h3><?php printf(__('No animals available for %d', 'animal-sponsorship'), $requested_year); ?></h3>
                    <p><?php _e('Animals for this year have not been added yet. Please check back later or select a different year.', 'animal-sponsorship'); ?></p>
                    <?php if ($requested_year !== $current_year): ?>
                        <a href="?year=<?php echo $current_year; ?>" class="btn btn-primary">
                            <?php printf(__('View %d Animals', 'animal-sponsorship'), $current_year); ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Call to Action -->
        <div class="overview-cta">
            <div class="cta-content">
                <h2><?php _e('Help Us Care for Our Animals', 'animal-sponsorship'); ?></h2>
                <p><?php printf(
                    __('Your sponsorship makes a real difference in the lives of our animals. For just the cost of their yearly care, you can ensure an animal has food, shelter, and love throughout %d.', 'animal-sponsorship'),
                    $requested_year
                ); ?></p>
                
                <?php if ($stats['available_animals'] > 0): ?>
                    <div class="cta-stats">
                        <p class="cta-highlight">
                            <?php printf(
                                _n('%d animal still needs a sponsor!', '%d animals still need sponsors!', $stats['available_animals'], 'animal-sponsorship'),
                                $stats['available_animals']
                            ); ?>
                        </p>
                    </div>
                <?php else: ?>
                    <div class="cta-stats">
                        <p class="cta-success">
                            <?php _e('🎉 All animals are sponsored! Thank you for your amazing support!', 'animal-sponsorship'); ?>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Include sponsorship modal from the main template -->
<?php include ANIMAL_SPONSORSHIP_PLUGIN_DIR . 'templates/sponsorship-modal.php'; ?>

<style>
/* Overview Page Specific Styles */
.animal-sponsorship-overview {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
    line-height: 1.6;
    color: #333;
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 2rem 1rem;
}

.overview-header {
    text-align: center;
    margin-bottom: 3rem;
}

.overview-title {
    font-size: 2.5rem;
    color: #2c5530;
    margin-bottom: 1rem;
    font-weight: 700;
}

.overview-description {
    font-size: 1.1rem;
    color: #666;
    max-width: 600px;
    margin: 0 auto;
}

.year-selector {
    text-align: center;
    margin-bottom: 2rem;
}

.year-selector-wrapper {
    display: inline-flex;
    align-items: center;
    gap: 1rem;
    background: white;
    padding: 1rem 1.5rem;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.year-selector label {
    font-weight: 600;
    color: #2c5530;
}

.year-selector select {
    padding: 0.5rem 1rem;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 1rem;
}

.overview-stats {
    background: white;
    border-radius: 12px;
    padding: 2rem;
    margin-bottom: 3rem;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.stat-card {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1.5rem;
    background: #f8f9fa;
    border-radius: 8px;
    border-left: 4px solid;
}

.stat-card.total { border-left-color: #6c757d; }
.stat-card.sponsored { border-left-color: #28a745; }
.stat-card.available { border-left-color: #ffc107; }
.stat-card.progress { border-left-color: #007bff; }

.stat-icon {
    font-size: 2rem;
}

.stat-number {
    display: block;
    font-size: 2rem;
    font-weight: bold;
    color: #2c5530;
}

.stat-label {
    font-size: 0.9rem;
    color: #666;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.progress-bar-container {
    text-align: center;
}

.progress-bar {
    width: 100%;
    height: 12px;
    background: #e9ecef;
    border-radius: 6px;
    overflow: hidden;
    margin-bottom: 1rem;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, #28a745, #20c997);
    transition: width 0.5s ease;
}

.overview-controls {
    background: white;
    border-radius: 8px;
    padding: 1.5rem;
    margin-bottom: 2rem;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.controls-wrapper {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 1rem;
    align-items: end;
}

.filter-group label {
    display: block;
    font-weight: 600;
    color: #2c5530;
    margin-bottom: 0.5rem;
}

.overview-filter, .reset-filters-btn {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 1rem;
}

.reset-filters-btn {
    background: #6c757d;
    color: white;
    border-color: #6c757d;
    cursor: pointer;
    font-weight: 600;
}

.reset-filters-btn:hover {
    background: #5a6268;
}

.overview-animals-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 2rem;
    margin-bottom: 3rem;
}

.overview-animal-card {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border: 1px solid #e9ecef;
}

.overview-animal-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.animal-image {
    position: relative;
    height: 200px;
    overflow: hidden;
}

.animal-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.placeholder-image {
    width: 100%;
    height: 100%;
    background: #f8f9fa;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: #6c757d;
}

.placeholder-icon {
    font-size: 3rem;
    margin-bottom: 0.5rem;
}

.status-badge {
    position: absolute;
    top: 1rem;
    right: 1rem;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
}

.status-badge.sponsored {
    background: #28a745;
    color: white;
}

.status-badge.available {
    background: #ffc107;
    color: #212529;
}

.card-content {
    padding: 1.5rem;
}

.animal-name a {
    color: #2c5530;
    text-decoration: none;
    font-size: 1.3rem;
    font-weight: 700;
    margin-bottom: 1rem;
    display: block;
}

.animal-name a:hover {
    color: #1e3a21;
}

.animal-details {
    margin-bottom: 1rem;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 0.5rem;
}

.detail-label {
    font-weight: 600;
    color: #6c757d;
}

.detail-value {
    color: #2c5530;
}

.detail-value.price {
    font-weight: 700;
    font-size: 1.1rem;
}

.animal-excerpt {
    color: #666;
    margin-bottom: 1.5rem;
    line-height: 1.5;
}

.sponsor-info {
    background: linear-gradient(135deg, #28a745, #20c997);
    color: white;
    padding: 1rem;
    border-radius: 8px;
    text-align: center;
}

.sponsor-badge {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    margin-bottom: 0.5rem;
}

.sponsor-name {
    font-weight: 700;
    margin-bottom: 0.25rem;
}

.sponsor-type {
    font-size: 0.8rem;
    opacity: 0.9;
}

.thank-you {
    font-style: italic;
    opacity: 0.9;
}

.card-actions {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.sponsor-btn.primary {
    background: linear-gradient(135deg, #f39c12, #e67e22);
    color: white;
    border: none;
    padding: 1rem;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    transition: transform 0.2s ease;
}

.sponsor-btn.primary:hover {
    transform: translateY(-2px);
}

.learn-more-btn {
    color: #2c5530;
    text-decoration: none;
    padding: 0.75rem;
    border: 2px solid #2c5530;
    border-radius: 8px;
    text-align: center;
    font-weight: 600;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}

.learn-more-btn:hover {
    background: #2c5530;
    color: white;
}

.no-results, .no-animals-year {
    text-align: center;
    padding: 4rem 2rem;
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.no-results-icon, .no-animals-icon {
    font-size: 4rem;
    margin-bottom: 1rem;
}

.overview-cta {
    background: linear-gradient(135deg, #2c5530, #4a8b3b);
    color: white;
    padding: 3rem 2rem;
    border-radius: 12px;
    text-align: center;
}

.cta-content h2 {
    font-size: 2rem;
    margin-bottom: 1rem;
}

.cta-highlight {
    font-size: 1.2rem;
    font-weight: 700;
    background: rgba(255,255,255,0.1);
    padding: 1rem;
    border-radius: 8px;
    margin-top: 1rem;
}

.cta-success {
    font-size: 1.2rem;
    font-weight: 700;
    background: rgba(255,255,255,0.1);
    padding: 1rem;
    border-radius: 8px;
    margin-top: 1rem;
}

/* Mobile responsiveness */
@media (max-width: 768px) {
    .container {
        padding: 1rem;
    }
    
    .overview-title {
        font-size: 2rem;
    }
    
    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .controls-wrapper {
        grid-template-columns: 1fr;
    }
    
    .overview-animals-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .year-selector-wrapper {
        flex-direction: column;
        gap: 0.5rem;
    }
}

@media (max-width: 480px) {
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .stat-card {
        flex-direction: column;
        text-align: center;
    }
}
</style>

<script>
function changeYear(year) {
    window.location.href = window.location.pathname + '?year=' + year;
}

function resetOverviewFilters() {
    document.getElementById('status-filter').value = '';
    document.getElementById('species-filter').value = '';
    document.getElementById('sort-filter').value = 'name-asc';
    filterOverviewAnimals();
}

function filterOverviewAnimals() {
    const statusFilter = document.getElementById('status-filter').value;
    const speciesFilter = document.getElementById('species-filter').value;
    const sortFilter = document.getElementById('sort-filter').value;
    
    const cards = document.querySelectorAll('.overview-animal-card');
    let visibleCards = [];
    
    // Filter cards
    cards.forEach(card => {
        const cardStatus = card.dataset.status;
        const cardSpecies = card.dataset.species;
        
        const statusMatch = !statusFilter || cardStatus === statusFilter;
        const speciesMatch = !speciesFilter || cardSpecies === speciesFilter;
        
        if (statusMatch && speciesMatch) {
            card.style.display = 'block';
            visibleCards.push(card);
        } else {
            card.style.display = 'none';
        }
    });
    
    // Sort visible cards
    if (sortFilter) {
        const [sortBy, sortOrder] = sortFilter.split('-');
        visibleCards.sort((a, b) => {
            let aValue, bValue;
            
            if (sortBy === 'name') {
                aValue = a.dataset.name;
                bValue = b.dataset.name;
            } else if (sortBy === 'price') {
                aValue = parseFloat(a.dataset.price);
                bValue = parseFloat(b.dataset.price);
            } else if (sortBy === 'age') {
                aValue = new Date(a.dataset.birthDate);
                bValue = new Date(b.dataset.birthDate);
            }
            
            if (sortOrder === 'asc') {
                return aValue < bValue ? -1 : aValue > bValue ? 1 : 0;
            } else {
                return aValue > bValue ? -1 : aValue < bValue ? 1 : 0;
            }
        });
        
        // Reorder DOM elements
        const grid = document.getElementById('overview-animals-grid');
        visibleCards.forEach(card => {
            grid.appendChild(card);
        });
    }
    
    // Show/hide no results message
    const noResults = document.getElementById('no-results-message');
    if (visibleCards.length === 0) {
        noResults.style.display = 'block';
    } else {
        noResults.style.display = 'none';
    }
}

// Add event listeners when page loads
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('status-filter').addEventListener('change', filterOverviewAnimals);
    document.getElementById('species-filter').addEventListener('change', filterOverviewAnimals);
    document.getElementById('sort-filter').addEventListener('change', filterOverviewAnimals);
    
    // Add sponsor button functionality
    document.querySelectorAll('.sponsor-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const animalId = this.dataset.animalId;
            const animalName = this.dataset.animalName;
            const animalPrice = this.dataset.animalPrice;
            const animalSpecies = this.dataset.animalSpecies;
            
            // This function should be defined in the main sponsorship JavaScript
            if (typeof openModal === 'function') {
                openModal(animalId, animalName, animalPrice, animalSpecies);
            }
        });
    });
});
</script>

<?php get_footer(); ?>