<?php

namespace Drupal\ihp_our_project\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a block for displaying project sliders.
 *
 * @Block(
 *   id = "project_slider_block",
 *   admin_label = @Translation("Project Slider Block")
 * )
 */
class ProjectSliderBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * The Entity Type Manager service.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs a new ProjectSliderBlock instance.
   *
   * @param array $configuration
   *   A configuration array containing information about the plugin instance.
   * @param string $plugin_id
   *   The plugin ID for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The Entity Type Manager service.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, EntityTypeManagerInterface $entity_type_manager) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $build = [];
    $route_match = \Drupal::routeMatch();
    $node = $route_match->getParameter('node');

    // Ensure we're on a Project content type.
    if ($node && $node->getType() === 'project') {
      // Retrieve referenced organizations from the field_organization field.
      $organizations = $node->get('field_organization')->referencedEntities();

      // If no organizations are associated, return an empty array (block won't render).
      if (empty($organizations)) {
        return [];
      }

      $roles = [];
      foreach ($organizations as $organization) {
        // Get the role term associated with the organization.
        $role = $organization->get('field_role')->entity;

        // Ensure the role and logo exist.
        $role_label = $role ? $role->label() : $this->t('Uncategorized');
        $logo = '';
        $media = $organization->get('field_logo')->entity; // Get the Media entity.
        if ($media && $media->hasField('field_media_image')) { // Ensure the Media entity has the field.
          $file = $media->get('field_media_image')->entity; // Get the File entity from the Media entity.
          if ($file) {
            $logo = file_create_url($file->getFileUri()); // Generate the URL for the file.
          }
        }

        // Group organizations by their roles.
        $roles[$role_label][] = [
          'name' => $organization->label(),
          'shortname' => $organization->get('field_short_name')->value ?? '',
          'logo' => $logo,
        ];
      }

      // Build the render array if roles are available.
      if (!empty($roles)) {
        $build = [
          '#theme' => 'project_slider',
          '#roles' => $roles,
          '#attached' => [
            'library' => [
              'ihp_our_project/slider', // Attach the slider library.
            ],
          ],
        ];
      }
    }

    return $build;
  }




}
