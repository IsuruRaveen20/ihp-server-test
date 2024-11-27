// JavaScript for Main Search results facet tags with preloader functionality.
(function (Drupal, $) {
  Drupal.behaviors.ihpSearchMainTags = {
    attach: function (context, settings) {
      // Function to show the preloader overlay
      function showPreloader() {
        if (!$('.preloader-mask').length) {
          $('body').append('<div class="preloader-mask"><div class="spinner"></div></div>');
        }
        $('.preloader-mask').addClass('active');
      }

      // Function to display main facet tags
      function displayMainTags() {
        // Retrieve the array of clicked facets from localStorage
        const clickedFacets = JSON.parse(localStorage.getItem('clickedFacets')) || [];

        // Find the main tags container in the publication search view
        const mainTagsContainer = document.querySelector('.publication-search-view-col .results-filters .filters');

        // Clear existing tags
        if (mainTagsContainer) {
          mainTagsContainer.innerHTML = '';
        }

        // Loop through each clicked facet and display it as a tag in the container
        clickedFacets.forEach(function (facet) {
          const mainTag = document.createElement('span');
          mainTag.className = 'filter-tag'; // Class for styling the tags.
          // Capitalize the first letter of facet ID
          const capitalizedId = facet.id.charAt(0).toUpperCase() + facet.id.slice(1);

          // Display the facet name with a close button
          mainTag.innerHTML = `${capitalizedId}: ${facet.name} <span class="close-btn">x</span>`;
          mainTagsContainer.appendChild(mainTag);

          // Add event listener to remove the tag when the close button is clicked
          mainTag.querySelector('.close-btn').addEventListener('click', function () {
            removeFacetAndRefresh(facet); // Remove the facet and refresh the tags
          });
        });
      }

      // Function to remove a facet from localStorage and update the page
      function removeFacetAndRefresh(facet) {
        // Remove the clicked facet from localStorage
        const clickedFacets = JSON.parse(localStorage.getItem('clickedFacets')) || [];
        const updatedFacets = clickedFacets.filter(item => !(item.name === facet.name && item.id === facet.id));
        localStorage.setItem('clickedFacets', JSON.stringify(updatedFacets));

        // Trigger the facet removal behavior on the page
        triggerFacetRemoval(facet);

        // Refresh the displayed tags
        displayMainTags();
      }

      // Function to trigger facet removal in the interface and update the URL
      function triggerFacetRemoval(facet) {
        // Find the specific facet item in the sidebar by matching the facet ID and name
        document.querySelectorAll(`[data-facet-id="${facet.id}"] .facet-item__value`).forEach(function (facetItem) {
          if (facetItem.textContent.trim() === facet.name) {
            const resetLink = facetItem.closest('li').querySelector('a');
            if (resetLink) {
              showPreloader(); // Show the preloader before triggering the facet change
              resetLink.click();
            }
          }
        });
      }

      // Initial call to display tags on page load
      displayMainTags();
    }
  };
})(Drupal, jQuery);
