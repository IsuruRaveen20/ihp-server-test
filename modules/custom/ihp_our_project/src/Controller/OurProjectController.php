<?php

namespace Drupal\ihp_our_project\Controller;

use Drupal\Core\Controller\ControllerBase;

/**
 * Returns responses for Ihp projects routes.
 */
class OurProjectController extends ControllerBase {

  /**
   * Builds the response.
   */
  public function view() {
    // Render the 'our_projects' view with the correct display ID.
    $build = [
      '#type' => 'view',
      '#name' => 'our_projects', // The machine name of your view
      '#display_id' => 'block_1', // display ID of view
    ];
    return $build;
  }

}
