(function ($, Drupal, drupalSettings) {

  $(document).ready(function () {
    let slideIndex = 0;
    showSlides();
    console.log("Slider Working!");

    window.currentSlide = function(n) {
      showSlides((slideIndex = n));
    }

    function showSlides() {
      let i;
      let slides = $(".mySlides");
      let dots = $(".dots");
      //hide all slides
      if (slides.each(function () {
        $(this).css("display", "none");
      }));

      slideIndex++;
      if (slideIndex > slides.length) {
        slideIndex = 1;
      }

      //Remove active class form all dots
      dots.each(function () {
        $(this).removeClass("active");
      });

      $(slides[slideIndex - 1]).css("display", "block");
      $(dots[slideIndex -1 ]).addClass("active");

      setTimeout(showSlides, 2000); // Change image every 2 seconds
    }
  });
})(jQuery, Drupal, drupalSettings);
