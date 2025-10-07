/*
 * Animal Sponsorship Plugin - Public JavaScript
 * Handles frontend interactions, form submissions, and AJAX requests
 */

(function($) {
    'use strict';

    // Plugin object
    var AnimalSponsorship = {
        init: function() {
            this.bindEvents();
            this.initFilters();
            this.initModal();
            this.initFormValidation();
        },

        bindEvents: function() {
            // Sponsor button clicks
            $(document).on('click', '.sponsor-btn', this.openSponsorshipModal);
            
            // Modal close events
            $(document).on('click', '.modal-close, .modal-backdrop', this.closeModal);
            
            // Form submission
            $(document).on('submit', '#sponsorship-form', this.handleFormSubmission);
            
            // Sponsor type change
            $(document).on('change', 'input[name="sponsor_type"]', this.toggleCompanyField);
            
            // Filter changes
            $(document).on('change', '.animal-filter', this.applyFilters);
            
            // Load more button
            $(document).on('click', '.load-more-btn', this.loadMoreAnimals);
            
            // Escape key to close modal
            $(document).on('keydown', this.handleKeydown);
            
            // SWISH deep link handling for mobile
            this.handleMobilePayment();
        },

        initFilters: function() {
            this.filterState = {
                species: '',
                status: '',
                sort: 'title-asc',
                currentPage: 1
            };
        },

        initModal: function() {
            // Prevent modal content clicks from closing modal
            $(document).on('click', '.modal-content', function(e) {
                e.stopPropagation();
            });
        },

        initFormValidation: function() {
            // Real-time validation
            $(document).on('blur', '#sponsor_email', this.validateEmail);
            $(document).on('blur', '#sponsor_phone', this.validatePhone);
            $(document).on('change', '#agree_terms', this.validateAgreement);
        },

        openSponsorshipModal: function(e) {
            e.preventDefault();
            
            var $btn = $(this);
            var animalId = $btn.data('animal-id');
            var animalName = $btn.data('animal-name');
            var animalPrice = $btn.data('animal-price');
            var animalSpecies = $btn.data('animal-species');
            
            // Populate modal with animal data
            $('#animal_id').val(animalId);
            $('.selected-animal-name').text(animalName);
            $('.selected-animal-species').text(animalSpecies);
            $('.selected-animal-price').text(AnimalSponsorship.formatPrice(animalPrice) + ' SEK');
            
            // Show modal
            $('#sponsorship-modal').fadeIn(300);
            $('body').addClass('modal-open').css('overflow', 'hidden');
            
            // Focus first input
            setTimeout(function() {
                $('#sponsor_name').focus();
            }, 300);
            
            // Track event
            AnimalSponsorship.trackEvent('modal_opened', {
                animal_id: animalId,
                animal_name: animalName
            });
        },

        closeModal: function(e) {
            if (e.target === this || $(e.target).hasClass('modal-close') || $(e.target).hasClass('modal-backdrop')) {
                $('#sponsorship-modal').fadeOut(300);
                $('body').removeClass('modal-open').css('overflow', 'auto');
                
                // Reset form
                $('#sponsorship-form')[0].reset();
                $('.company-field').hide();
                AnimalSponsorship.clearValidationErrors();
            }
        },

        handleKeydown: function(e) {
            if (e.keyCode === 27 && $('#sponsorship-modal').is(':visible')) { // Escape key
                AnimalSponsorship.closeModal.call($('.modal-backdrop')[0], e);
            }
        },

        handleFormSubmission: function(e) {
            e.preventDefault();
            
            var $form = $(this);
            var $submitBtn = $form.find('button[type="submit"]');
            
            // Validate form
            if (!AnimalSponsorship.validateForm($form)) {
                return false;
            }
            
            // Show loading state
            $submitBtn.prop('disabled', true);
            $submitBtn.find('.btn-text').hide();
            $submitBtn.find('.btn-loading').show();
            
            // Prepare form data
            var formData = {
                action: 'submit_sponsorship',
                animal_id: $('#animal_id').val(),
                sponsor_name: $('#sponsor_name').val(),
                sponsor_email: $('#sponsor_email').val(),
                sponsor_type: $('input[name="sponsor_type"]:checked').val(),
                sponsor_phone: $('#sponsor_phone').val(),
                sponsor_company: $('#sponsor_company').val(),
                sponsor_message: $('#sponsor_message').val(),
                sponsorship_nonce: $('#sponsorship_nonce').val()
            };
            
            // Submit via AJAX
            $.ajax({
                url: animalSponsorship.ajax_url,
                type: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        // Track successful submission
                        AnimalSponsorship.trackEvent('sponsorship_submitted', {
                            animal_id: formData.animal_id,
                            sponsor_type: formData.sponsor_type
                        });
                        
                        // Redirect to success page
                        window.location.href = response.data.redirect_url;
                    } else {
                        AnimalSponsorship.showError(response.data);
                    }
                },
                error: function() {
                    AnimalSponsorship.showError(animalSponsorship.strings.error);
                },
                complete: function() {
                    // Reset button state
                    $submitBtn.prop('disabled', false);
                    $submitBtn.find('.btn-text').show();
                    $submitBtn.find('.btn-loading').hide();
                }
            });
        },

        toggleCompanyField: function() {
            var sponsorType = $('input[name="sponsor_type"]:checked').val();
            var $companyField = $('.company-field');
            var $companyInput = $('#sponsor_company');
            
            if (sponsorType === 'company') {
                $companyField.slideDown(200);
                $companyInput.prop('required', true);
            } else {
                $companyField.slideUp(200);
                $companyInput.prop('required', false).val('');
            }
        },

        applyFilters: function() {
            var species = $('#species-filter').val();
            var status = $('#status-filter').val();
            var sort = $('#sort-filter').val();
            
            AnimalSponsorship.filterState.species = species;
            AnimalSponsorship.filterState.status = status;
            AnimalSponsorship.filterState.sort = sort;
            
            AnimalSponsorship.filterAnimals();
        },

        filterAnimals: function() {
            var $cards = $('.animal-card');
            var visibleCards = [];
            
            // Filter cards
            $cards.each(function() {
                var $card = $(this);
                var cardSpecies = $card.data('species');
                var cardStatus = $card.data('status');
                
                var speciesMatch = !AnimalSponsorship.filterState.species || 
                                 cardSpecies === AnimalSponsorship.filterState.species;
                var statusMatch = !AnimalSponsorship.filterState.status || 
                                cardStatus === AnimalSponsorship.filterState.status;
                
                if (speciesMatch && statusMatch) {
                    visibleCards.push($card[0]);
                    $card.show();
                } else {
                    $card.hide();
                }
            });
            
            // Sort visible cards
            if (AnimalSponsorship.filterState.sort) {
                visibleCards.sort(AnimalSponsorship.sortCards);
                
                // Reorder DOM elements
                var $grid = $('.animals-grid');
                $.each(visibleCards, function(index, card) {
                    $grid.append(card);
                });
            }
            
            // Update URL with filter state
            AnimalSponsorship.updateURL();
            
            // Track filter usage
            AnimalSponsorship.trackEvent('filters_applied', AnimalSponsorship.filterState);
        },

        sortCards: function(a, b) {
            var [sortBy, sortOrder] = AnimalSponsorship.filterState.sort.split('-');
            var $a = $(a);
            var $b = $(b);
            var aValue, bValue;
            
            if (sortBy === 'title') {
                aValue = $a.data('title');
                bValue = $b.data('title');
            } else if (sortBy === 'price') {
                aValue = parseFloat($a.data('price'));
                bValue = parseFloat($b.data('price'));
            }
            
            if (sortOrder === 'asc') {
                return aValue < bValue ? -1 : aValue > bValue ? 1 : 0;
            } else {
                return aValue > bValue ? -1 : aValue < bValue ? 1 : 0;
            }
        },

        loadMoreAnimals: function(e) {
            e.preventDefault();
            
            var $btn = $(this);
            var page = parseInt($btn.data('page'));
            var perPage = parseInt($btn.data('per-page'));
            
            $btn.prop('disabled', true).text(animalSponsorship.strings.loading);
            
            $.ajax({
                url: animalSponsorship.ajax_url,
                type: 'POST',
                data: {
                    action: 'load_more_animals',
                    page: page,
                    per_page: perPage,
                    filters: AnimalSponsorship.filterState,
                    nonce: animalSponsorship.nonce
                },
                success: function(response) {
                    if (response.success && response.data.html) {
                        $('.animals-grid').append(response.data.html);
                        $btn.data('page', page + 1);
                        
                        if (!response.data.has_more) {
                            $btn.remove();
                        }
                    } else {
                        $btn.remove();
                    }
                },
                error: function() {
                    AnimalSponsorship.showError('Failed to load more animals');
                },
                complete: function() {
                    $btn.prop('disabled', false).text('Load More Animals');
                }
            });
        },

        validateForm: function($form) {
            var isValid = true;
            
            // Clear previous errors
            AnimalSponsorship.clearValidationErrors();
            
            // Required fields validation
            $form.find('[required]').each(function() {
                var $field = $(this);
                var value = $field.val().trim();
                
                if (!value) {
                    AnimalSponsorship.showFieldError($field, 'This field is required');
                    isValid = false;
                }
            });
            
            // Email validation
            var email = $('#sponsor_email').val();
            if (email && !AnimalSponsorship.isValidEmail(email)) {
                AnimalSponsorship.showFieldError($('#sponsor_email'), 'Please enter a valid email address');
                isValid = false;
            }
            
            // Phone validation (Swedish format)
            var phone = $('#sponsor_phone').val();
            if (phone && !AnimalSponsorship.isValidSwedishPhone(phone)) {
                AnimalSponsorship.showFieldError($('#sponsor_phone'), 'Please enter a valid Swedish phone number');
                isValid = false;
            }
            
            // Terms agreement
            if (!$('#agree_terms').is(':checked')) {
                AnimalSponsorship.showFieldError($('#agree_terms'), 'You must agree to the terms and conditions');
                isValid = false;
            }
            
            return isValid;
        },

        validateEmail: function() {
            var $field = $(this);
            var email = $field.val();
            
            if (email && !AnimalSponsorship.isValidEmail(email)) {
                AnimalSponsorship.showFieldError($field, 'Please enter a valid email address');
            } else {
                AnimalSponsorship.clearFieldError($field);
            }
        },

        validatePhone: function() {
            var $field = $(this);
            var phone = $field.val();
            
            if (phone && !AnimalSponsorship.isValidSwedishPhone(phone)) {
                AnimalSponsorship.showFieldError($field, 'Please enter a valid Swedish phone number (e.g., 070-123 45 67)');
            } else {
                AnimalSponsorship.clearFieldError($field);
            }
        },

        validateAgreement: function() {
            var $field = $(this);
            
            if (!$field.is(':checked')) {
                AnimalSponsorship.showFieldError($field, 'You must agree to the terms and conditions');
            } else {
                AnimalSponsorship.clearFieldError($field);
            }
        },

        isValidEmail: function(email) {
            var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        },

        isValidSwedishPhone: function(phone) {
            // Swedish phone number formats: 070-123 45 67, 070 123 45 67, 0701234567, +46 70 123 45 67
            var phoneRegex = /^(\+46\s?|0)7[0-9][\s\-]?\d{3}[\s\-]?\d{2}[\s\-]?\d{2}$/;
            return phoneRegex.test(phone.replace(/\s/g, ''));
        },

        showFieldError: function($field, message) {
            var $errorDiv = $('<div class="field-error" style="color: #e74c3c; font-size: 0.8rem; margin-top: 0.25rem;">' + message + '</div>');
            $field.addClass('error').after($errorDiv);
        },

        clearFieldError: function($field) {
            $field.removeClass('error').next('.field-error').remove();
        },

        clearValidationErrors: function() {
            $('.field-error').remove();
            $('.error').removeClass('error');
        },

        showError: function(message) {
            // Create and show error notification
            var $error = $('<div class="sponsorship-error" style="background: #e74c3c; color: white; padding: 1rem; border-radius: 4px; margin-bottom: 1rem; position: fixed; top: 20px; right: 20px; z-index: 10000; max-width: 300px;">' + message + '</div>');
            $('body').append($error);
            
            setTimeout(function() {
                $error.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 5000);
        },

        showSuccess: function(message) {
            // Create and show success notification
            var $success = $('<div class="sponsorship-success" style="background: #27ae60; color: white; padding: 1rem; border-radius: 4px; margin-bottom: 1rem; position: fixed; top: 20px; right: 20px; z-index: 10000; max-width: 300px;">' + message + '</div>');
            $('body').append($success);
            
            setTimeout(function() {
                $success.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 5000);
        },

        formatPrice: function(price) {
            return parseInt(price).toLocaleString('sv-SE');
        },

        updateURL: function() {
            if (window.history && window.history.pushState) {
                var url = new URL(window.location);
                var params = url.searchParams;
                
                // Update filter parameters
                if (AnimalSponsorship.filterState.species) {
                    params.set('species', AnimalSponsorship.filterState.species);
                } else {
                    params.delete('species');
                }
                
                if (AnimalSponsorship.filterState.status) {
                    params.set('status', AnimalSponsorship.filterState.status);
                } else {
                    params.delete('status');
                }
                
                if (AnimalSponsorship.filterState.sort && AnimalSponsorship.filterState.sort !== 'title-asc') {
                    params.set('sort', AnimalSponsorship.filterState.sort);
                } else {
                    params.delete('sort');
                }
                
                window.history.pushState({}, '', url.toString());
            }
        },

        initFromURL: function() {
            var url = new URL(window.location);
            var params = url.searchParams;
            
            // Set filter values from URL
            if (params.get('species')) {
                $('#species-filter').val(params.get('species'));
                AnimalSponsorship.filterState.species = params.get('species');
            }
            
            if (params.get('status')) {
                $('#status-filter').val(params.get('status'));
                AnimalSponsorship.filterState.status = params.get('status');
            }
            
            if (params.get('sort')) {
                $('#sort-filter').val(params.get('sort'));
                AnimalSponsorship.filterState.sort = params.get('sort');
            }
            
            // Apply filters
            if (params.get('species') || params.get('status') || params.get('sort')) {
                AnimalSponsorship.filterAnimals();
            }
        },

        handleMobilePayment: function() {
            // Detect mobile devices
            var isMobile = /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
            
            if (isMobile) {
                $(document).on('click', '.swish-payment-btn', function(e) {
                    var swishUrl = $(this).data('swish-url');
                    
                    // Try to open SWISH app
                    window.location.href = swishUrl;
                    
                    // Fallback to app store if SWISH is not installed
                    setTimeout(function() {
                        if (confirm('SWISH app not found. Would you like to download it from the App Store?')) {
                            if (navigator.userAgent.match(/iPhone|iPad|iPod/)) {
                                window.location.href = 'https://apps.apple.com/se/app/swish-payments/id563204724';
                            } else {
                                window.location.href = 'https://play.google.com/store/apps/details?id=se.bankgirot.swish';
                            }
                        }
                    }, 2000);
                });
            }
        },

        trackEvent: function(eventName, data) {
            // Google Analytics tracking
            if (typeof gtag !== 'undefined') {
                gtag('event', eventName, {
                    custom_map: data,
                    event_category: 'Animal Sponsorship'
                });
            }
            
            // Custom tracking
            if (typeof window.animalSponsorshipTracking !== 'undefined') {
                window.animalSponsorshipTracking(eventName, data);
            }
        },

        // Accessibility improvements
        initAccessibility: function() {
            // Add ARIA labels
            $('.sponsor-btn').attr('aria-label', function() {
                return 'Sponsor ' + $(this).data('animal-name');
            });
            
            // Keyboard navigation for modal
            $(document).on('keydown', '.modal-content', function(e) {
                var $focusable = $(this).find('input, button, select, textarea, a[href]').filter(':visible');
                var currentIndex = $focusable.index(document.activeElement);
                
                if (e.keyCode === 9) { // Tab key
                    if (e.shiftKey) {
                        // Shift + Tab (backward)
                        if (currentIndex === 0) {
                            e.preventDefault();
                            $focusable.last().focus();
                        }
                    } else {
                        // Tab (forward)
                        if (currentIndex === $focusable.length - 1) {
                            e.preventDefault();
                            $focusable.first().focus();
                        }
                    }
                }
            });
        }
    };

    // Global reset filters function
    window.resetFilters = function() {
        $('#species-filter, #status-filter, #sort-filter').val('');
        AnimalSponsorship.filterState = {
            species: '',
            status: '',
            sort: 'title-asc',
            currentPage: 1
        };
        AnimalSponsorship.filterAnimals();
    };

    // Initialize when document is ready
    $(document).ready(function() {
        AnimalSponsorship.init();
        AnimalSponsorship.initFromURL();
        AnimalSponsorship.initAccessibility();
        
        // Auto-hide notifications after page load
        setTimeout(function() {
            $('.notice, .error, .success').fadeOut();
        }, 8000);
    });

    // Expose to global scope for external access
    window.AnimalSponsorship = AnimalSponsorship;

})(jQuery);

// Vanilla JavaScript fallback for environments without jQuery
if (typeof jQuery === 'undefined') {
    console.warn('Animal Sponsorship Plugin: jQuery not found. Some features may not work properly.');
    
    // Basic modal functionality without jQuery
    document.addEventListener('DOMContentLoaded', function() {
        var modal = document.getElementById('sponsorship-modal');
        var closeButtons = document.querySelectorAll('.modal-close, .modal-backdrop');
        
        // Close modal events
        closeButtons.forEach(function(button) {
            button.addEventListener('click', function() {
                if (modal) {
                    modal.style.display = 'none';
                    document.body.style.overflow = 'auto';
                }
            });
        });
        
        // Sponsor button clicks
        var sponsorButtons = document.querySelectorAll('.sponsor-btn');
        sponsorButtons.forEach(function(button) {
            button.addEventListener('click', function() {
                var animalId = this.dataset.animalId;
                var animalName = this.dataset.animalName;
                var animalPrice = this.dataset.animalPrice;
                
                document.getElementById('animal_id').value = animalId;
                document.querySelector('.selected-animal-name').textContent = animalName;
                document.querySelector('.selected-animal-price').textContent = animalPrice + ' SEK';
                
                if (modal) {
                    modal.style.display = 'block';
                    document.body.style.overflow = 'hidden';
                }
            });
        });
        
        // Escape key to close modal
        document.addEventListener('keydown', function(e) {
            if (e.keyCode === 27 && modal && modal.style.display === 'block') {
                modal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        });
    });
}