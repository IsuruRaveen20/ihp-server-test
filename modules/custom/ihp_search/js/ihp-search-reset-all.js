(function (Drupal, $, once) {
  Drupal.behaviors.ihpSearchResetAll = {
    attach(context, settings) {
      const resetCard = $('#facet-reset-card', context);
      const resetButton = $('#reset-all-facets', context);
      const cookieName = 'facetTags';

      // Show the preloader.
      function showPreloader() {
        if (!$('.preloader-mask').length) {
          $('body').append('<div class="preloader-mask"><div class="spinner"></div></div>');
        }
        $('.preloader-mask').addClass('active');
      }

      // Helper to get facets from cookies.
      function getFacets() {
        const match = document.cookie.match(new RegExp(`(^| )${cookieName}=([^;]+)`));
        return JSON.parse(match ? decodeURIComponent(match[2]) : '[]');
      }

      // Show or hide the card and button based on selected facets.
      function toggleResetCard() {
        const facets = getFacets();
        if (facets.length > 0) {
          resetCard.addClass('active');
          resetButton.show();
        } else {
          resetCard.removeClass('active');
          resetButton.hide();
        }
      }

      // Attach the Reset All functionality.
      for (const element of once('reset-facet', resetButton)) {
        $(element).on('click', function () {
          showPreloader();
          document.cookie = `${cookieName}=[]; path=/; max-age=0`;
          const url = new URL(window.location.href);
          url.search = '';
          history.pushState({}, '', url);
          setTimeout(() => {
            window.location.reload();
          }, 500);
        });
      }

      toggleResetCard();
    }
  };
})(Drupal, jQuery, once);
