/**
 * Defines a Drupal behavior for the navbar search.
 */
(function (Drupal, once) {
  Drupal.behaviors.ihpNavbarSearch = {
    attach: function (context) {
      once('ihp-navbar-search', '.main-search-container', context).forEach(function (form) {
        var $form = form;
        var $input = form.querySelector('.main-search-input');
        // Ensure pressing Enter or clicking icon submits cleanly.
        $form.addEventListener('submit', function (e) {
          e.preventDefault();
          var kw = $input.value.trim();
          if (kw) {
            window.location.href = '/search?keyword=' + encodeURIComponent(kw);
          }
        });
      });
    }
  };
})(Drupal, once);
