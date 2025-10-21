/**
 * @file
 * Remove empty/“All” filters and unify the
 * Search‐field name to `keyword` on both click & submit.
 * Cleans exposed filters and search keyword.
 *
 * Cleans up both the Publications search sidebar form and search button:
 * By default, Drupal Exposed Filters will include default filters like
 * `field_areas_target_id=All`, `field_topics_target_id=All`,
 * and `field_authors_target_id=All` in the query string even when the
 * user hasn't selected anything, and will use `keys` for the keyword.
 * This script:
 *   1. Hooks both the form's submit event (Enter key) and
 *      the custom magnifier button click,
 *   2. Removes any filter fields still at their default (“All”) values,
 *   3. Strips out an empty search box (no `keyword` parameter),
 *   4. Normalizes the text input name to `keyword` so both Enter and click
 *      produce `?keyword=…` instead of `?keys=…`,
 *   5. Lets the cleaned form submit normally with only actual selections.
 */
(function ($, Drupal, once) {
  Drupal.behaviors.ihpSearchCleanup = {
    attach: function (context) {
      const formSelector = 'form[id^="views-exposed-form-publications-individual-page-search-sidebar-page-1"]';

      // 1) Handle form submission (Enter key)
      once('ihpSearchCleanup', formSelector, context).forEach(function (el) {
        $(el).on('submit', function () {
          cleanup($(this));
        });
      });

      // 2) Handle search icon (magnifier) click
      once('ihpSearchButton', '#custom-search-button', context).forEach(function (el) {
        $(el).on('click', function (e) {
          e.preventDefault();
          const $form = $(this).closest('form');
          cleanup($form);
          $form.submit();
        });
      });

      /**
       * Cleanup default filters and keyword input.
       * @param {jQuery} $form
       */
      function cleanup($form) {
        // Normalize or remove the keyword field
        $form.find('input[type="text"]').each(function () {
          const $input = $(this);
          const val = $input.val().trim();

          if ($input.attr('name') === 'keys' || $input.attr('name') === 'keyword') {
            if (val === '') {
              $input.removeAttr('name');
            } else {
              $input.attr('name', 'keyword');
            }
          }
        });

        // Remove filters that are still "All"
        ['field_areas_target_id','field_topics_target_id','field_authors_target_id']
          .forEach(function (nm) {
            const $select = $form.find('[name="' + nm + '"]');
            if ($select.length && $select.val() === 'All') {
              $select.removeAttr('name');
            }
          });
      }
    }
  };
})(jQuery, Drupal, once);
