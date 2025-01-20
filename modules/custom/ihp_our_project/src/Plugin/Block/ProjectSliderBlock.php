<?php

namespace Drupal\ihp_our_project\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a block to display organizations by roles in a slider.
 *
 * @Block(
 *   id = "project_slider_block",
 *   admin_label = @Translation("Project Slider Block")
 * )
 */
class ProjectSliderBlock extends BlockBase implements ContainerFactoryPluginInterface {

  protected $entityTypeManager;

  public function __construct(array $configuration, $plugin_id, $plugin_definition, EntityTypeManagerInterface $entity_type_manager) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->entityTypeManager = $entity_type_manager;
  }

  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager')
    );
  }

  public function build() {
    $build = [];
    $route_match = \Drupal::routeMatch();
    $node = $route_match->getParameter('node');

    // Check if we're on a Project content type page.
    if ($node && $node->getType() === 'project') {
      $organizations = $node->get('field_organization')->referencedEntities();

      if (empty($organizations)) {
        return [
          '#markup' => $this->t('No organizations available for this project.'),
        ];
      }

      $roles = [];
      foreach ($organizations as $organization) {
        $role = $organization->get('field_role')->entity;
        $role_label = $role ? $role->label() : $this->t('Uncategorized');

        // Retrieve the logo URL.
        $logo = '';
        $media = $organization->get('field_logo')->entity; // Get the Media entity.
        if ($media && $media->hasField('field_media_image')) { // Ensure the Media entity has the image field.
          $file = $media->get('field_media_image')->entity; // Get the File entity.
          if ($file) {
            $logo = file_create_url($file->getFileUri()); // Generate the URL for the file.
          }
        }

        $short_name = $organization->get('field_short_name')->value ?? '';

        $roles[$role_label][] = [
          'name' => $organization->label(),
          'shortname' => $short_name,
          'logo' => $logo,
        ];
      }

      $build = [
        '#theme' => 'project_slider',
        '#roles' => $roles,
        '#attached' => [
          'library' => [
            'ihp_our_project/slider',
          ],
        ],
      ];
    }

    return $build;
  }

}
