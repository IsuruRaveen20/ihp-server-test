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

      // Display tags in results area
      function displayTags() {
        const facets = getFacets();

        const container = document.querySelector('.results-filters .filters');
        if (container) {
          container.innerHTML = '';
          facets.forEach(facet => {
            const tag = createFacetTag(facet);
            container.appendChild(tag);
          });
        }
      }

      // Display tags in sidebar
      function displayFacetTagsFromCookies() {
        showPreloader(); // Start preloader before operation
        const clickedFacets = getFacets();
        console.log("Clicked facets from cookie:", clickedFacets);

        // Clear existing tags in each facet's filters container
        document.querySelectorAll('.facets-widget .filters').forEach(container => {
          container.innerHTML = '';
        });

        // Display each tag in the correct container
        clickedFacets.forEach(facet => {
          console.log(`Processing facet: ${facet.name}, ID: ${facet.id}`);

          // Extract the facet type (e.g., 'authors', 'topics') from the name
          const [facetType, facetValue] = facet.name.split(':'); // Split 'authors:H.S.H Fonseka'
          const facetContainer = document.querySelector(
            `.facets-widget[data-facet-id="${facetType}"] .filters`
          );

          console.log("Matching container:", facetContainer);

          if (facetContainer) {
            const tag = createFacetTag({ id: facet.id, name: facetValue });
            facetContainer.appendChild(tag);
            console.log(`Tag appended to container for facet type: ${facetType}`);
          } else {
            console.warn(`No container found for facet type: ${facetType}`);
          }
          hidePreloader();
        });
      }

      // Create a facet tag element with remove functionality
      function createFacetTag(facet) {
        showPreloader();
        const tag = document.createElement('span');
        tag.className = 'filter-tag';
        const capitalizeName = facet.name.charAt(0).toUpperCase() + facet.name.slice(1);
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
          // Exclude the 'keyword' parameter (or any other parameter you don't want as a tag)
          if (key !== 'keyword') {
            activeFacets.push({ id: key, name: value });
          }
        });

        showPreloader();
        saveFacets(activeFacets);
        displayTags();
        displayFacetTagsFromCookies();
      }

      // Sidebar facet click handling
      function setupSidebarFacetClick() {
        document.querySelectorAll('.facets-widget .facet-item').forEach(item => {
          item.addEventListener('click', function () {
            showPreloader(); // Show preloader on click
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
