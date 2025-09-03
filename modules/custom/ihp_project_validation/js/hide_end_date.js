/**
 * @file
 * JavaScript for hiding end date when project status is ongoing.
 */

(function ($, Drupal) {
  'use strict';

  Drupal.behaviors.ihpHideEndDateWhenOngoing = {
    attach: function (context, settings) {
      // Only run once per page load.
      $(context).once('ihp-hide-end-date').each(function () {
        Drupal.behaviors.ihpHideEndDateWhenOngoing.initDateValidation();
      });
    },

    initDateValidation: function () {
      console.log('Initializing date validation...');
      
      // Find the status field - try multiple selectors
      const $statusField = $('select[name="field_status[0][target_id]"], input[name="field_status[0][target_id]"], .field--name-field-status select, .field--name-field-status input');
      const $dateRangeField = $('.field--name-field-date-range');
      
      console.log('Status field found:', $statusField.length);
      console.log('Date range field found:', $dateRangeField.length);
      
      if ($statusField.length === 0 || $dateRangeField.length === 0) {
        console.log('Required fields not found, exiting...');
        return;
      }

      // Find the end date field specifically
      const $endDateField = $dateRangeField.find('.field--name-end-value, .end-value, [name*="[end_value][date]"], #edit-field-date-range-0-end-value-date');
      const $startDateField = $dateRangeField.find('.field--name-value, .value, [name*="[value][date]"], #edit-field-date-range-0-value-date');
      
      // Find the end date label specifically - try multiple selectors
      const $endDateLabel = $dateRangeField.find(
        'label[for*="end-value"], ' +
        '.end-value label, ' +
        'label:contains("End date"), ' +
        '.field--name-end-value label, ' +
        '.form-item label:contains("End"), ' +
        '[for*="end_value"] label, ' +
        'label[for*="end_value"], ' +
        'h4.form-item__label:contains("End date"), ' +
        '.form-item__label:contains("End date"), ' +
        'h4:contains("End date"), ' +
        '.end-value h4, ' +
        '.field--name-end-value h4'
      );
      
      console.log('End date field found:', $endDateField.length);
      console.log('Start date field found:', $startDateField.length);
      console.log('End date label found:', $endDateLabel.length);

      // Function to handle status change
      const handleStatusChange = function() {
        const selectedValue = $statusField.val();
        const selectedText = $statusField.find('option:selected').text().toLowerCase();
        
        console.log('Status changed - Value:', selectedValue, 'Text:', selectedText);
        
        // Check if status is "ongoing" (case insensitive)
        if (selectedText.includes('ongoing') || selectedValue === 'ongoing') {
          console.log('Ongoing status detected - hiding end date field and label');
          
          // Hide the end date field
          $endDateField.closest('.form-item, .field--name-end-value, .end-value').addClass('hidden');
          
          // Hide the end date label specifically
          $endDateLabel.addClass('hidden');
          
          // Fallback: try to hide any label near the end date field
          $endDateField.closest('.form-item').find('label, h4.form-item__label').addClass('hidden');
          
          // Also try to hide any h4 elements that contain "End date" text
          $dateRangeField.find('h4:contains("End date"), .form-item__label:contains("End date")').addClass('hidden');
          
          // Clear the end date value
          $endDateField.val('');
          
          // Add visual feedback
          $dateRangeField.addClass('ongoing-status-active');
          
          // Enable future date prevention for start date
          enableFutureDatePrevention();
          
          // Disable end date validation for ongoing status
          disableEndDateValidation();
          
        } else {
          console.log('Non-ongoing status detected - showing end date field and label');
          
          // Show the end date field
          $endDateField.closest('.form-item, .field--name-end-value, .end-value').removeClass('hidden');
          
          // Show the end date label specifically
          $endDateLabel.removeClass('hidden');
          
          // Fallback: try to show any label near the end date field
          $endDateField.closest('.form-item').find('label, h4.form-item__label').removeClass('hidden');
          
          // Also try to show any h4 elements that contain "End date" text
          $dateRangeField.find('h4:contains("End date"), .form-item__label:contains("End date")').removeClass('hidden');
          
          // Remove visual feedback
          $dateRangeField.removeClass('ongoing-status-active');
          
          // Keep future date prevention enabled for start date (both statuses need this)
          enableFutureDatePrevention();
          
          // Enable end date validation for completed status
          enableEndDateValidation();
        }
      };

      // Function to enable future date prevention for ongoing status
      const enableFutureDatePrevention = function() {
        console.log('Enabling future date prevention for start date');
        
        // Find the start date input field - using specific ID and general selectors
        const $startDateInput = $('#edit-field-date-range-0-value-date, input[name="field_date_range[0][value][date]"], input[data-drupal-selector="edit-field-date-range-0-value-date"]');
        
        console.log('Start date input found:', $startDateInput.length, 'ID:', $startDateInput.attr('id'));
        
        if ($startDateInput.length > 0) {
          // Set max attribute to today's date
          const today = new Date().toISOString().split('T')[0];
          $startDateInput.attr('max', today);
          
          console.log('Set max date to:', today, 'on field:', $startDateInput.attr('name'));
          
          // Add validation on input change
          $startDateInput.off('change.futureDateValidation').on('change.futureDateValidation', function() {
            const selectedDate = $(this).val();
            if (selectedDate && selectedDate > today) {
              // Show error message
              showDateValidationError('For Ongoing status, the Start date cannot be in the future. Please select today or a previous date.');
              
              // Reset to today's date
              $(this).val(today);
              
              // Add error styling
              $(this).addClass('date-validation-error');
            } else {
              // Remove error styling
              $(this).removeClass('date-validation-error');
              hideDateValidationError();
            }
          });
          
          // Add visual indicator to the input's container
          const $container = $startDateInput.closest('.form-item, .field-item');
          if ($container.length > 0) {
            $container.addClass('future-date-prevention-active');
          } else {
            $startDateInput.addClass('future-date-prevention-active');
          }
        }
      };
      
      // Function to disable future date prevention
      const disableFutureDatePrevention = function() {
        console.log('Disabling future date prevention for start date');
        
        // Find the start date input field - using specific ID and general selectors
        const $startDateInput = $('#edit-field-date-range-0-value-date, input[name="field_date_range[0][value][date]"], input[data-drupal-selector="edit-field-date-range-0-value-date"]');
        
        if ($startDateInput.length > 0) {
          // Remove max attribute
          $startDateInput.removeAttr('max');
          
          // Remove validation
          $startDateInput.off('change.futureDateValidation');
          
          // Remove error styling
          $startDateInput.removeClass('date-validation-error');
          
          // Remove visual indicator from the input's container
          const $container = $startDateInput.closest('.form-item, .field-item');
          if ($container.length > 0) {
            $container.removeClass('future-date-prevention-active');
          } else {
            $startDateInput.removeClass('future-date-prevention-active');
          }
          
          // Hide any error messages
          hideDateValidationError();
        }
      };
      
      // Function to show date validation error
      const showDateValidationError = function(message) {
        // Remove existing error message
        hideDateValidationError();
        
        // Find the start date input field container
        const $startDateInput = $('#edit-field-date-range-0-value-date');
        const $container = $startDateInput.closest('.form-item, .field-item');
        
        // Create and show error message
        const $errorDiv = $('<div class="date-validation-error-message">' + message + '</div>');
        
        if ($container.length > 0) {
          $container.append($errorDiv);
        } else {
          $startDateInput.after($errorDiv);
        }
      };
      
      // Function to hide date validation error
      const hideDateValidationError = function() {
        $('.date-validation-error-message').remove();
      };
      
      // Function to enable end date validation for completed status
      const enableEndDateValidation = function() {
        console.log('Enabling end date validation for completed status');
        
        // Find the end date input field
        const $endDateInput = $('#edit-field-date-range-0-end-value-date, input[name="field_date_range[0][end_value][date]"]');
        const $startDateInput = $('#edit-field-date-range-0-value-date, input[name="field_date_range[0][value][date]"]');
        
        if ($endDateInput.length > 0 && $startDateInput.length > 0) {
          // Set max attribute to today's date to prevent future dates
          const today = new Date().toISOString().split('T')[0];
          $endDateInput.attr('max', today);
          
          console.log('Set max date to:', today, 'on end date field:', $endDateInput.attr('name'));
          
          // Add validation on end date change
          $endDateInput.off('change.endDateValidation').on('change.endDateValidation', function() {
            const endDate = $(this).val();
            const startDate = $startDateInput.val();
            
            // Check for future date first
            if (endDate && endDate > today) {
              // Show error message for future date
              showEndDateValidationError('For Completed status, the End date cannot be in the future. Please select today or a previous date.');
              
              // Reset to today's date
              $(this).val(today);
              
              // Add error styling
              $(this).addClass('date-validation-error');
              return;
            }
            
            // Then check if end date is before start date
            if (endDate && startDate && endDate < startDate) {
              // Show error message
              showEndDateValidationError('End date cannot be before start date. Please select a date on or after ' + startDate);
              
              // Reset to start date
              $(this).val(startDate);
              
              // Add error styling
              $(this).addClass('date-validation-error');
            } else {
              // Remove error styling
              $(this).removeClass('date-validation-error');
              hideEndDateValidationError();
            }
          });
          
          // Also validate when start date changes
          $startDateInput.off('change.startDateValidation').on('change.startDateValidation', function() {
            const startDate = $(this).val();
            const endDate = $endDateInput.val();
            
            if (startDate && endDate && endDate < startDate) {
              // Reset end date to start date
              $endDateInput.val(startDate);
              
              // Remove error styling
              $endDateInput.removeClass('date-validation-error');
              hideEndDateValidationError();
            }
          });
          
          // Set min attribute on end date to prevent selecting before start date
          const startDate = $startDateInput.val();
          if (startDate) {
            $endDateInput.attr('min', startDate);
          }
          
          // Update min attribute when start date changes
          $startDateInput.off('change.updateEndDateMin').on('change.updateEndDateMin', function() {
            const newStartDate = $(this).val();
            if (newStartDate) {
              $endDateInput.attr('min', newStartDate);
            }
          });
          
          // Add visual indicator to the end date input's container
          const $container = $endDateInput.closest('.form-item, .field-item');
          if ($container.length > 0) {
            $container.addClass('future-date-prevention-active');
          } else {
            $endDateInput.addClass('future-date-prevention-active');
          }
        }
      };
      
      // Function to disable end date validation
      const disableEndDateValidation = function() {
        console.log('Disabling end date validation');
        
        const $endDateInput = $('#edit-field-date-range-0-end-value-date, input[name="field_date_range[0][end_value][date]"]');
        const $startDateInput = $('#edit-field-date-range-0-value-date, input[name="field_date_range[0][value][date]"]');
        
        if ($endDateInput.length > 0) {
          // Remove validation
          $endDateInput.off('change.endDateValidation');
          
          // Remove min and max attributes
          $endDateInput.removeAttr('min');
          $endDateInput.removeAttr('max');
          
          // Remove error styling
          $endDateInput.removeClass('date-validation-error');
          
          // Remove visual indicator from the end date input's container
          const $container = $endDateInput.closest('.form-item, .field-item');
          if ($container.length > 0) {
            $container.removeClass('future-date-prevention-active');
          } else {
            $endDateInput.removeClass('future-date-prevention-active');
          }
          
          // Hide error messages
          hideEndDateValidationError();
        }
        
        if ($startDateInput.length > 0) {
          // Remove validation
          $startDateInput.off('change.startDateValidation');
          $startDateInput.off('change.updateEndDateMin');
        }
      };
      
      // Function to show end date validation error
      const showEndDateValidationError = function(message) {
        // Remove existing error message
        hideEndDateValidationError();
        
        // Find the end date input field container
        const $endDateInput = $('#edit-field-date-range-0-end-value-date');
        const $container = $endDateInput.closest('.form-item, .field-item');
        
        // Create and show error message
        const $errorDiv = $('<div class="date-validation-error-message">' + message + '</div>');
        
        if ($container.length > 0) {
          $container.append($errorDiv);
        } else {
          $endDateInput.after($errorDiv);
        }
      };
      
      // Function to hide end date validation error
      const hideEndDateValidationError = function() {
        $('.date-validation-error-message').remove();
      };
      
      // Initial call to set the correct state
      handleStatusChange();
      
      // Bind to change events
      $statusField.on('change', handleStatusChange);
      
      // Also bind to any other events that might trigger status changes
      $statusField.on('input keyup', function() {
        // Debounce the function to avoid too many calls
        clearTimeout($statusField.data('timeout'));
        $statusField.data('timeout', setTimeout(handleStatusChange, 100));
      });
      
      console.log('Date validation initialized successfully');
    }
  };

})(jQuery, Drupal);
