/**
 * @file
 * CKEditor plugin for handling file replacement without filename conflicts.
 */

(function (Drupal, drupalSettings) {
  'use strict';

  /**
   * CKEditor plugin for file replacement.
   */
  CKEDITOR.plugins.add('drupalimagereplace', {
    init: function (editor) {
      // Listen for file upload requests
      editor.on('fileUploadRequest', function (evt) {
        var file = evt.data.file;
        
        // Check if file with same name exists
        if (file && file.name) {
          checkAndCleanupFile(file.name, editor);
        }
      });

      // Listen for file upload response
      editor.on('fileUploadResponse', function (evt) {
        var response = evt.data;
        
        if (response && response.message) {
          editor.showNotification(response.message, 'info');
        }
      });
    }
  });

  /**
   * Checks if file exists and triggers cleanup if needed.
   */
  function checkAndCleanupFile(filename, editor) {
    // With server-side automatic cleanup, the AJAX check is no longer needed.
    // This function remains as a no-op to keep plugin structure stable.
  }

  /**
   * Triggers cleanup of existing file.
   */
  function cleanupExistingFile(filename, editor) {
    // No client-side cleanup needed; server handles it on deletion.
  }

})(Drupal, drupalSettings);
