//Click event for the search button.
document.addEventListener("DOMContentLoaded", function () {
  var searchButton = document.getElementById("custom-search-button");
  if (searchButton) {
    searchButton.addEventListener("click", function () {
      // Find the closest form and submit it.
      var form = searchButton.closest("form");
      if (form) {
        form.submit();
      }
    });
  }
});
