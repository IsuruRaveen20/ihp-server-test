<?php

namespace Drupal\ihp_our_staff\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\views\Views;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\file\Entity\File;
use Drupal\Core\File\FileUrlGenerator;
use Drupal\path_alias\AliasManagerInterface;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\node\NodeInterface;

/**
 * Provides controller methods for the IHP Our Staff pages.
 */
class IhpOurStaffController extends ControllerBase {

  protected $fileUrlGenerator;
  protected $entityTypeManager;
  protected $aliasManager;
  protected $dateFormatter;

  /**
   * Constructs an IhpOurStaffController object.
   */
  public function __construct(FileUrlGenerator $fileUrlGenerator, EntityTypeManagerInterface $entityTypeManager, AliasManagerInterface $aliasManager, DateFormatterInterface $dateFormatter) {
    $this->fileUrlGenerator = $fileUrlGenerator;
    $this->entityTypeManager = $entityTypeManager;
    $this->aliasManager = $aliasManager;
    $this->dateFormatter = $dateFormatter;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('file_url_generator'),
      $container->get('entity_type.manager'),
      $container->get('path_alias.manager'),
      $container->get('date.formatter')
    );
  }

  /**
   * Renders the Staff page with dynamically ordered blocks.
   *
   * Uses the department taxonomy to generate block sections for staff views.
   *
   * @return array
   *   A render array containing staff blocks grouped by department.
   */
  public function content() {
    $terms = $this->entityTypeManager->getStorage('taxonomy_term')
      ->loadTree('department', 0, 2, TRUE);

    $blocks = [];

    foreach ($terms as $term) {
      if ($term->depth == 0) {
        continue;
      }

      $view = Views::getView('staff');
      if ($view) {
        $display_id = $this->normalizeTermName($term->getName());
        if ($display_id) {
          $view->setDisplay($display_id);
          $view->setArguments([$term->id()]);
          $view->execute();

          $blocks[] = [
            'id' => $display_id,
            'title' => $term->getName(),
            'content' => $view->render(),
            'weight' => $term->getWeight(),
          ];
        }
      }
    }

    usort($blocks, function($a, $b) {
      return $a['weight'] <=> $b['weight'];
    });

    return [
      '#theme' => 'our_staff_page',
      '#staff_blocks' => $blocks,
      '#cache' => [
        'tags' => ['taxonomy_term_list:department', 'view:staff'],
      ],
    ];
  }

  /**
   * Converts a taxonomy term name to a display ID format.
   *
   * @param string $term_name
   *   The original term name.
   *
   * @return string
   *   The normalized display ID.
   */
  protected function normalizeTermName($term_name) {
    return strtolower(str_replace(' ', '_', $term_name));
  }

  /**
   * Retrieves profile data and renders the staff profile header block.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The staff profile node.
   *
   * @return array
   *   A render array using the 'staff_header' theme hook.
   */
  public function getStaffProfileDetails(NodeInterface $node) {
    $data = [
      'profile_picture_url' => NULL,
      'title' => $node->getTitle(),
      'position' => $node->get('field_position')->value ?? 'N/A',
      'orcid' => $node->get('field_orcid')->value ?? 'N/A',
      'bio' => $node->hasField('field_bio') ? strip_tags($node->get('field_bio')->value ?? '') : '',
      'phone' => $node->get('field_phone')->value ?? 'N/A',
      'email' => $node->get('field_email')->value ?? 'N/A',
      'qualifications' => [],
    ];

    foreach ($node->get('field_qualifications')->getValue() ?? [] as $item) {
      $data['qualifications'][] = $item['value'];
    }

    if (!$node->get('field_media')->isEmpty()) {
      $media = $node->get('field_media')->entity;
      if ($media && $media->hasField('field_media_image')) {
        $file = $media->get('field_media_image')->entity;
        if ($file instanceof File) {
          $file_uri = $file->getFileUri();
          $data['profile_picture_url'] = $this->fileUrlGenerator->generateAbsoluteString($file_uri);
        }
      }
    }

    return [
      '#theme' => 'staff_header',
      '#profile_data' => $data,
      '#cache' => ['contexts' => ['url']],
    ];
  }

  /**
   * Displays a list of publications authored by a staff member.
   *
   * @param \Drupal\node\NodeInterface $person
   *   The staff member node.
   *
   * @return array
   *   A render array themed as 'staff_publications'.
   */
  public function publicationsPage(NodeInterface $person) {
    $publications = $this->entityTypeManager->getStorage('node')->loadByProperties([
      'type' => 'publications',
      'field_authors_content' => $person->id(),
      'status' => 1,
    ]);

    $grouped_data = [];

    /** @var \Drupal\node\Entity\Node $publication */
    foreach ($publications as $publication) {
      // Get year safely
      $date_field = $publication->get('field_date');
      $year = ($date_field && !$date_field->isEmpty())
        ? date('Y', strtotime($date_field->value))
        : 'N/A';

      // Get publication types (taxonomy terms) safely
      $publication_types = [];
      if (!$publication->get('field_types')->isEmpty()) {
        $types_values = $publication->get('field_types')->getValue();
        foreach ($types_values as $type_item) {
          if (isset($type_item['target_id'])) {
            $term = $this->entityTypeManager->getStorage('taxonomy_term')->load($type_item['target_id']);
            if ($term) {
              $publication_types[] = $term->label();
            }
          }
        }
      }

      // Get ownership (taxonomy terms) safely
      $ownership_terms = [];
      if (!$publication->get('field_ownership')->isEmpty()) {
        $ownership_values = $publication->get('field_ownership')->getValue();
        foreach ($ownership_values as $ownership_item) {
          if (isset($ownership_item['target_id'])) {
            $term = $this->entityTypeManager->getStorage('taxonomy_term')->load($ownership_item['target_id']);
            if ($term) {
              $ownership_terms[] = $term->label();
            }
          }
        }
      }

      $publication_data = [
        'title' => $publication->label(),
        'short_description' => strip_tags($publication->get('field_short_description')->value ?? ''),
        'url' => $publication->toUrl()->toString(),
        'date' => $publication->get('field_date')->isEmpty()
          ? 'N/A'
          : $this->dateFormatter->format(strtotime($publication->get('field_date')->value), 'custom', 'F Y'),
        'publication_name' => !empty($publication_types) ? implode(', ', $publication_types) : 'N/A',
        'field_ownership' => !empty($ownership_terms) ? implode(', ', $ownership_terms) : 'N/A',
      ];

      // Group by year
      if (!isset($grouped_data[$year])) {
        $grouped_data[$year] = [];
      }
      $grouped_data[$year][] = $publication_data;
    }

    // Sort years in descending order (most recent first)
    krsort($grouped_data);

    return [
      '#theme' => 'staff_publications',
      '#publications' => $grouped_data,
      '#node' => $person,
      '#profile_data' => $this->getStaffProfileDetails($person),
      '#cache' => ['contexts' => ['url']],
    ];
  }

  /**
   * Displays a list of projects involving a staff member.
   *
   * @param \Drupal\node\NodeInterface $person
   *   The staff member node.
   *
   * @return array
   *   A render array themed as 'staff_projects'.
   */
  public function projectsPage(NodeInterface $person) {
    $projects = $this->entityTypeManager->getStorage('node')->loadByProperties([
      'type' => 'project',
      'field_ihp_team' => $person->id(),
      'status' => 1,
    ]);

    $data = [];
    foreach ($projects as $project) {
      $media_url = '';
      if ($project->hasField('field_media') && !$project->get('field_media')->isEmpty()) {
        $file = $project->get('field_media')->entity?->get('field_media_image')->entity;
        if ($file instanceof File) {
          $media_url = \Drupal::service('file_url_generator')->generateAbsoluteString($file->getFileUri());
        }
      }

      $data[] = [
        'title' => $project->label(),
        'url' => $project->toUrl()->toString(),
        'year' => $project->get('field_date_range')->isEmpty()
          ? 'N/A'
          : $this->dateFormatter->format(strtotime($project->get('field_date_range')->value), 'custom', 'Y'),
        'status' => implode(', ', array_map(fn($t) => $t->label(), $project->get('field_status')->referencedEntities())) ?? 'N/A',
        'media_url' => $media_url,
        'field_project_id' => $project->get('field_project_id')->value ?? 'N/A',
      ];
    }

    return [
      '#theme' => 'staff_projects',
      '#projects' => $data,
      '#node' => $person,
      '#profile_data' => $this->getStaffProfileDetails($person),
      '#cache' => ['contexts' => ['url']],
    ];
  }

  /**
   * Displays a list of media content associated with a staff member.
   *
   * @param \Drupal\node\NodeInterface $person
   *   The staff member node.
   *
   * @return array
   *   A render array themed as 'staff_medias'.
   */
  public function mediaPage(NodeInterface $person) {
    $media_nodes = $this->entityTypeManager->getStorage('node')->loadByProperties([
      'type' => 'media_content',
      'field_ihp_team' => $person->id(),
      'status' => 1,
    ]);

    $data = [];
    foreach ($media_nodes as $media) {
      $data[] = [
        'title' => $media->label(),
        'url' => $media->toUrl()->toString(),
        'date' => $media->get('field_date')->isEmpty()
          ? 'N/A'
          : $this->dateFormatter->format(strtotime($media->get('field_date')->value), 'custom', 'd F Y'),
        'source' => $media->get('field_source')->value ?? 'N/A',
      ];
    }

    return [
      '#theme' => 'staff_medias',
      '#medias' => $data,
      '#node' => $person,
      '#profile_data' => $this->getStaffProfileDetails($person),
      '#cache' => ['contexts' => ['url']],
    ];
  }

}
