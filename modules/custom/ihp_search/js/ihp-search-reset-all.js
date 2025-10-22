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

      // Helper to get facets from URL parameters (Drupal 10 compatible).
      function getFacets() {
        const urlParams = new URLSearchParams(window.location.search);
        const activeFacets = [];
        urlParams.forEach((value, key) => {
          // Check for facet parameters (f[0], f[1], etc.)
          if (key.startsWith('f[') && key.endsWith(']')) {
            activeFacets.push({ id: key, name: value });
          }
          // Also check for other search parameters that should trigger reset
          else if (key === 'keyword' || key === 'keys') {
            // Only include keyword parameters if they have actual values
            if (value && value.trim() !== '') {
              activeFacets.push({ id: key, name: value });
            }
          }
          else if (key.startsWith('field_') || 
                   key === 'sort_by' || key === 'sort_order') {
            activeFacets.push({ id: key, name: value });
          }
        });
        return activeFacets;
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
      // Convert jQuery object to native DOM element for Drupal 10's once API
      const resetButtonElement = context.querySelector('#reset-all-facets');
      if (resetButtonElement) {
        const elements = once('reset-facet', resetButtonElement);
        elements.forEach(function(element) {
          $(element).on('click', function () {
            showPreloader();
            
            // Clear any facet-related cookies
            document.cookie = `${cookieName}=[]; path=/; max-age=0`;
            
            // Get the base URL without any parameters
            const baseUrl = window.location.protocol + '//' + window.location.host + window.location.pathname;
            
            // Redirect to the clean base URL
            setTimeout(() => {
              window.location.href = baseUrl;
            }, 500);
          });
        });
      }

      toggleResetCard();
    }
  };
})(Drupal, jQuery, once);
