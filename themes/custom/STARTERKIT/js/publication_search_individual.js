document.addEventListener("DOMContentLoaded", function () {
  const searchForm = document.querySelector("#views-exposed-form-publications-individual-page-search-sidebar-page-1");
  const searchInput = document.querySelector("#edit-keys");
  const researchArea = document.querySelector("#edit-field-areas-target-id");
  const topic = document.querySelector("#edit-field-topics-target-id");
  const author = document.querySelector("#edit-field-authors-target-id");

  async function getTermName(termId) {
    let response = await fetch(`/ihp_search/get_term_name/${termId}`);
    let data = await response.json();
    return data.term_name || termId; // Default to ID if name isn't found
  }

  if (searchForm) {
    searchForm.addEventListener("submit", async function (event) {
      event.preventDefault();

      let queryParams = [];

      // Capture search keyword
      if (searchInput && searchInput.value.trim() !== "") {
        queryParams.push(`keyword=${encodeURIComponent(searchInput.value.trim())}`);
      }

      // Capture Taxonomy Filters (Convert IDs to Names)
      if (researchArea && researchArea.value !== "All") {
        let termName = await getTermName(researchArea.value);
        queryParams.push(`f%5B0%5D=areas%3A${encodeURIComponent(termName)}`);
      }

      if (topic && topic.value !== "All") {
        let termName = await getTermName(topic.value);
        queryParams.push(`f%5B0%5D=topics%3A${encodeURIComponent(termName)}`);
      }

      if (author && author.value !== "All") {
        let termName = await getTermName(author.value);
        queryParams.push(`f%5B0%5D=authors%3A${encodeURIComponent(termName)}`);
      }

      // Construct the search URL
      let searchUrl = "/publications/search";
      if (queryParams.length > 0) {
        searchUrl += "?" + queryParams.join("&");
      }

      // Redirect to search results
      window.location.href = searchUrl;
    });
  }
});
