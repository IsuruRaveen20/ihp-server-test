(function ($, Drupal) {
  Drupal.behaviors.hideContentTypes = {
    attach: function (context, settings) {
      // Only act if DrupalSettings says to do so
      if (settings.ihpAdminHide && settings.ihpAdminHide.hideContentTypes) {
        const typesToHide = settings.ihpAdminHide.hideContentTypes;

        typesToHide.forEach(function(type) {
          // Looks for the content-type links like /node/add/[type]
          $(`a[href="/node/add/${type}"]`, context).closest('.admin-item').hide();
        });
      }
    }
  };
})(jQuery, Drupal);
