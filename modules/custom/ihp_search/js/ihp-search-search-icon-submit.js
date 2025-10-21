/*
  Functionality related to Individual Publication Search bar (Exposed search form).
 *  Attaches click handlers to both the sidebar’s magnifier icon and
 *  the page’s Search button. By default Views exposed filters on this form
 *  include parameters like `field_authors_target_id=All`, even when no filter
 *  is explicitly set.
 *
 * This function will fix :
      strip out any default (“All” or empty) fields and then fire the submit.
 */
(function ($, Drupal, once) {
  Drupal.behaviors.ihpSearchIconSubmit = {
    attach: function (context) {
      // Sidebar search icon.
      $('img.search-icon', context).each(function () {
        if (once('ihpSearchIcon', this).length) {
          $(this).on('click', function (e) {
            e.preventDefault();
            var $form = $(this).closest('form');
            cleanupDefaults($form);
            $form.submit();
          });
        }
      });

      // Page Search button.
      $(once('ihpSearchIcon', '#custom-search-button', context)).on('click', function () {
        const $form = $(this).closest('form');
        if ($form.length) {
          cleanupDefaults($form); // If you have a custom cleanup function
          $form.trigger('submit');
        } else {
          console.warn('No form found for search button.');
        }
      });

       /**
         * Remove any selects or text fields still at their default values.
         * Exposed filters by default adds e.g. `field_authors_target_id=All` to the querystring,
         * so we strip those out here to keep the URL clean.
       */
      function cleanupDefaults($form) {
        ['field_areas_target_id','field_topics_target_id','field_authors_target_id','keys'].forEach(function (name) {
          var $el = $form.find('[name="' + name + '"]');
          if ($el.length && ($el.val() === 'All' || $el.val().trim() === '')) {
            $el.removeAttr('name');
          }
        });
      }
    }
  };
})(jQuery, Drupal, once);
