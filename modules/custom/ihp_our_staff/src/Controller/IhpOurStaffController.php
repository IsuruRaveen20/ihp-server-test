<?php

namespace Drupal\ihp_our_staff\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\views\Views;

class IhpOurStaffController extends ControllerBase {

  /**
   * Returns a render array for the "Our Staff" page.
   */
  public function content() {
    // Load each Views block by its machine name and render it.
    $senior_staff_view = $this->loadStaffView('senior_staff', 'block_1');
    $research_staff_view = $this->loadStaffView('research_staff', 'block_1');
    $finance_staff_view = $this->loadStaffView('finance_staff', 'block_1');

    // Debug: Check if views are loaded correctly.
    if (empty($senior_staff_view)) {
      \Drupal::messenger()->addMessage('Senior Staff view is empty or not loading.', 'error');
    }
    if (empty($research_staff_view)) {
      \Drupal::messenger()->addMessage('Research Staff view is empty or not loading.', 'error');
    }
    if (empty($finance_staff_view)) {
      \Drupal::messenger()->addMessage('Finance view is empty or not loading.', 'error');
    }

    return [
      '#theme' => 'our_staff_page',
      '#senior_staff_view' => $senior_staff_view,
      '#research_staff_view' => $research_staff_view,
      '#finance_staff_view' => $finance_staff_view,
      '#cache' => ['max-age' => 0],  // Adjust cache settings as needed
    ];
  }


  /**
   * Helper function to load and render a specific Views block.
   *
   * @param string $view_name
   *   The machine name of the view.
   * @param string $display_id
   *   The display ID of the view block (usually 'block_1' for the first block display).
   *
   * @return array
   *   A render array for the view output.
   */
  protected function loadStaffView($view_name, $display_id) {
    $view = Views::getView($view_name);
    if (is_object($view)) {
      $view->setDisplay($display_id);
      $view->preExecute();
      $view->execute();
      return $view->render();
    }
    return ['#markup' => '<p>Content not available</p>'];
  }

}
