(function ($, Drupal) {
  Drupal.behaviors.projectSlider = {
    attach: function (context, settings) {
      $('.slider-container', context).once('project-slider').slick({
        dots: true,            // Display navigation dots at the bottom.
        infinite: true,        // Enable infinite looping of slides.
        autoplay: true,        // Enable autoplay.
        autoplaySpeed: 2000,   // Time between slides in milliseconds (2 seconds).
        speed: 500,            // Transition speed in milliseconds.
        slidesToShow: 1,       // Show one slide at a time.
        slidesToScroll: 1,     // Scroll one slide at a time.
        arrows: true,          // Display navigation arrows.
        responsive: [
          {
            breakpoint: 1024,
            settings: {
              slidesToShow: 1,
              slidesToScroll: 1,
            },
          },
          {
            breakpoint: 600,
            settings: {
              slidesToShow: 1,
              slidesToScroll: 1,
            },
          },
        ],
      });
    },
  };
})(jQuery, Drupal);
