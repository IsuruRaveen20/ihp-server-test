//Click event for the search button.
document.addEventListener("DOMContentLoaded", function () {
  var searchButton = document.getElementById("custom-search-button");
  var form = document.getElementById("views-exposed-form-publications-individual-page-search-sidebar-page-1");

  if (form) {
    form.addEventListener("submit", function (e) {
      e.preventDefault(); // Stop normal submission

      // Collect values
      var keyword = form.querySelector('input[name="keyword"]')?.value.trim();
      var area = form.querySelector('select[name="area"]')?.value;
      var topic = form.querySelector('select[name="topic"]')?.value;
      var authors = form.querySelector('select[name="authors"]')?.value;

      // Build URL
      var base = form.getAttribute('action') || window.location.pathname;
      var params = new URLSearchParams();

      if (keyword) params.set("keyword", keyword);
      if (area && area !== "All") params.set("area", area);
      if (topic && topic !== "All") params.set("topic", topic);
      if (authors && authors !== "All") params.set("authors", authors);

      var newUrl = base + (params.toString() ? "?" + params.toString() : "");
      window.location.href = newUrl;
    });
  }

  if (searchButton) {
    searchButton.addEventListener("click", function () {
      if (form) {
        form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
      }
    });
  }
});

// Previous code

// document.addEventListener("DOMContentLoaded", function () {
//   var searchButton = document.getElementById("custom-search-button");
//   if (searchButton) {
//     searchButton.addEventListener("click", function () {
//       // Find the closest form and submit it.
//       var form = searchButton.closest("form");
//       if (form) {
//         form.submit();
//       }
//     });
//   }
// });
