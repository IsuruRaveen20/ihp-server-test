(function ($, Drupal, drupalSettings) {
  $(document).ready(function () {
    let slideIndex = 1;
    let slideInterval;

    function showSlides(n) {
      let slides = $(".mySlides");
      let dots = $(".dot");

      if (n > slides.length) {
        slideIndex = 1;
      }
      if (n < 1) {
        slideIndex = slides.length;
      }

      // Hide all slides and remove active class from dots
      slides.each(function () {
        $(this).css("display", "none");
      });
      dots.each(function () {
        $(this).removeClass("active");
      });

      // Display the current slide and set the active dot
      $(slides[slideIndex - 1]).css("display", "block");
      $(dots[slideIndex - 1]).addClass("active");
    }

    function nextSlide() {
      slideIndex++;
      showSlides(slideIndex);
    }

    function createDots() {
      let slides = $(".mySlides");
      let controlContainer = $(".slider_control");
      controlContainer.empty();

      // Dynamically create dots for each slide
      slides.each(function (index) {
        let dot = $("<span>")
            .addClass("dot")
            .attr("onclick", `currentSlide(${index + 1})`);
        controlContainer.append(dot);
      });
    }

    window.currentSlide = function (n) {
      slideIndex = n;
      showSlides(n);
      resetAutoSlide(); // Reset the timer when a manual change occurs
    };

    function startAutoSlide() {
      slideInterval = setInterval(nextSlide, 3000); // Slide changes every 3 seconds
    }

    function resetAutoSlide() {
      clearInterval(slideInterval);
      startAutoSlide(); // Restart the auto-slide timer
    }

    // Initialize the slideshow
    createDots();
    showSlides(slideIndex);
    startAutoSlide();
  });
})(jQuery, Drupal, drupalSettings);
