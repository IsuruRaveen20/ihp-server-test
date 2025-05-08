(function (Drupal, $) {
  Drupal.behaviors.ihpSearchMainTags = {
    attach: function (context, settings) {
      const cookieName = 'facetTags'; // Unified shared cookie name.

      // Preloader functionality.
      function showPreloader() {
        if (!$('.preloader-mask').length) {
          $('body').append('<div class="preloader-mask"><div class="spinner"></div></div>');
        }
        $('.preloader-mask').addClass('active');
      }
      function hidePreloader() {
        $('.preloader-mask').removeClass('active');
      }

      // Cookie helper functions.
      function setCookie(name, value, days) {
        const expires = new Date(Date.now() + days * 864e5).toUTCString();
        document.cookie = `${name}=${encodeURIComponent(value)}; expires=${expires}; path=/`;
      }

      // Get the cookie.
      function getCookie(name) {
        const match = document.cookie.match(new RegExp(`(^| )${name}=([^;]+)`));
        return match ? decodeURIComponent(match[2]) : null;
      }

      // Get facets.
      function getFacets() {
        return JSON.parse(getCookie(cookieName) || '[]');
      }

      // Save facets.
      function saveFacets(facets) {
        setCookie(cookieName, JSON.stringify(facets), 1);
      }

      // Display tags in the overall results area (if any).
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

      // Display tags in each facet widget dynamically by reading the alias.
      function displayFacetTagsFromCookies() {
        showPreloader();
        const clickedFacets = getFacets();

        // Clear existing tags in each facet widget's filters container.
        document.querySelectorAll('.facets-widget .filters').forEach(container => {
          container.innerHTML = '';
        });

        clickedFacets.forEach(facet => {
          // Split the facet string (e.g. "tags:CCI" becomes alias "tags" and value "CCI").
          const [facetAlias, facetValue] = facet.name.split(':');

          // Dynamically find the widget that contains a <ul> with data-drupal-facet-alias equal to facetAlias.
          const widget = Array.from(document.querySelectorAll('.facets-widget')).find(widget => {
            const ul = widget.querySelector('ul[data-drupal-facet-alias]');
            return ul && ul.getAttribute('data-drupal-facet-alias') === facetAlias;
          });

          if (widget) {
            const facetContainer = widget.querySelector('.filters');
            if (facetContainer) {
              // Create a tag using just the facet value.
              const tag = createFacetTag({ id: facet.id, name: facetValue });
              facetContainer.appendChild(tag);
            } else {
            }
          } else {
          }
        });
        hidePreloader();
      }

      // Create a facet tag element with a close button.
      // function createFacetTag(facet) {
      //   showPreloader();
      //   const tag = document.createElement('span');
      //   tag.className = 'filter-tag';
      //   // Capitalize first letter of the facet value.
      //   const displayText = facet.name.charAt(0).toUpperCase() + facet.name.slice(1);
      //   tag.innerHTML = `${displayText} <span class="close-btn">x</span>`;
      //   tag.querySelector('.close-btn').addEventListener('click', () => {
      //     removeFacet(facet);
      //   });
      //   return tag;
      // }

      function createFacetTag(facet) {
        showPreloader();

        // 1) Build the displayText by stripping underscores and title-casing.
        const rawText = facet.name.replace(/_/g, ' ');
        const displayText = rawText.replace(/\b\w/g, l => l.toUpperCase());

        // 2) Render the tag
        const tag = document.createElement('span');
        tag.className = 'filter-tag';
        tag.innerHTML = `${displayText} <span class="close-btn">x</span>`;

        // 3) Wire up the “remove” button
        tag.querySelector('.close-btn').addEventListener('click', () => {
          removeFacet(facet);
        });

        return tag;
      }

      // Remove a facet: update URL, cookies, and reload.
      function removeFacet(facet) {
        try {
          const url = new URL(window.location.href);
          // Adjust deletion logic if facets are stored as f[] parameters.
          url.searchParams.delete(facet.id);
          showPreloader();
          history.pushState({}, '', url);
          syncFacetsWithURL();
          window.location.reload();
        } catch (error) {
          hidePreloader();
        }
      }

      // Synchronize facets from the URL, update cookies, and refresh tags.
      function syncFacetsWithURL() {
        const urlParams = new URLSearchParams(window.location.search);
        const activeFacets = [];
        urlParams.forEach((value, key) => {
          // Skip only the pagination parameter
          if (key === 'page' || key === 'keyword') {
            return;
          }
          activeFacets.push({ id: key, name: value });
        });
        showPreloader();
        saveFacets(activeFacets);
        displayTags();
        displayFacetTagsFromCookies();
      }

      // Bind click events for facet sidebar items.
      function setupSidebarFacetClick() {
        document.querySelectorAll('.facets-widget .facet-item').forEach(item => {
          item.addEventListener('click', function () {
            showPreloader();
            setTimeout(() => {
              syncFacetsWithURL();
            }, 0);
          });
        });
      }

      // Initial load.
      showPreloader();
      syncFacetsWithURL();
      setupSidebarFacetClick();
      hidePreloader();
      window.addEventListener('popstate', syncFacetsWithURL);
    }
  };
})(Drupal, jQuery);
