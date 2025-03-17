<?php

namespace Drupal\ihp_our_staff\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\views\Views;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\file\Entity\File;
use Drupal\Core\File\FileUrlGenerator;
use Drupal\path_alias\AliasManagerInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Drupal\Core\Datetime\DateFormatterInterface;

class IhpOurStaffController extends ControllerBase {

  protected $fileUrlGenerator;
  protected $aliasManager;
  protected $entityTypeManager;
  /**
   * Constructor for dependency injection.
   */
  public function __construct(FileUrlGenerator $fileUrlGenerator, EntityTypeManagerInterface $entityTypeManager, AliasManagerInterface $aliasManager, DateFormatterInterface $dateFormatter) {
    $this->fileUrlGenerator = $fileUrlGenerator;
    $this->entityTypeManager = $entityTypeManager;
    $this->aliasManager = $aliasManager;
    $this->dateFormatter = $dateFormatter;
  }

  /**
   * Dependency injection for File URL Generator.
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
    usort($blocks, function($a, $b) {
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

  public function getStaffProfileDetails($person) {
    $node = $this->getPersonNode($person);
    if (!$node) {
      return NULL;
    }

    // Extract profile data.
    $profile_data = [
      'profile_picture_url' => NULL,
      'title' => $node->getTitle(),
      'position' => !$node->get('field_position')
        ->isEmpty() ? $node->get('field_position')->value : 'N/A',
      'orcid' => !$node->get('field_orcid')
        ->isEmpty() ? $node->get('field_orcid')->value : 'N/A',
      'bio' => $node->hasField('field_bio') ? html_entity_decode(strip_tags($node->get('field_bio')->value)) : '',
      'phone' => !$node->get('field_phone')
        ->isEmpty() ? $node->get('field_phone')->value : 'N/A',
      'email' => !$node->get('field_email')
        ->isEmpty() ? $node->get('field_email')->value : 'N/A',
      'qualifications' => [],
    ];

    if ($node->hasField('field_qualifications') && !$node->get('field_qualifications')
        ->isEmpty()) {
      foreach ($node->get('field_qualifications')->getValue() as $item) {
        $profile_data['qualifications'][] = $item['value'];
      }
    }

    if (!$node->get('field_media')->isEmpty()) {
      $media = $node->get('field_media')->entity;
      if ($media && $media->hasField('field_media_image')) {
        $file = $media->get('field_media_image')->entity;
        if ($file instanceof \Drupal\file\Entity\File) {
          $file_uri = $file->getFileUri();
          $profile_data['profile_picture_url'] = \Drupal::service('file_url_generator')
            ->generateAbsoluteString($file_uri);
        }
      }
    }
    // Return a render array that will be processed by _staff-profile-header.html.twig.
    return [
      '#theme' => 'staff_header',
      '#profile_data' => $profile_data,
      '#cache' => ['contexts' => ['url']],
    ];
  }

  /**
   * Fetches publications for the given staff profile.
   */
  public function publicationsPage($person) {
    $node = $this->getPersonNode($person);

    // Fetch publications related to the staff member.
    $publications = $this->entityTypeManager->getStorage('node')
      ->loadByProperties([
        'type' => 'publications',
        'field_authors_content' => $node->id(),
      ]);

    $publication_data = [];
    foreach ($publications as $publication) {
      $publication_data[] = [
        'title' => $publication->label(),
        'short_description' => strip_tags($publication->get('field_short_description')->value ?? ''),
        'url' => $publication->toUrl()->toString(),
        'year' => $publication->get('field_date')->isEmpty() ? 'N/A' : $this->dateFormatter->format(strtotime($publication->get('field_date')->value), 'custom', 'd F Y'),

      ];
    }

    return [
      '#theme' => 'staff_publications',
      '#publications' => $publication_data,
      '#node' => $node,
      '#profile_data' => $this->getStaffProfileDetails($person),
      '#cache' => ['contexts' => ['url']],
    ];
  }

  /**
   * Fetches projects for the given staff profile.
   */
  public function projectsPage($person) {
    $node = $this->getPersonNode($person);

    // Fetch projects related to the staff member
    $projects = $this->entityTypeManager->getStorage('node')
      ->loadByProperties([
        'type' => 'project',
        'field_ihp_team' => $node->id(),
      ]);

    $project_data = [];
    foreach ($projects as $project) {
      $status = [];
      if ($project->hasField('field_status') && !$project->get('field_status')->isEmpty()) {
        foreach ($project->get('field_status')->referencedEntities() as $term) {
          $status[] = $term->label();
        }
      }

      $media_url = '';
      if ($project->hasField('field_media') && !$project->get('field_media')->isEmpty()) {
        $media_entity = $project->get('field_media')->entity;
        if ($media_entity && $media_entity->hasField('field_media_image')) {
          $image_file = $media_entity->get('field_media_image')->entity;
          if ($image_file instanceof File) {
            $media_url = file_create_url($image_file->getFileUri());
          }
        }
      }
      $project_data[] = [
        'title' => $project->label(),
        'url' => $project->toUrl()->toString(),
        'year' => $project->get('field_start_date')->isEmpty() ? 'N/A' : $this->dateFormatter->format(strtotime($project->get('field_start_date')->value), 'custom', 'Y'),
        'status' => !empty($status) ? implode(', ', $status) : 'N/A',
        'media_url' =>  $media_url,
      ];
    }

    return [
      '#theme' => 'staff_projects',
      '#projects' => $project_data,
      '#node' => $node,
      '#profile_data' => $this->getStaffProfileDetails($person),
      '#cache' => ['contexts' => ['url']],
    ];
  }


  /**
   * Fetches media for the given staff profile.
   */
  public function mediaPage($person) {
    $node = $this->getPersonNode($person);

    // Fetch media related to the staff member
    $medias = $this->entityTypeManager->getStorage('node')
      ->loadByProperties([
        'type' => 'news_and_media',
        'field_ihp_team' => $node->id(),
      ]);

    $media_data = [];
    foreach ($medias as $media) {
      $media_data[] = [
        'title' => $media->label(),
        'url' => $media->toUrl()->toString(),
        'date' => $media->get('field_date')->isEmpty() ? 'N/A' : $this->dateFormatter->format(strtotime($media->get('field_date')->value), 'custom', 'd F Y'),
        'source' => $media->get('field_source_location')->value ?? 'N/A',
      ];
    }

    return [
      '#theme' => 'staff_medias',
      '#medias' => $media_data,
      '#node' => $node,
      '#profile_data' => $this->getStaffProfileDetails($person),
      '#cache' => ['contexts' => ['url']],
    ];
  }


  /**
   * Loads a person node based on alias.
   */
  private function getPersonNode($person) {
    $path = $this->aliasManager->getPathByAlias('/people/' . $person);

    if (strpos($path, '/node/') !== 0) {
      throw new NotFoundHttpException('Person not found.');
    }

    $nid = str_replace('/node/', '', $path);
    $node = $this->entityTypeManager->getStorage('node')->load($nid);

    if (!$node || $node->bundle() !== 'people') {
      throw new NotFoundHttpException('Invalid person profile.');
    }

    return $node;
  }

  /**
   * Retrieves the title of a person node along with the current route name.
   * @param $person
   *
   * @return string
   */
  public function getTitle($person) {
    $node = $this->getPersonNode($person);

    if (!$node) {
      throw new NotFoundHttpException('Person not found.');
    }

    return $node->label() . ' - ' . \Drupal::routeMatch()->getRouteName();
  }

}
