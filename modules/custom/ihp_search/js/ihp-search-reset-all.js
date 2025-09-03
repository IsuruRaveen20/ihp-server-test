(function (Drupal, $) {
  Drupal.behaviors.ihpSearchResetAll = {
    attach: function (context, settings) {
      // Get all reset cards and buttons
      const resetCards = $('.facet-reset-card');
      const resetButtons = $('#reset-all-facets');
      
      // If multiple reset buttons exist, hide all but the first
      if (resetButtons.length > 1) {
        resetButtons.not(':first').hide();
        resetCards.not(':first').hide();
      }
      
      // Use only the first reset card and button
      const resetCard = resetCards.first();
      const resetButton = resetButtons.first();
      const cookieName = 'facetTags';

      // Show the preloader.
      function showPreloader() {
        if (!$('.preloader-mask').length) {
          $('body').append('<div class="preloader-mask"><div class="spinner"></div></div>');
        }
        $('.preloader-mask').addClass('active');
      }

      // Hide the preloader.
      function hidePreloader() {
        $('.preloader-mask').removeClass('active');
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

      // Attach the Reset All functionality only to the first button
      resetButton.once('reset-facet').on('click', function () {
        showPreloader(); // Show preloader before resetting
        document.cookie = `${cookieName}=[]; path=/; max-age=0`; // Clear cookie.
        const url = new URL(window.location.href);
        url.search = ''; // Remove URL params
        history.pushState({}, '', url); // Update the browser URL.

        // Simulate a slight delay for better UX before reloading.
        setTimeout(() => {
          window.location.reload(); // Reload the page.
        }, 500); // Adjust delay as needed.
      });

      // Initial toggle check.
      toggleResetCard();
    }
  };
})(Drupal, jQuery);
