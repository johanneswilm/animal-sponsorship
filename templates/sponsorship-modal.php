<?php
/**
 * Sponsorship Modal Template
 * 
 * Reusable modal for animal sponsorship requests
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}
?>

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
                                <?php 
                                $current_year = get_option('animal_sponsorship_current_year', date('Y') + 1);
                                printf(
                                    __('I agree to sponsor this animal for %d and understand that payment via SWISH is required to complete the sponsorship. I have read and agree to the %s.', 'animal-sponsorship'),
                                    $current_year,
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

<style>
/* Modal Styles */
.sponsorship-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1rem;
}

.modal-backdrop {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(2px);
}

.modal-content {
    position: relative;
    background: white;
    border-radius: 12px;
    max-width: 600px;
    width: 100%;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    animation: modalSlideIn 0.3s ease-out;
}

@keyframes modalSlideIn {
    from {
        opacity: 0;
        transform: translateY(-50px) scale(0.95);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

.modal-header {
    padding: 2rem 2rem 1rem 2rem;
    border-bottom: 1px solid #e9ecef;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.modal-header h2 {
    color: #2c5530;
    margin: 0;
    font-size: 1.5rem;
}

.modal-close {
    background: none;
    border: none;
    font-size: 1.5rem;
    cursor: pointer;
    color: #999;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
}

.modal-close:hover {
    background: #f8f9fa;
    color: #333;
}

.modal-body {
    padding: 1rem 2rem 2rem 2rem;
}

.animal-summary {
    background: #f8f9fa;
    padding: 1.5rem;
    border-radius: 8px;
    margin-bottom: 2rem;
    text-align: center;
}

.selected-animal-name {
    font-size: 1.3rem;
    font-weight: 700;
    color: #2c5530;
    margin-bottom: 0.5rem;
}

.selected-animal-details {
    display: flex;
    justify-content: center;
    gap: 1rem;
    font-size: 0.9rem;
    color: #666;
}

.selected-animal-price {
    font-weight: 600;
    color: #f39c12;
}

.form-section {
    margin-bottom: 2rem;
}

.form-section h4 {
    color: #2c5530;
    margin-bottom: 1rem;
    font-size: 1.1rem;
    border-bottom: 2px solid #e9ecef;
    padding-bottom: 0.5rem;
}

.sponsor-type-options {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 1rem;
}

.type-option {
    display: flex;
    align-items: flex-start;
    padding: 1rem;
    border: 2px solid #e9ecef;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.2s ease;
}

.type-option:hover {
    border-color: #2c5530;
    background: #f8f9fa;
}

.type-option input[type="radio"] {
    margin-right: 0.75rem;
    margin-top: 2px;
    accent-color: #2c5530;
}

.type-option:has(input:checked) {
    border-color: #2c5530;
    background: rgba(44, 85, 48, 0.05);
}

.option-content {
    display: flex;
    flex-direction: column;
}

.option-title {
    font-weight: 600;
    margin-bottom: 0.25rem;
    color: #2c5530;
}

.option-desc {
    font-size: 0.8rem;
    color: #666;
}

.form-row {
    margin-bottom: 1.5rem;
}

.form-row label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 600;
    color: #333;
}

.form-row input,
.form-row textarea {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid #e9ecef;
    border-radius: 6px;
    font-size: 1rem;
    transition: border-color 0.2s ease;
    font-family: inherit;
}

.form-row input:focus,
.form-row textarea:focus {
    outline: none;
    border-color: #2c5530;
    box-shadow: 0 0 0 3px rgba(44, 85, 48, 0.1);
}

.form-row textarea {
    resize: vertical;
    min-height: 80px;
}

.agreement-section {
    background: #f8f9fa;
    padding: 1.5rem;
    border-radius: 8px;
    border: 1px solid #e9ecef;
}

.checkbox-label {
    display: flex;
    align-items: flex-start;
    cursor: pointer;
    line-height: 1.5;
}

.checkbox-label input[type="checkbox"] {
    width: auto;
    margin-right: 0.75rem;
    margin-top: 2px;
    flex-shrink: 0;
    accent-color: #2c5530;
}

.agreement-text {
    font-size: 0.9rem;
    color: #333;
}

.agreement-text a {
    color: #2c5530;
    text-decoration: underline;
}

.form-actions {
    display: flex;
    gap: 1rem;
    justify-content: flex-end;
    margin-top: 2rem;
    padding-top: 1.5rem;
    border-top: 1px solid #e9ecef;
}

.btn {
    padding: 0.75rem 1.5rem;
    border: none;
    border-radius: 6px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    font-size: 1rem;
}

.btn-primary {
    background: #2c5530;
    color: white;
}

.btn-primary:hover {
    background: #1e3a21;
    transform: translateY(-1px);
}

.btn-secondary {
    background: transparent;
    color: #666;
    border: 1px solid #e9ecef;
}

.btn-secondary:hover {
    background: #f8f9fa;
}

.btn-loading {
    opacity: 0.7;
}

/* Mobile responsive */
@media (max-width: 768px) {
    .modal-content {
        margin: 1rem;
        max-height: 95vh;
    }
    
    .modal-header,
    .modal-body {
        padding: 1.5rem;
    }
    
    .sponsor-type-options {
        grid-template-columns: 1fr;
    }
    
    .form-actions {
        flex-direction: column;
    }
    
    .selected-animal-details {
        flex-direction: column;
        gap: 0.5rem;
    }
}

/* Show/hide company field */
.company-field {
    transition: all 0.3s ease;
}

/* Error states */
.form-row input.error,
.form-row textarea.error {
    border-color: #dc3545;
    box-shadow: 0 0 0 3px rgba(220, 53, 69, 0.1);
}

.field-error {
    color: #dc3545;
    font-size: 0.8rem;
    margin-top: 0.25rem;
    display: block;
}

/* Success states */
.form-row input.success,
.form-row textarea.success {
    border-color: #28a745;
    box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1);
}

/* Loading states */
.btn.loading {
    pointer-events: none;
    opacity: 0.7;
}

.btn.loading .btn-text {
    display: none;
}

.btn.loading .btn-loading {
    display: inline-block !important;
}

/* Accessibility improvements */
.type-option:focus-within {
    outline: 3px solid rgba(44, 85, 48, 0.3);
}

.btn:focus {
    outline: 3px solid rgba(44, 85, 48, 0.3);
    outline-offset: 2px;
}

/* High contrast mode */
@media (prefers-contrast: high) {
    .modal-content {
        border: 2px solid #000;
    }
    
    .type-option {
        border-width: 2px;
    }
    
    .form-row input,
    .form-row textarea {
        border-width: 2px;
    }
}

/* Reduced motion */
@media (prefers-reduced-motion: reduce) {
    .modal-content {
        animation: none;
    }
    
    .btn,
    .type-option,
    .form-row input,
    .form-row textarea {
        transition: none;
    }
}
</style>

<script>
// Modal functionality
window.openModal = function(animalId, animalName, animalPrice, animalSpecies) {
    document.getElementById('animal_id').value = animalId;
    document.querySelector('.selected-animal-name').textContent = animalName;
    document.querySelector('.selected-animal-species').textContent = animalSpecies;
    document.querySelector('.selected-animal-price').textContent = new Intl.NumberFormat('sv-SE').format(animalPrice) + ' SEK';
    
    document.getElementById('sponsorship-modal').style.display = 'block';
    document.body.style.overflow = 'hidden';
    
    // Focus first input
    setTimeout(function() {
        document.getElementById('sponsor_name').focus();
    }, 300);
};

window.closeModal = function() {
    document.getElementById('sponsorship-modal').style.display = 'none';
    document.body.style.overflow = 'auto';
    document.getElementById('sponsorship-form').reset();
    
    // Hide company field
    document.querySelector('.company-field').style.display = 'none';
    document.getElementById('sponsor_company').required = false;
    
    // Clear any validation errors
    document.querySelectorAll('.field-error').forEach(error => error.remove());
    document.querySelectorAll('.error').forEach(field => field.classList.remove('error'));
};

// Show/hide company field based on sponsor type
document.addEventListener('change', function(e) {
    if (e.target.name === 'sponsor_type') {
        const companyField = document.querySelector('.company-field');
        const companyInput = document.getElementById('sponsor_company');
        
        if (e.target.value === 'company') {
            companyField.style.display = 'block';
            companyInput.required = true;
        } else {
            companyField.style.display = 'none';
            companyInput.required = false;
            companyInput.value = '';
        }
    }
});

// Form submission handling
document.addEventListener('submit', function(e) {
    if (e.target.id === 'sponsorship-form') {
        e.preventDefault();
        
        const form = e.target;
        const submitBtn = form.querySelector('button[type="submit"]');
        
        // Show loading state
        submitBtn.classList.add('loading');
        
        // Prepare form data
        const formData = new FormData(form);
        formData.append('action', 'submit_sponsorship');
        
        // Submit via AJAX
        fetch(animalSponsorship.ajax_url, {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.location.href = data.data.redirect_url;
            } else {
                alert(data.data || 'An error occurred. Please try again.');
            }
        })
        .catch(error => {
            alert('An error occurred. Please try again.');
            console.error('Error:', error);
        })
        .finally(() => {
            submitBtn.classList.remove('loading');
        });
    }
});

// Escape key to close modal
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && document.getElementById('sponsorship-modal').style.display === 'block') {
        closeModal();
    }
});

// Prevent modal close when clicking on modal content
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-content') || e.target.closest('.modal-content')) {
        e.stopPropagation();
    }
});
</script>