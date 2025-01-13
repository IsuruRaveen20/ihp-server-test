<?php

namespace Drupal\ihp_our_staff\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\taxonomy\Entity\Term;
use Drupal\views\Views;

/**
 * Controller to render the Staff page dynamically.
 */
class IhpOurStaffController extends ControllerBase {

  /**
   * Renders the Staff page with dynamically ordered blocks.
   */
  public function content() {
    // Load all terms in the "Department" vocabulary.
    $terms = $this->entityTypeManager()
      ->getStorage('taxonomy_term')
      ->loadTree('department', 0, 2, TRUE);

    $blocks = [];

    // Loop through each taxonomy term to generate a block dynamically.
    foreach ($terms as $term) {
      // Skip "Our Staff" or other terms you want to exclude.
      // Skip the top-level term (root-level).
      if ($term->depth == 0) {
        continue;
      }
      $view = Views::getView('staff');
      if ($view) {
        // Normalize the term name and use it as the display ID.
        $display_id = $this->normalizeTermName($term->getName());

        if ($display_id) {
          $view->setDisplay($display_id);
          $view->setArguments([$term->id()]);
          $view->execute();

          // Add the rendered view block to the array.
          $blocks[] = [
            'id' => $display_id, // Unique ID for the block.
            'title' => $term->getName(),
            'content' => $view->render(),
            'weight' => $term->getWeight(),
          ];
        }
      }
    }

    // Sort blocks by taxonomy term weight.
    usort($blocks, function ($a, $b) {
      return $a['weight'] <=> $b['weight'];
    });

    // Render the page with the blocks.
    return [
      '#theme' => 'our_staff_page',
      '#staff_blocks' => $blocks,
      '#cache' => [
        'tags' => ['taxonomy_term_list:department', 'view:staff'],
      ],
    ];
  }

  /**
   * Normalizes the taxonomy term name to match the view display ID.
   *
   * @param string $term_name
   *   The taxonomy term name.
   *
   * @return string
   *   The normalized term name.
   */
  protected function normalizeTermName($term_name) {
    // Convert to lowercase and replace spaces with underscores.
    return strtolower(str_replace(' ', '_', $term_name));
  }

}
