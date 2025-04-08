<?php

namespace Drupal\ihp_our_staff\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Url;

/**
 * Provides a 'Our Staff Department Menu' block.
 *
 * @Block(
 *   id = "ihp_our_staff_department_left_side_menu",
 *   admin_label = @Translation("Our Staff Department Menu"),
 * )
 */
class OurStaffDepartmentMenuBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function build() {
    $links = [];

    // Load terms from the "Department" vocabulary with depth.
    $terms = \Drupal::entityTypeManager()
      ->getStorage('taxonomy_term')
      ->loadTree('department'); // Specify depth

    foreach ($terms as $term) {
      // Check if the term is top-level or a child.
      if ($term->depth == 0) {
        // Top-level item (e.g., "Our Staff").
        $items[] = [
          'title' => $term->name,
          'url' => Url::fromUri('internal:/people/#' . strtolower(str_replace(' ', '_', $term->name))),
          'children' => [], // Prepare for children.
        ];
      } else {
        // Sub-item (e.g., "Senior Staff").
        $parent_index = array_key_last($items); // Get the last top-level item's index.
        if ($parent_index !== null) {
          $items[$parent_index]['children'][] = [
            'title' => $term->name,
            'url' => Url::fromUri('internal:/people/#' . strtolower(str_replace(' ', '_', $term->name))),
          ];
        }
      }
    }

    return [
      '#theme' => 'our_staff_department_left_side_menu', // Use a custom Twig template.
      '#items' => $items,
      '#cache' => [
        'tags' => ['taxonomy_term_list:department'],
      ],
    ];
  }
}
