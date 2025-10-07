/*
 * Animal Sponsorship Plugin - Admin JavaScript
 * Handles WordPress admin interface functionality
 */

(function($) {
    'use strict';

    // Admin object
    var AnimalSponsorshipAdmin = {
        init: function() {
            this.bindEvents();
            this.initDashboard();
            this.initSponsorshipManagement();
            this.initStatistics();
            this.initSettings();
        },

        bindEvents: function() {
            // Payment verification buttons
            $(document).on('click', '.verify-payment-btn', this.handlePaymentVerification);
            
            // Cancel sponsorship buttons
            $(document).on('click', '.cancel-sponsorship-btn', this.handleCancelSponsorship);
            
            // Export buttons
            $(document).on('click', '.export-sponsorships-btn', this.handleExportSponsorships);
            
            // Bulk actions
            $(document).on('change', '#bulk-action-selector-top, #bulk-action-selector-bottom', this.handleBulkActions);
            
            // Settings validation
            $(document).on('blur', '#swish_number', this.validateSwishNumber);
            
            // Auto-refresh dashboard
            this.setupAutoRefresh();
        },

        initDashboard: function() {
            // Initialize dashboard widgets
            this.loadDashboardStats();
            this.initQuickActions();
            
            // Refresh button
            $('.refresh-dashboard').on('click', function(e) {
                e.preventDefault();
                AnimalSponsorshipAdmin.loadDashboardStats();
            });
        },

        loadDashboardStats: function() {
            var $statsContainer = $('.stats-grid');
            
            if ($statsContainer.length === 0) return;
            
            // Show loading state
            $statsContainer.find('.stat-card').addClass('loading');
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'get_dashboard_stats',
                    nonce: animalSponsorshipAdmin.nonce
                },
                success: function(response) {
                    if (response.success && response.data) {
                        AnimalSponsorshipAdmin.updateDashboardStats(response.data);
                    }
                },
                error: function() {
                    AnimalSponsorshipAdmin.showNotice('Failed to load dashboard statistics', 'error');
                },
                complete: function() {
                    $statsContainer.find('.stat-card').removeClass('loading');
                }
            });
        },

        updateDashboardStats: function(stats) {
            // Update stat cards with new data
            $('.stat-card[data-stat="total_animals"] .stat-number').text(stats.total_animals || 0);
            $('.stat-card[data-stat="sponsored_animals"] .stat-number').text(stats.sponsored_animals || 0);
            $('.stat-card[data-stat="available_animals"] .stat-number').text(stats.available_animals || 0);
            $('.stat-card[data-stat="total_revenue"] .stat-number').text(this.formatCurrency(stats.total_revenue || 0));
            $('.stat-card[data-stat="pending_payments"] .stat-number').text(stats.pending_payments || 0);
            
            // Update sponsorship rate
            var rate = stats.total_animals > 0 ? Math.round((stats.sponsored_animals / stats.total_animals) * 100) : 0;
            $('.sponsorship-rate').text(rate + '%');
            
            // Update timestamp
            $('.stats-updated').text('Last updated: ' + new Date().toLocaleTimeString());
        },

        initQuickActions: function() {
            // Quick add animal
            $('.quick-add-animal').on('click', function(e) {
                e.preventDefault();
                window.location.href = $(this).attr('href');
            });
            
            // Quick settings
            $('.quick-settings').on('click', function(e) {
                e.preventDefault();
                AnimalSponsorshipAdmin.openQuickSettings();
            });
        },

        initSponsorshipManagement: function() {
            // Initialize sponsorship list functionality
            this.initSponsorshipFilters();
            this.initPaymentVerification();
            this.initBulkActions();
        },

        initSponsorshipFilters: function() {
            $('.sponsorship-filters select').on('change', function() {
                var filters = {
                    status: $('#filter-status').val(),
                    sponsor_type: $('#filter-sponsor-type').val(),
                    date_from: $('#filter-date-from').val(),
                    date_to: $('#filter-date-to').val()
                };
                
                AnimalSponsorshipAdmin.filterSponsorships(filters);
            });
            
            // Reset filters button
            $('.reset-filters').on('click', function(e) {
                e.preventDefault();
                $('.sponsorship-filters select').val('');
                $('.sponsorship-filters input').val('');
                AnimalSponsorshipAdmin.filterSponsorships({});
            });
        },

        filterSponsorships: function(filters) {
            var $table = $('.wp-list-table');
            var $rows = $table.find('tbody tr');
            
            $rows.each(function() {
                var $row = $(this);
                var show = true;
                
                // Check status filter
                if (filters.status && $row.data('status') !== filters.status) {
                    show = false;
                }
                
                // Check sponsor type filter
                if (filters.sponsor_type && $row.data('sponsor-type') !== filters.sponsor_type) {
                    show = false;
                }
                
                // Check date filters
                if (filters.date_from || filters.date_to) {
                    var rowDate = new Date($row.data('date'));
                    
                    if (filters.date_from && rowDate < new Date(filters.date_from)) {
                        show = false;
                    }
                    
                    if (filters.date_to && rowDate > new Date(filters.date_to)) {
                        show = false;
                    }
                }
                
                $row.toggle(show);
            });
            
            // Update pagination if needed
            this.updatePagination();
        },

        initPaymentVerification: function() {
            // Payment verification modal
            $('.verify-payment-modal').dialog({
                autoOpen: false,
                modal: true,
                width: 500,
                height: 400,
                resizable: false,
                title: 'Verify Payment'
            });
        },

        handlePaymentVerification: function(e) {
            e.preventDefault();
            
            var $btn = $(this);
            var sponsorshipId = $btn.data('sponsorship-id');
            
            // Show confirmation dialog
            if (!confirm('Are you sure you want to verify this payment? This action cannot be undone.')) {
                return;
            }
            
            // Show loading state
            $btn.prop('disabled', true).addClass('loading');
            $btn.text('Verifying...');
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'verify_sponsorship_payment',
                    sponsorship_id: sponsorshipId,
                    nonce: animalSponsorshipAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        AnimalSponsorshipAdmin.showNotice(response.data, 'success');
                        
                        // Update row status
                        var $row = $btn.closest('tr');
                        $row.find('.status').removeClass('status-pending').addClass('status-confirmed').text('Confirmed');
                        
                        // Remove verify button and add confirmed badge
                        $btn.remove();
                        $row.find('.sponsorship-actions').prepend('<span class="status status-confirmed">Verified</span>');
                        
                        // Update dashboard stats
                        AnimalSponsorshipAdmin.loadDashboardStats();
                    } else {
                        AnimalSponsorshipAdmin.showNotice(response.data, 'error');
                    }
                },
                error: function() {
                    AnimalSponsorshipAdmin.showNotice('Failed to verify payment. Please try again.', 'error');
                },
                complete: function() {
                    $btn.prop('disabled', false).removeClass('loading');
                    $btn.text('Verify Payment');
                }
            });
        },

        handleCancelSponsorship: function(e) {
            e.preventDefault();
            
            var $btn = $(this);
            var sponsorshipId = $btn.data('sponsorship-id');
            
            // Show confirmation dialog
            if (!confirm('Are you sure you want to cancel this sponsorship? This action cannot be undone.')) {
                return;
            }
            
            // Show loading state
            $btn.prop('disabled', true).addClass('loading');
            $btn.text('Cancelling...');
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'cancel_sponsorship',
                    sponsorship_id: sponsorshipId,
                    nonce: animalSponsorshipAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        AnimalSponsorshipAdmin.showNotice(response.data, 'success');
                        
                        // Update row status
                        var $row = $btn.closest('tr');
                        $row.find('.status').removeClass('status-pending status-confirmed').addClass('status-cancelled').text('Cancelled');
                        
                        // Update actions
                        $row.find('.sponsorship-actions').html('<span class="status status-cancelled">Cancelled</span>');
                        
                        // Update dashboard stats
                        AnimalSponsorshipAdmin.loadDashboardStats();
                    } else {
                        AnimalSponsorshipAdmin.showNotice(response.data, 'error');
                    }
                },
                error: function() {
                    AnimalSponsorshipAdmin.showNotice('Failed to cancel sponsorship. Please try again.', 'error');
                },
                complete: function() {
                    $btn.prop('disabled', false).removeClass('loading');
                    $btn.text('Cancel');
                }
            });
        },

        initBulkActions: function() {
            // Bulk action handling
            $('#doaction, #doaction2').on('click', function(e) {
                var action = $(this).prev('select').val();
                var $checkedItems = $('input[name="sponsorship[]"]:checked');
                
                if (!action || action === '-1') {
                    e.preventDefault();
                    return;
                }
                
                if ($checkedItems.length === 0) {
                    e.preventDefault();
                    alert('Please select items to perform bulk action.');
                    return;
                }
                
                if (!confirm('Are you sure you want to ' + action + ' ' + $checkedItems.length + ' item(s)?')) {
                    e.preventDefault();
                    return;
                }
                
                AnimalSponsorshipAdmin.performBulkAction(action, $checkedItems);
                e.preventDefault();
            });
        },

        performBulkAction: function(action, $items) {
            var sponsorshipIds = $items.map(function() {
                return $(this).val();
            }).get();
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'bulk_sponsorship_action',
                    bulk_action: action,
                    sponsorship_ids: sponsorshipIds,
                    nonce: animalSponsorshipAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        AnimalSponsorshipAdmin.showNotice(response.data.message, 'success');
                        
                        // Reload page to show updated data
                        window.location.reload();
                    } else {
                        AnimalSponsorshipAdmin.showNotice(response.data, 'error');
                    }
                },
                error: function() {
                    AnimalSponsorshipAdmin.showNotice('Failed to perform bulk action. Please try again.', 'error');
                }
            });
        },

        handleExportSponsorships: function(e) {
            e.preventDefault();
            
            var $btn = $(this);
            var filters = {
                status: $('#export-status').val(),
                sponsor_type: $('#export-sponsor-type').val(),
                date_from: $('#export-date-from').val(),
                date_to: $('#export-date-to').val()
            };
            
            // Create form and submit
            var $form = $('<form method="post" action="' + ajaxurl + '">');
            $form.append('<input type="hidden" name="action" value="export_sponsorships">');
            $form.append('<input type="hidden" name="nonce" value="' + animalSponsorshipAdmin.nonce + '">');
            
            // Add filter parameters
            $.each(filters, function(key, value) {
                if (value) {
                    $form.append('<input type="hidden" name="' + key + '" value="' + value + '">');
                }
            });
            
            $('body').append($form);
            $form.submit();
            $form.remove();
            
            AnimalSponsorshipAdmin.showNotice('Export started. Download will begin shortly.', 'info');
        },

        initStatistics: function() {
            if ($('.statistics-page').length === 0) return;
            
            this.loadStatisticsCharts();
            this.initDateRangePicker();
        },

        loadStatisticsCharts: function() {
            // Load Chart.js if available
            if (typeof Chart !== 'undefined') {
                this.createSponsorshipChart();
                this.createRevenueChart();
                this.createSponsorTypeChart();
            }
        },

        createSponsorshipChart: function() {
            var ctx = document.getElementById('sponsorshipChart');
            if (!ctx) return;
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'get_sponsorship_chart_data',
                    nonce: animalSponsorshipAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        new Chart(ctx, {
                            type: 'line',
                            data: response.data,
                            options: {
                                responsive: true,
                                plugins: {
                                    title: {
                                        display: true,
                                        text: 'Sponsorships Over Time'
                                    }
                                }
                            }
                        });
                    }
                }
            });
        },

        createRevenueChart: function() {
            var ctx = document.getElementById('revenueChart');
            if (!ctx) return;
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'get_revenue_chart_data',
                    nonce: animalSponsorshipAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        new Chart(ctx, {
                            type: 'bar',
                            data: response.data,
                            options: {
                                responsive: true,
                                plugins: {
                                    title: {
                                        display: true,
                                        text: 'Revenue by Month'
                                    }
                                }
                            }
                        });
                    }
                }
            });
        },

        createSponsorTypeChart: function() {
            var ctx = document.getElementById('sponsorTypeChart');
            if (!ctx) return;
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'get_sponsor_type_chart_data',
                    nonce: animalSponsorshipAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        new Chart(ctx, {
                            type: 'pie',
                            data: response.data,
                            options: {
                                responsive: true,
                                plugins: {
                                    title: {
                                        display: true,
                                        text: 'Sponsors by Type'
                                    }
                                }
                            }
                        });
                    }
                }
            });
        },

        initDateRangePicker: function() {
            // Initialize date pickers if jQuery UI is available
            if ($.fn.datepicker) {
                $('.date-picker').datepicker({
                    dateFormat: 'yy-mm-dd',
                    changeMonth: true,
                    changeYear: true
                });
            }
        },

        initSettings: function() {
            // Settings page functionality
            this.initSettingsValidation();
            this.initSettingsTabs();
        },

        initSettingsValidation: function() {
            // Real-time validation for settings
            $('#swish_number').on('blur', this.validateSwishNumber);
            $('#admin_email').on('blur', this.validateEmail);
        },

        validateSwishNumber: function() {
            var $field = $(this);
            var swishNumber = $field.val();
            var $error = $field.next('.validation-error');
            
            // Remove existing error
            $error.remove();
            $field.removeClass('error');
            
            if (swishNumber) {
                // Swedish phone number validation
                var phoneRegex = /^(\+46\s?|0)7[0-9][\s\-]?\d{3}[\s\-]?\d{2}[\s\-]?\d{2}$/;
                
                if (!phoneRegex.test(swishNumber.replace(/\s/g, ''))) {
                    $field.addClass('error');
                    $field.after('<span class="validation-error" style="color: #dc3232; font-size: 12px; display: block; margin-top: 5px;">Please enter a valid Swedish phone number (e.g., 070-123 45 67)</span>');
                }
            }
        },

        validateEmail: function() {
            var $field = $(this);
            var email = $field.val();
            var $error = $field.next('.validation-error');
            
            // Remove existing error
            $error.remove();
            $field.removeClass('error');
            
            if (email) {
                var emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                
                if (!emailRegex.test(email)) {
                    $field.addClass('error');
                    $field.after('<span class="validation-error" style="color: #dc3232; font-size: 12px; display: block; margin-top: 5px;">Please enter a valid email address</span>');
                }
            }
        },

        initSettingsTabs: function() {
            // Settings tabs functionality
            $('.settings-tabs .nav-tab').on('click', function(e) {
                e.preventDefault();
                
                var $tab = $(this);
                var target = $tab.attr('href');
                
                // Update active tab
                $('.settings-tabs .nav-tab').removeClass('nav-tab-active');
                $tab.addClass('nav-tab-active');
                
                // Show/hide content
                $('.settings-tab-content').hide();
                $(target).show();
                
                // Update URL hash
                window.location.hash = target;
            });
            
            // Show initial tab based on hash
            var hash = window.location.hash;
            if (hash && $('.settings-tabs .nav-tab[href="' + hash + '"]').length) {
                $('.settings-tabs .nav-tab[href="' + hash + '"]').click();
            }
        },

        setupAutoRefresh: function() {
            // Auto-refresh dashboard every 5 minutes
            if ($('.animal-sponsorship-dashboard').length > 0) {
                setInterval(function() {
                    AnimalSponsorshipAdmin.loadDashboardStats();
                }, 300000); // 5 minutes
            }
        },

        updatePagination: function() {
            var $table = $('.wp-list-table');
            var $visibleRows = $table.find('tbody tr:visible');
            var $pagination = $('.tablenav-pages');
            
            // Update item count
            var total = $visibleRows.length;
            $pagination.find('.displaying-num').text(total + ' item' + (total !== 1 ? 's' : ''));
        },

        showNotice: function(message, type) {
            type = type || 'info';
            
            var $notice = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');
            
            // Insert after h1 or at top of content
            var $target = $('.wrap > h1').first();
            if ($target.length) {
                $target.after($notice);
            } else {
                $('.wrap').prepend($notice);
            }
            
            // Auto-dismiss after 5 seconds
            setTimeout(function() {
                $notice.fadeOut(function() {
                    $(this).remove();
                });
            }, 5000);
            
            // Handle dismiss button
            $notice.find('.notice-dismiss').on('click', function() {
                $notice.fadeOut(function() {
                    $(this).remove();
                });
            });
        },

        formatCurrency: function(amount) {
            return new Intl.NumberFormat('sv-SE', {
                style: 'currency',
                currency: 'SEK',
                minimumFractionDigits: 0,
                maximumFractionDigits: 0
            }).format(amount);
        },

        openQuickSettings: function() {
            // Quick settings modal
            var $modal = $('#quick-settings-modal');
            
            if ($modal.length === 0) {
                // Create modal if it doesn't exist
                $modal = $('<div id="quick-settings-modal" title="Quick Settings" style="display: none;">');
                $modal.append('<form id="quick-settings-form">');
                $modal.append('<p><label>SWISH Number: <input type="text" name="swish_number" class="regular-text"></label></p>');
                $modal.append('<p><label>Admin Email: <input type="email" name="admin_email" class="regular-text"></label></p>');
                $modal.append('<p><label><input type="checkbox" name="email_notifications"> Enable Email Notifications</label></p>');
                $modal.append('</form>');
                $('body').append($modal);
            }
            
            // Show modal
            $modal.dialog({
                modal: true,
                width: 400,
                height: 300,
                resizable: false,
                buttons: {
                    'Save': function() {
                        AnimalSponsorshipAdmin.saveQuickSettings();
                        $(this).dialog('close');
                    },
                    'Cancel': function() {
                        $(this).dialog('close');
                    }
                }
            });
        },

        saveQuickSettings: function() {
            var formData = $('#quick-settings-form').serialize();
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: formData + '&action=save_quick_settings&nonce=' + animalSponsorshipAdmin.nonce,
                success: function(response) {
                    if (response.success) {
                        AnimalSponsorshipAdmin.showNotice('Settings saved successfully!', 'success');
                    } else {
                        AnimalSponsorshipAdmin.showNotice('Failed to save settings.', 'error');
                    }
                }
            });
        }
    };

    // Initialize when document is ready
    $(document).ready(function() {
        AnimalSponsorshipAdmin.init();
        
        // Handle WordPress admin notices
        $('.notice.is-dismissible').on('click', '.notice-dismiss', function() {
            $(this).parent().fadeOut();
        });
        
        // Enhance table sorting
        $('.wp-list-table th.sortable a, .wp-list-table th.sorted a').on('click', function() {
            // Add loading indicator
            $(this).append(' <span class="loading-spinner"></span>');
        });
    });

    // Expose to global scope for external access
    window.AnimalSponsorshipAdmin = AnimalSponsorshipAdmin;

})(jQuery);

// Vanilla JavaScript fallback
if (typeof jQuery === 'undefined') {
    console.warn('Animal Sponsorship Admin: jQuery not found. Some features may not work properly.');
    
    document.addEventListener('DOMContentLoaded', function() {
        // Basic functionality without jQuery
        var verifyButtons = document.querySelectorAll('.verify-payment-btn');
        verifyButtons.forEach(function(button) {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                if (confirm('Are you sure you want to verify this payment?')) {
                    // Basic form submission
                    var form = document.createElement('form');
                    form.method = 'POST';
                    form.style.display = 'none';
                    
                    var actionInput = document.createElement('input');
                    actionInput.name = 'action';
                    actionInput.value = 'verify_payment';
                    
                    var idInput = document.createElement('input');
                    idInput.name = 'sponsorship_id';
                    idInput.value = this.dataset.sponsorshipId;
                    
                    form.appendChild(actionInput);
                    form.appendChild(idInput);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        });
    });
}