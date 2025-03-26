(function (Drupal, $) {
  Drupal.behaviors.ihpSearchMainTags = {
    attach: function (context, settings) {
      const cookieName = 'facetTags'; // Unified shared cookie name

      // Preloader functionality
      function showPreloader() {
        if (!$('.preloader-mask').length) {
          $('body').append('<div class="preloader-mask"><div class="spinner"></div></div>');
        }
        $('.preloader-mask').addClass('active');
      }

      function hidePreloader() {
        $('.preloader-mask').removeClass('active');
      }

      // Cookie Helpers
      function setCookie(name, value, days) {
        const expires = new Date(Date.now() + days * 864e5).toUTCString();
        document.cookie = `${name}=${encodeURIComponent(value)}; expires=${expires}; path=/`;
      }

      function getCookie(name) {
        const match = document.cookie.match(new RegExp(`(^| )${name}=([^;]+)`));
        return match ? decodeURIComponent(match[2]) : null;
      }

      function getFacets() {
        return JSON.parse(getCookie(cookieName) || '[]');
      }

      function saveFacets(facets) {
        setCookie(cookieName, JSON.stringify(facets), 1);
      }

      // Display tags in results area with `data-id` injection
      function displayTags() {
        const facets = getFacets();

        facets.forEach(facet => {
          // Locate the facet container using data-facet-id
          const container = document.querySelector(`.facets-widget[data-facet-id="${facet.name}"] .filters`);

          console.log("Container for", facet.name, container);

          if (container) {
            // Clear existing tags for this specific facet
            container.innerHTML = '';

            // Create and append facet tag
            const tag = createFacetTag(facet);
            container.appendChild(tag);

            console.log(`Injected tag "${facet.name}" into .filters for facet: ${facet.name}`);
          } else {
            console.error(`No container found for facet: ${facet.name}`);
          }
        });
      }

      // Create a facet tag element with remove functionality
      function createFacetTag(facet) {
        showPreloader();
        const tag = document.createElement('span');
        tag.className = 'filter-tag';
        const capitalizeName = facet.name.charAt(0).toUpperCase() + facet.name.slice(1);
        console.log("Capitalize Name",capitalizeName);
        tag.innerHTML = `${capitalizeName} <span class="close-btn">x</span>`;

        tag.querySelector('.close-btn').addEventListener('click', () => {
          removeFacet(facet);
        });
        return tag;
      }

      // Remove a facet, update cookies, URL, and reload both sections
      function removeFacet(facet) {
        try {
          const url = new URL(window.location.href);
          url.searchParams.delete(facet.id);

          showPreloader();

          // Update the browser's URL
          history.pushState({}, '', url);

          // Synchronize facets and update the displayed tags
          syncFacetsWithURL();

          // Reload the page to reflect updated search results
          window.location.reload();
        } catch (error) {
          console.error('Error removing facet:', error);
          hidePreloader();
        }
      }

      // Synchronize facets with URL and display tags
      function syncFacetsWithURL() {
        const urlParams = new URLSearchParams(window.location.search);
        const activeFacets = [];

        urlParams.forEach((value, key) => {
          // Exclude unwanted parameters like 'keyword'
          if (key !== 'keyword') {
            activeFacets.push({ id: key, name: value });
          }
        });

        saveFacets(activeFacets); // Save facets in cookies
        displayTags(); // Update displayed tags
      }

      // Sidebar facet click handling
      function setupSidebarFacetClick() {
        document.querySelectorAll('.facet-item .a[data-drupal-facet-widget-element-class="facets-link"]').forEach(item => {
          item.addEventListener('click', function (event) {
            event.preventDefault();
            const facetItem = event.target.closest('.facet-item');
            const facetLink = facetItem.querySelector('a[data-drupal-facet-item-id]');
            console.log("FacetTtem",facetItem);
            if (facetLink) {
              const facetId = facetLink.getAttribute('data-drupal-facet-item-id');

              // Traverse to the grandparent and find `.filters`
              const grandParent = facetItem.closest('.facets-widget');
              const filtersContainer = grandParent.querySelector('.filters');

              if (filtersContainer) {
                filtersContainer.setAttribute('data-id', facetId);
                console.log(`Added data-id "${facetId}" to .filters container`);
              }
            }

            showPreloader();
            setTimeout(() => {
              syncFacetsWithURL();
            }, 0);
          });
        });
      }

      // Initial load
      showPreloader();
      syncFacetsWithURL();
      setupSidebarFacetClick();
      hidePreloader();

      // Handle browser navigation
      window.addEventListener('popstate', syncFacetsWithURL);
    }
  };
})(Drupal, jQuery);
