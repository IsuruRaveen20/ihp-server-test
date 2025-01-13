<?php

namespace Drupal\ihp_our_staff\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Url;

/**
 * Provides a 'Our Staff' block.
 *
 * @Block(
 *   id = "ihp_our_staff_block",
 *   admin_label = @Translation("Our Staff Sidebar"),
 * )
 */
class OurStaffBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function build() {
    $links = [];

    // Load terms from the "Department" vocabulary with depth.
    $terms = \Drupal::entityTypeManager()
      ->getStorage('taxonomy_term')
      ->loadTree('department', 0, 2); // Specify depth

    foreach ($terms as $term) {
      // Get the term name directly from the loadTree() result.
      $term_name = $term->name;

      // Normalize the term name to create the block ID.
      $normalized_name = strtolower(str_replace(' ', '_', $term_name));

      // Generate a link using the normalized name as the fragment.
      $links[] = [
        '#type' => 'link',
        '#title' => $term_name,
        '#url' => Url::fromUri('internal:/staff/#' . $normalized_name),
        '#attributes' => [
          'class' => ['staff-link'],
        ],
      ];
    }

    return [
      '#theme' => 'our_staff_block', // Use a custom Twig template.
//      '#theme' => 'item_list',
      '#items' => $links,
      '#attributes' => [
        'class' => ['staff-links-list'],
      ],
      '#attached' => [
        'library' => [
          'ihp_our_staff/our_staff_styles', // Add a custom CSS/JS library.
        ],
      ],
      '#cache' => [
        'tags' => ['taxonomy_term_list:department'],
      ],
    ];
  }
}
