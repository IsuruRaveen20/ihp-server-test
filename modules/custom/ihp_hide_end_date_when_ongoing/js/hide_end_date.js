/**
 * @file
 * Custom JavaScript to dynamically hide the "End Date" field when "Ongoing" is selected in the status field.
 */

/**
 * @file
 * Custom JavaScript to dynamically hide the "End Date" field when "Ongoing" is selected in the status field.
 */

(function ($, Drupal) {
    Drupal.behaviors.ihpHideEndDate = {
        attach: function (context, settings) {
            // Select relevant fields from the form
            var $statusField = $('#edit-field-status');
            var $endDateField = $('#edit-field-date-range-0-end-value'); // End Date from Date Range field
            var $projectEndDateField = $('#edit-field-project-documents-0-subform-field-date-0-end-value'); // End Date from Project Document field

            // Exit early if any of the required fields are not found
            if (!$statusField.length) {
                return; // Prevents errors if the expected elements are missing
            }

            /**
             * Function to toggle the visibility of the "End Date" fields
             * based on the selected status.
             */
            function toggleEndDate() {
                var selectedValues = $statusField.find("option:selected").map(function () {
                    return $(this).text().trim(); // Get the text value of selected options
                }).get();

                // If "Ongoing" is selected, hide the end date fields; otherwise, show them
                if (selectedValues.includes("Ongoing")) {
                    $endDateField.closest('.form-item').hide();
                    $projectEndDateField.closest('.form-item').hide();
                } else {
                    $endDateField.closest('.form-item').show();
                    $projectEndDateField.closest('.form-item').show();
                }
            }

            // Initial check on page load
            toggleEndDate();

            // Event listener to handle changes in the status field
            $statusField.on('change', toggleEndDate);
        }
    };
})(jQuery, Drupal);

// (function ($, Drupal) {
//     Drupal.behaviors.ihpHideEndDate = {
//         attach: function (context, settings) {
//             // Select relevant fields from the form
//             var $statusField = $('#edit-field-status');
//             var $endDateField = $('#edit-field-date-range-0-end-value'); // End Date from Date Range field
//             var $projectEndDateField = $('#edit-field-project-documents-0-subform-field-date-0-end-value'); // End Date from Project Document field
//
//             // Exit early if any of the required fields are not found
//             if (!$statusField.length || !$endDateField.length || !$projectEndDateField.length) {
//                 return; // Prevents errors if the expected elements are missing
//             }
//
//             /**
//              * Function to toggle the visibility of the "End Date" fields
//              * based on the selected status.
//              */
//             function toggleEndDate() {
//                 var selectedValues = $statusField.find("option:selected").map(function () {
//                     return $(this).text().trim(); // Get the text value of selected options
//                 }).get();
//
//                 // If "Ongoing" is selected, hide the end date fields; otherwise, show them
//                 if (selectedValues.includes("Ongoing")) {
//                     $endDateField.closest('.form-item').hide();
//                     $projectEndDateField.closest('.form-item').hide();
//                 } else {
//                     $endDateField.closest('.form-item').show();
//                     $projectEndDateField.closest('.form-item').show();
//                 }
//             }
//
//             // Initial check on page load
//             toggleEndDate();
//
//             // Event listener to handle changes in the status field
//             $statusField.on('change', toggleEndDate);
//         }
//     };
// })(jQuery, Drupal);
