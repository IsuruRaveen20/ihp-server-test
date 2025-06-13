/**
 * @file
 * Remove empty/“All” filters and unify the
 * search‐field name to `keyword` on both click & submit.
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
(function ($, Drupal) {
  Drupal.behaviors.ihpSearchCleanup = {
    attach: function (context) {
      // Target the Publications sidebar form by its ID prefix
      var formSelector = 'form[id^="views-exposed-form-publications-individual-page-search-sidebar-page-1"]';

      // 1) On actual form submit (enter‐key etc):
      $(context).find(formSelector)
        .once('ihpSearchCleanup')
        .on('submit', function () {
          var $form = $(this);
          cleanup($form);
          // Let the browser submit the form after cleanup
          // allow submit to proceed
        });

      // 2) On magnifier button click – clean up then submit
      $(context).find('#custom-search-button')
        .once('ihpSearchButton')
        .on('click', function (e) {
          e.preventDefault();
          var $form = $(this).closest('form');
          cleanup($form);
          $form.submit();
        });

      // shared cleanup function
      /**
       * Remove default filters and normalize keyword field.
       * @param {jQuery} $form
       */
      function cleanup($form) {
        // -- keyword field: if blank, remove it; else force name to "keyword"
        $form.find('input[type="text"]').each(function () {
          var $in = $(this);
          var val = $in.val().trim();

          // Only process the exposed search field (keys or keyword)
          if ($in.attr('name') === 'keys' || $in.attr('name') === 'keyword') {
            if (val === '') {
              // No value: remove the name so no parameter is sent
              $in.removeAttr('name');
            }
            else {
              // Has value: ensure it is sent as `keyword`
              $in.attr('name', 'keyword');
            }
          }
        });

        // Remove any selects still at the default "All"
        ['field_areas_target_id','field_topics_target_id','field_authors_target_id']
          .forEach(function (nm) {
            var $sel = $form.find('[name="' + nm + '"]');
            if ($sel.length && $sel.val() === 'All') {
              $sel.removeAttr('name');
            }
          });
      }
    }
  };
})(jQuery, Drupal);

