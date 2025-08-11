(function ($, Drupal) {
  Drupal.behaviors.customSlider = {
    attach: function (context, settings) {
      // Select all sliders on the page
      document.querySelectorAll('.slider.organization').forEach((slider) => {
        const slidesContainer = slider.querySelector('.slides');
        const slides = slidesContainer.children;
        let index = 0;

        const prevButton = slider.querySelector('.prev-slide');
        const nextButton = slider.querySelector('.next-slide');

        // Function to update slide visibility
        function updateSlides() {
          for (let i = 0; i < slides.length; i++) {
            slides[i].style.display = "none"; // Hide all slides
          }
          slides[index].style.display = "block"; // Show the current slide
        }

        // Next Slide
        nextButton.addEventListener("click", function () {
          index = (index + 1) % slides.length;
          updateSlides();
        });

        // Previous Slide
        prevButton.addEventListener("click", function () {
          index = (index - 1 + slides.length) % slides.length;
          updateSlides();
        });

        // Initialize the slider
        updateSlides();
      });
    }
  };
})(jQuery, Drupal);




