<?php

namespace Drupal\ihp_organization\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\taxonomy\Entity\Term;

/**
 * Provides the Organization page.
 */
class IhpOrganizationController extends ControllerBase {

  /**
   * Renders the Organization page.
   *
   * @return array
   *   A renderable array for the organization page.
   */
  public function organizationPage() {
    // Fetch taxonomy terms for Funding Agencies, Clients, and Partners.
    $funding_agencies = $this->getTaxonomyTerms('funding_agencies');
    $clients = $this->getTaxonomyTerms('clients');
    $partners = $this->getTaxonomyTerms('partners');

    // Render sections for each taxonomy vocabulary.
    $renderable = [
      'funding_agencies' => [
        '#theme' => 'organization_section',
        '#title' => 'Funding Agencies',
        '#items' => $funding_agencies,
      ],
      'clients' => [
        '#theme' => 'organization_section',
        '#title' => 'Clients',
        '#items' => $clients,
      ],
      'partners' => [
        '#theme' => 'organization_section',
        '#title' => 'Partners',
        '#items' => $partners,
      ],
    ];

    // Return the render array for the page.
    return [
      '#theme' => 'organization_page',
      '#content' => $renderable,
      '#attached' => [
        'library' => [
          'ihp_organization/slider',
        ],
      ],
    ];
  }

  /**
   * Fetch taxonomy terms for a given vocabulary.
   *
   * @param string $vocabulary
   *   The machine name of the taxonomy vocabulary.
   *
   * @return array
   *   An array of term data (name and image URL).
   */
  private function getTaxonomyTerms($vocabulary) {
    // Load all terms in the given vocabulary.
    $terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadTree($vocabulary);
    $items = [];

    foreach ($terms as $term) {
      $term_entity = Term::load($term->tid);

      // Get the image URL if the term has an associated Media entity in the field_image.
      $image_url = '';
      if ($term_entity->hasField('field_image') && !$term_entity->get('field_image')->isEmpty()) {
        // Load the Media entity referenced by the field_image.
        $media_entity = $term_entity->get('field_image')->entity;

        // If the Media entity exists, get the file URI.
        if ($media_entity && $media_entity->hasField('field_media_image') && !$media_entity->get('field_media_image')->isEmpty()) {
          $file_entity = $media_entity->get('field_media_image')->entity;

          // Get the file URI and convert it to a URL.
          if ($file_entity) {
            $image_url = file_create_url($file_entity->getFileUri());
          }
        }
      }

      $items[] = [
        'name' => $term->name,
        'image' => $image_url,
      ];
    }

    return $items;
  }

}
