/**
 * @file
 * Automatically hides / shows (and clears) the “End date” element
 * on the Project node form     — only when Status = “Ongoing”.
 *
 * Behaviour summary
 * -----------------
 *  • When the editor selects “Ongoing”:
 *      – Hide the End-date wrapper so the field disappears from the form UI
 *      – Clear any pre-filled value so server-side validation passes
 *  • When the editor selects *anything else* (e.g. “Completed”):
 *      – Show the End-date field again (editors can now fill it in)
 *
 * This script is attached via the ihp_hide_end_date_when_ongoing library
 * in our custom module.
 */

(function ($, Drupal) {
  Drupal.behaviors.ihpHideEndDate = {
    /**
     * Called automatically by Drupal every time a form is rendered
     * or AJAX-refreshed.
     */
    attach: function (context, settings) {
      // Grab the Status <select> and End-date <input> inside this context.
      var $statusField   = $('#edit-field-status', context);
      var $endDateField  = $('#edit-field-date-range-0-end-value', context);
      var $endWrapper    = $endDateField.closest('.form-item'); // wrapper div

      // Bail out if we can’t find the fields (e.g. wrong form).
      if (!$statusField.length || !$endDateField.length) {
        return;
      }

      /**
       * Show / hide logic executed:
       *  • once on page load
       *  • every time the Status select changes
       */
      function toggleEndDate() {
        var selectedText = $statusField
          .find('option:selected')
          .text()
          .trim(); // e.g. “Ongoing” / “Completed”

        if (selectedText === 'Ongoing') {
          // Clear any default End value so validation will pass.
          $endDateField.val('');
          // Hide the whole End-date form item.
          $endWrapper.hide();
        } else {
          // Any status other than “Ongoing” → show the End-date field again.
          $endWrapper.show();
        }
      }

      // Initialise visibility on first load.
      toggleEndDate();
      // Re-run whenever the editor changes Status.
      $statusField.on('change', toggleEndDate);
    }
  };
})(jQuery, Drupal);
