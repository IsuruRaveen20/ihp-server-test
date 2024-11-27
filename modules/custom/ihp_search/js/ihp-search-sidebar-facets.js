//Facet Types item display as tags related JavaScript
(function (Drupal, $) {
  Drupal.behaviors.ihpSearchFacetToggle = {
    attach: function (context, settings) {
      // Preloader functionality
      function showPreloader() {
        if (!$('.preloader-mask').length) {
          $('body').append('<div class="preloader-mask"><div class="spinner"></div></div>');
        }
        $('.preloader-mask').addClass('active');
      }

      // Function to display all active facet tags from localStorage
      function displayFacetTagsFromStorage() {
        // Retrieve the array of clicked facets from localStorage
        const clickedFacets = JSON.parse(localStorage.getItem('clickedFacets')) || [];
        // console.log("Retrieved clicked facets from localStorage:", clickedFacets);

        // Clear existing tags in each facet's filters container
        document.querySelectorAll('.facets-widget .filters').forEach(container => {
          container.innerHTML = '';
        });

        // Loop through each clicked facet and display it in the correct container
        clickedFacets.forEach(function (facet) {
          const facetContainer = document.querySelector(`#facet-${facet.id} .filters`);
          // console.log(`Displaying tag for facet ID ${facet.id} in container:`, facetContainer);

          if (facetContainer) {
            const tag = document.createElement('span');
            tag.className = 'filter-tag';
            tag.innerHTML = `${facet.name} <span class="close-btn">x</span>`;
            facetContainer.appendChild(tag);
            // console.log("Added tag to container:", tag);

            // Add event listener to remove tag when close button is clicked
            tag.querySelector('.close-btn').addEventListener('click', function () {
              // console.log("Close button clicked for tag:", facet.name);

              // Remove the tag from localStorage
              const updatedFacets = clickedFacets.filter(
                item => !(item.name === facet.name && item.id === facet.id)
              );
              localStorage.setItem('clickedFacets', JSON.stringify(updatedFacets));
              // console.log("Updated clicked facets in localStorage after removal:", updatedFacets);

              // Simulate click on reset link for the specific facet item
              document.querySelectorAll(`#facet-${facet.id} .facet-item__value`).forEach(function (facetItem) {
                if (facetItem.textContent.trim() === facet.name) {
                  const resetLink = facetItem.closest('li').querySelector('a');
                  if (resetLink) {
                    showPreloader(); // Show preloader
                    resetLink.click();
                  }
                }
              });
            });
          }
        });
      }

      // Attach event listeners to facet items to store clicked facet names and IDs
      $(context)
        .find('.facet-item__value')
        .once('facetToggle')
        .each(function () {
          $(this).on('click', function () {
            const facetName = $(this).text().trim();
            const facetId = $(this).closest('.facets-widget').data('facet-id');
            // console.log(`Facet clicked: ${facetName} (ID: ${facetId})`);

            // Retrieve existing clicked facets or create a new array
            const clickedFacets = JSON.parse(localStorage.getItem('clickedFacets')) || [];
            // console.log("Current clicked facets before update:", clickedFacets);

            // Check if the facet item is already in localStorage
            if (!clickedFacets.some(item => item.name === facetName && item.id === facetId)) {
              clickedFacets.push({name: facetName, id: facetId});
              localStorage.setItem('clickedFacets', JSON.stringify(clickedFacets));
              // console.log("Stored updated clicked facets in localStorage:", clickedFacets);
            } else {
              // console.log(`Facet ${facetName} (ID: ${facetId}) is already stored.`);
            }

            // Show preloader before triggering facet change
            showPreloader();

            displayFacetTagsFromStorage();
          });
        });

      // Initial call to display tags on page load
      displayFacetTagsFromStorage();
    }
  };
})(Drupal, jQuery);
