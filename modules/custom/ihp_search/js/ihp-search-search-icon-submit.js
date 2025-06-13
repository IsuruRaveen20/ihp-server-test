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

(function ($, Drupal) {
  Drupal.behaviors.ihpSearchIconSubmit = {
    attach: function (context) {
      // 1) The magnifier <img> in the **sidebar block**.
      $(context)
        .find('img.search-icon')
        .once('ihpSearchIcon')
        .on('click', function (e) {
          e.preventDefault();
          var $form = $(this).closest('form');
          cleanupDefaults($form);
          $form.submit();
        });

      // 2) The “Search” button in the **page display** (results page).
      $(context)
        .find('input.apply-button[type="submit"]')
        .once('ihpSearchIcon')
        .on('click', function () {
          var $form = $(this).closest('form');
          cleanupDefaults($form);
          // no need to call .submit() here—the click will already do it.
        });

      /**
       * Remove any selects or text fields still at their default values.
       * Exposed filters by default adds e.g. `field_authors_target_id=All` to the querystring,
       * so we strip those out here to keep the URL clean.
       */
      function cleanupDefaults($form) {
        ['field_areas_target_id','field_topics_target_id','field_authors_target_id','keys']
          .forEach(function(name) {
            var $el = $form.find('[name="' + name + '"]');
            if ($el.length && ($el.val() === 'All' || $el.val().trim() === '')) {
              $el.removeAttr('name');
            }
          });
      }
    }
  };
})(jQuery, Drupal);

// Previous Code.
// document.addEventListener("DOMContentLoaded", function () {
//   var searchButton = document.getElementById("custom-search-button");
//   if (searchButton) {
//     searchButton.addEventListener("click", function () {
//       // Find the closest form and submit it.
//       var form = searchButton.closest("form");
//       if (form) {
//         form.submit();
//       }
//     });
//   }
// });
