(function ($, Drupal) {
  Drupal.behaviors.slickSlider = {
    attach: function (context, settings) {
      $('.slideshow-container', context).once('slickSlider').slick({
        dots: true, // Show dots for navigation
        infinite: true, // Enable infinite scrolling
        speed: 300, // Transition speed in milliseconds
        slidesToShow: 1, // Number of slides to show
        slidesToScroll: 1, // Number of slides to scroll at once
        autoplay: true, // Enable autoplay
        autoplaySpeed: 2000, // Set timeout to 2 seconds (2000ms)
        arrows: true, // Enable previous and next arrows
        // prevArrow: '<button class="slick-prev custom-prev">&lt;</button>',
        // nextArrow: '<button class="slick-next custom-next">&gt;</button>'
      });
    }
  };
})(jQuery, Drupal);


