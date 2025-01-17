<?php

namespace Drupal\ihp_event\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\views\Views;
/**
 * Returns responses for IHP Event routes.
 */
class IhpEventController extends ControllerBase {
  public function view() {
    // Load the existing View by machine name ('events').
    $view = Views::getView('events');

    if ($view) {
      // Set the display ID for the required View (e.g., 'page_1').
      $view->setDisplay('page_1');
      $view->preExecute();
      $view->execute();

      // Render and return the View output.
      return $view->render();
    }

    return [
      '#markup' => $this->t('No events found.'),
    ];
  }
}
