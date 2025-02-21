(function ($, Drupal) {
  Drupal.behaviors.slickSlider = {
    attach: function (context, settings) {
      $('.slides', context).once('slide').slick({
        dots: true, // Show dots for navigation
        infinite: true, // Enable infinite scrolling
        speed: 300, // Transition speed in milliseconds
        slidesToShow: 1, // Number of slides to show
        slidesToScroll: 1, // Number of slides to scroll at once
        autoplay: false, // Enable autoplay
        autoplaySpeed: 2000, // Set timeout to 2 seconds (2000ms)
        arrows: true, // Enable previous and next arrows
      });
    }
  };
})(jQuery, Drupal);



