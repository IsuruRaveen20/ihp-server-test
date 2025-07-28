<?php

use Drupal\Core\Path\PathAliasManagerInterface;
use Drupal\Core\Url;
use Drupal\file\Entity\File;
use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\Core\Render\Markup;
use Drupal\node\NodeInterface;

/**
 * Helper function to process referenced entities for a field.
 *
 * @param mixed $field_items
 *   The field items to process, either an array or
 *   EntityReferenceFieldItemList.
 * @param string $entity_type
 *   The type of entity to process (e.g., 'node').
 *
 * @return array
 *   An array of processed entities.
 */
function STARTERKIT_process_referenced_entities($field_items, $entity_type = 'node') {
  $entities = [];

  // Convert EntityReferenceFieldItemList to a plain array if necessary.
  if ($field_items instanceof \Drupal\Core\Field\EntityReferenceFieldItemList) {
    $field_items = $field_items->getValue();
  }

  foreach ($field_items as $item) {
    // Load the referenced entity.
    $entity = \Drupal::entityTypeManager()
      ->getStorage($entity_type)
      ->load($item['target_id']);

    if ($entity) {
      $logo_url = NULL;

      // Check for field_logo.
      if ($entity->hasField('field_logo') && !$entity->get('field_logo')
          ->isEmpty()) {
        $media_entity = $entity->get('field_logo')->entity;

        if ($media_entity && $media_entity->hasField('field_media_image')) {
          $file = $media_entity->get('field_media_image')->entity;
          if ($file) {
            $logo_url = \Drupal::service('file_url_generator')
              ->generateAbsoluteString($file->getFileUri());
          }
        }
      }

      // Check for field_short_name.
      $short_name = NULL;
      if ($entity->hasField('field_short_name') && !$entity->get('field_short_name')
          ->isEmpty()) {
        $short_name = $entity->get('field_short_name')->value;
      }

      // Add entity data to the array.
      $entities[] = [
        'title' => $entity->getTitle(),
        'url' => $entity->toUrl()->toString(),
        'logo' => $logo_url,
        'shortname' => $short_name,
      ];
    }
  }

  return $entities;
}

/**
 * Implements hook_preprocess_HOOK() for field_org_clients field.
 */
function STARTERKIT_preprocess_field__node__field_org_clients__project(array &$variables) {
  $variables['clients'] = STARTERKIT_process_referenced_entities($variables['element']['#items']);
  \Drupal::logger('starterkit')
    ->info('<pre>' . print_r($variables['clients'], TRUE) . '</pre>');
}

/**
 * Implements hook_preprocess_HOOK() for field_org_funding_agencies field.
 */
function STARTERKIT_preprocess_field__node__field_org_funding_agencies__project(array &$variables) {
  $variables['funding_agencies'] = STARTERKIT_process_referenced_entities($variables['element']['#items']);
  \Drupal::logger('starterkit')
    ->info('<pre>' . print_r($variables['funding_agencies'], TRUE) . '</pre>');
}

/**
 * Implements hook_preprocess_HOOK() for field_org_partners field.
 */
function STARTERKIT_preprocess_field__node__field_org_partners__project(array &$variables) {
  $variables['partners'] = STARTERKIT_process_referenced_entities($variables['element']['#items']);
  \Drupal::logger('starterkit')
    ->info('<pre>' . print_r($variables['partners'], TRUE) . '</pre>');
}

/**
 * Implements hook_preprocess_HOOK() for field_ihp_team in project content type.
 */
function STARTERKIT_preprocess_field__node__field_ihp_team__project(array &$variables) {
  $variables['ihp_team'] = [];

  // Get the project node
  $node = $variables['element']['#object'];

  // Ensure we are working with the correct field and it has values
  if ($node->hasField('field_ihp_team') && !$node->get('field_ihp_team')
      ->isEmpty()) {
    foreach ($node->get('field_ihp_team')->referencedEntities() as $person) {
      if ($person) {
        // Extract name and role
        $name = $person->getTitle();

        $position = $person->hasField('field_position') && !$person->get('field_position')
          ->isEmpty()
          ? $person->get('field_position')->value
          : 'N/A';

        // Extract profile picture (RAW URL without <img> tag)
        $profile_picture_url = NULL;
        if ($person->hasField('field_media') && !$person->get('field_media')
            ->isEmpty()) {
          $media_entity = $person->get('field_media')->entity;
          if ($media_entity && $media_entity->hasField('field_media_image')) {
            $file = $media_entity->get('field_media_image')->entity;
            if ($file) {
              $profile_picture_url = \Drupal::service('file_url_generator')
                ->generateAbsoluteString($file->getFileUri());
            }
          }
        }

        $variables['ihp_team'][] = [
          'name' => $name,
          'position' => $position,
          'url' => $person->toUrl()->toString(),
          'profile_picture' => $profile_picture_url,
          // Now contains only the URL
        ];
      }
    }
  }
}

/**
 * Implements hook_preprocess_node__project__full().
 */
function STARTERKIT_preprocess_node__project__full(&$variables) {
  if ($variables['node']->bundle() == 'project') {
    $node = $variables['node'];

    // Get title
    $variables['title'] = $node->getTitle();

    // Get status (if the field is a single-value list field)
    $variables['status'] = $node->get('field_status')->entity ? $node->get('field_status')->entity->label() : 'N/A';

    // Get research areas (multi-value taxonomy field)
    $variables['research_area'] = [];
    foreach ($node->get('field_research_areas')
      ->referencedEntities() as $term) {
      $variables['research_area'][] = $term->label();
    }

    // Get topics (multi-value taxonomy field)
    $variables['topics'] = [];
    foreach ($node->get('field_topics')->referencedEntities() as $term) {
      $variables['topics'][] = $term->label();
    }

    // Get tags (multi-value taxonomy field)
    $variables['tags'] = [];
    foreach ($node->get('field_tags')->referencedEntities() as $term) {
      $variables['tags'][] = $term->label();
    }

    //Get description
    $variables['description'] = $node->hasField('field_description') && !$node->get('field_description')
      ->isEmpty()
      ? $node->get('field_description')->value
      : 'N/A';

    //Get related projects
    $variables['related_projects'] = [];
    if ($node->hasField('field_related_projects') && !$node->get('field_related_projects')
        ->isEmpty()) {
      foreach ($node->get('field_related_projects')
        ->referencedEntities() as $related_project) {
        $variables['related_projects'][] = [
          'title' => $related_project->getTitle(),
          'url' => $related_project->toUrl()->toString(), // Fixed: Added ()
          'year' => $related_project->hasField('field_start_date') && !$related_project->get('field_start_date')
            ->isEmpty()
            ? date('Y', strtotime($related_project->get('field_start_date')->value))
            : 'N/A',
          'status' => $related_project->hasField('field_status') && $related_project->field_status->entity
            ? $related_project->field_status->entity->label()
            : 'N/A',
        ];
      }
    }
  }

  //Get Project Documents
  $variables['project_documents'] = [];

  if ($node->hasField('field_project_documents') && !$node->get('field_project_documents')
      ->isEmpty()) {
    foreach ($node->get('field_project_documents')
      ->referencedEntities() as $paragraph) {
      // Extract date, formatted as "1 April, 2025"
      $date = $paragraph->hasField('field_date') && !$paragraph->get('field_date')
        ->isEmpty()
        ? date('F, Y', strtotime($paragraph->get('field_date')->value))
        : 'N/A';

      // Extract description and remove HTML tags
      $description = $paragraph->hasField('field_description') && !$paragraph->get('field_description')
        ->isEmpty()
        ? strip_tags($paragraph->get('field_description')->value)
        : 'N/A';

      // Extract project document type correctly
      $document_type = 'N/A';
      if ($paragraph->hasField('field_project_document_type') && !$paragraph->get('field_project_document_type')
          ->isEmpty()) {
        $document_type_entity = $paragraph->get('field_project_document_type')->entity; // Load entity
        $document_type = $document_type_entity ? $document_type_entity->label() : 'N/A';
      }

      // Store the extracted values
      $variables['project_documents'][] = [
        'date' => $date,
        'description' => $description,
        'document_type' => $document_type,
      ];
    }
  }

  // Funding Agency
  $variables['funding_agency'] = $variables['content']['field_org_funding_agencies'];

  //Clients
  $variables['clients'] = $variables['content']['field_org_clients'];

  //Partners
  $variables['partners'] = $variables['content']['field_org_partners'];

  //People
  $variables['ihp_team'] = $variables['content']['field_ihp_team'];

  $variables['field_publications'] = [];

  /** @var \Drupal\node\NodeInterface $node */
  $node = $variables['node'];
  $nid = $node->id();
  $storage = \Drupal::entityTypeManager()->getStorage('node');

  // fetch referencing publications, presentations, events,
  // news and medias, press releases, research updates to the selected Project Node.

  // map of node‐type => variable name.
  $related = [
    'publications' => 'project_publications',
    'presentations' => 'project_presentations',
    'event' => 'project_events',
    'media_content' => 'project_medias',
    'press_release' => 'project_press_releases',
    'research_updates' => 'project_research_updates',
  ];

  foreach ($related as $type => $var_name) {
    // always initialize—even if empty
    $variables[$var_name] = [];

    // find all published nodes of this type that reference our projects content type.
    $ids = \Drupal::entityQuery('node')
      ->condition('type', $type)
      ->condition('status', 1)
      ->condition('field_projects.target_id', $nid)
      ->execute();

    if (empty($ids)) {
      continue;
    }

    // load and build our uniform render array.
    $entities = $storage->loadMultiple($ids);
    foreach ($entities as $entity) {
      // pull out short description if it exists.
      $short = '';
      $date = '';
      $start_date = '';
      if ($entity->hasField('field_short_description')
        && !$entity->get('field_short_description')->isEmpty()) {
        $short = strip_tags($entity->get('field_short_description')->value);
      }

      // Date from field_date field
      if ($entity->hasField('field_date') && !$entity->get('field_date')->isEmpty()) {
        $date_obj = $entity->get('field_date')->date;
        if ($date_obj instanceof \Drupal\Core\Datetime\DrupalDateTime) {
          $date = $date_obj->format('F, Y'); // 'January, 2025'
        }
      }

      // Date from field_start_date_and_time field
      if ($entity->hasField('field_start_date_and_time') && !$entity->get('field_start_date_and_time')->isEmpty()) {
        $date_obj = $entity->get('field_start_date_and_time')->date;
        if ($date_obj instanceof \Drupal\Core\Datetime\DrupalDateTime) {
          $start_date = $date_obj->format('F, Y');
        }
        else {
          // Fallback to raw parsing
          $start_date = date('F, Y', strtotime($entity->get('field_start_date_and_time')->value));
        }
      }

      $variables[$var_name][] = [
        'title' => $entity->getTitle(),
        'short_description' => $short,
        'date' => $date,
        'start_date' => $start_date,
        'url' => $entity->toUrl()->toString(),
      ];
    }
  }
}

/**
 * Implements hook_preprocess_node__media__content__full().
 */
function STARTERKIT_preprocess_node__media_content__full(&$variables) {
  if ($variables['node']->bundle() == 'media_content') {
    $node = $variables['node'];

    // Get title
    $variables['title'] = $node->getTitle();

    // Source or Location
    $variables['source'] = $node->hasField('field_source') && !$node->get('field_source')
      ->isEmpty()
      ? $node->get('field_source')->value
      : '';

    // Get tags (multi-value taxonomy field)
    $variables['tags'] = [];
    foreach ($node->get('field_tags')->referencedEntities() as $term) {
      $variables['tags'][] = $term->label();
    }

    // Get body and clean it
    $body_value = $node->hasField('body') ? ($node->get('body')->value ?? '') : '';
    $clean_body = html_entity_decode(strip_tags($body_value));
    $variables['body'] = $clean_body;

    // Handle News Medias field
    if ($node->hasField('field_media') && !$node->get('field_media')
        ->isEmpty()) {
      $media_entity = $node->get('field_media')->entity;

      if ($media_entity) {
        $media_type = $media_entity->bundle();
        $file_url_generator = \Drupal::service('file_url_generator');

        switch ($media_type) {
          case 'remote_video':
            // Render the field value directly without extracting the URL
            $variables['remote_video'] = $media_entity->get('field_media_oembed_video')
              ->view('full');
            break;

          case 'image':
            $image_file = $media_entity->get('field_media_image')->entity;
            if ($image_file) {
              $variables['image'] = $file_url_generator->generateAbsoluteString($image_file->getFileUri());
            }
            break;

          case 'video':
            $video_file = $media_entity->get('field_media_video_file')->entity;
            if ($video_file) {
              $variables['video'] = [
                'url' => $file_url_generator->generateAbsoluteString($video_file->getFileUri()),
              ];
            }
            break;

          case 'document':
            // Determine the correct field that holds the document file.
            if ($media_entity->hasField('field_file') && !$media_entity->get('field_file')
                ->isEmpty()) {
              $doc_file = $media_entity->get('field_file')->entity;
              if ($doc_file) {
                $file_url = \Drupal::service('file_url_generator')
                  ->generateAbsoluteString($doc_file->getFileUri());

                // Check if the file is a PDF to enable inline preview.
                $mime_type = $doc_file->getMimeType();
                $is_pdf = ($mime_type === 'application/pdf');

                $variables['document'] = [
                  'url' => $file_url,
                  'is_pdf' => $is_pdf,
                ];
              }
            }
            else {
              \Drupal::logger('custom')
                ->error('Field field_file not found on the document media type.');
            }
            break;
        }
      }
    }

    if ($node->hasField('field_link') && !$node->get('field_link')->isEmpty()) {
      $link_field = $node->get('field_link')->first();

      // Get the URL and title.
      $link_url = $link_field->getUrl()->toString();
      $link_title = $link_field->get('title')->getValue();

      // Fallback to the URL if no title is set.
      $variables['direct_link'] = [
        'url' => $link_url,
        'title' => !empty($link_title) ? $link_title : $link_url,
      ];
    }
  }

  // Get the authored date (created date)
  $created_timestamp = $node->getCreatedTime();
  $date = DrupalDateTime::createFromTimestamp($created_timestamp);
  $variables['authored_date'] = $date->format('F Y');  // Format as "Month Year"

  // News and Media Type

  $variables['field_media_type'] = $node->hasField('field_media_type') && !$node->get('field_media_type')
    ->isEmpty()
    ? $node->get('field_media_type')->value
    : '';

  if ($variables['view_mode'] === 'full' && $variables['node']->bundle() === 'media_content') {
    $variables['field_media_ype'] = $node->hasField('field_media_ype') && !$node->get('field_media_ype')
      ->isEmpty()
      ? $node->get('field_media_ype')->value
      : '';

    if ($variables['view_mode'] === 'full' && $variables['node']->bundle() === 'media_content') {
      $block_manager = \Drupal::service('plugin.manager.block');
      $block_plugin = $block_manager->createInstance('social_sharing_block');
      $variables['social_sharing_block'] = $block_plugin->build();
    }
  }
}

/**
 * Implements hook_preprocess_node__news_and_media__full().
 */
function STARTERKIT_preprocess_node__news_and_media__full(&$variables)
{
  if ($variables['node']->bundle() == 'news_and_media') {
    $node = $variables['node'];

    // Get title
    $variables['title'] = $node->getTitle();

    // Source or Location
    $variables['source'] = $node->hasField('field_source_location') && !$node->get('field_source_location')
      ->isEmpty()
      ? $node->get('field_source_location')->value
      : '';

    // Get tags (multi-value taxonomy field)
    $variables['tags'] = [];
    foreach ($node->get('field_tags')->referencedEntities() as $term) {
      $variables['tags'][] = $term->label();
    }

    // Get body and clean it
    $body_value = $node->hasField('body') ? $node->get('body')->value : '';
    $clean_body = html_entity_decode(strip_tags($body_value));
    $variables['body'] = $clean_body;

    // Handle News Medias field
    if ($node->hasField('field_news_medias') && !$node->get('field_news_medias')
        ->isEmpty()) {
      $media_entity = $node->get('field_news_medias')->entity;

      if ($media_entity) {
        $media_type = $media_entity->bundle();
        $file_url_generator = \Drupal::service('file_url_generator');

        switch ($media_type) {
          case 'remote_video':
            // Render the field value directly without extracting the URL
            $variables['remote_video'] = $media_entity->get('field_media_oembed_video')
              ->view('full');
            break;

          case 'image':
            $image_file = $media_entity->get('field_media_image')->entity;
            if ($image_file) {
              $variables['image'] = $file_url_generator->generateAbsoluteString($image_file->getFileUri());
            }
            break;

          case 'video':
            $video_file = $media_entity->get('field_media_video_file')->entity;
            if ($video_file) {
              $variables['video'] = [
                'url' => $file_url_generator->generateAbsoluteString($video_file->getFileUri()),
              ];
            }
            break;

          case 'document':
            // Determine the correct field that holds the document file.
            if ($media_entity->hasField('field_file') && !$media_entity->get('field_file')
                ->isEmpty()) {
              $doc_file = $media_entity->get('field_file')->entity;
              if ($doc_file) {
                $file_url = \Drupal::service('file_url_generator')
                  ->generateAbsoluteString($doc_file->getFileUri());

                // Check if the file is a PDF to enable inline preview.
                $mime_type = $doc_file->getMimeType();
                $is_pdf = ($mime_type === 'application/pdf');

                $variables['document'] = [
                  'url' => $file_url,
                  'is_pdf' => $is_pdf,
                ];
              }
            } else {
              \Drupal::logger('custom')
                ->error('Field field_file not found on the document media type.');
            }
            break;
        }
      }
    }

    if ($node->hasField('field_link') && !$node->get('field_link')->isEmpty()) {
      $link_field = $node->get('field_link')->first();

      // Get the URL and title.
      $link_url = $link_field->getUrl()->toString();
      $link_title = $link_field->get('title')->getValue();

      // Fallback to the URL if no title is set.
      $variables['direct_link'] = [
        'url' => $link_url,
        'title' => !empty($link_title) ? $link_title : $link_url,
      ];
    }
  }

  // Get the authored date (created date)
  $created_timestamp = $node->getCreatedTime();
  $date = DrupalDateTime::createFromTimestamp($created_timestamp);
  $variables['authored_date'] = $date->format('F Y');  // Format as "Month Year"

  // News and Media Type
  $variables['field_news_and_media_type'] = $node->hasField('field_news_and_media_type') && !$node->get('field_news_and_media_type')
    ->isEmpty()
    ? $node->get('field_news_and_media_type')->value
    : '';

  if ($variables['view_mode'] === 'full' && $variables['node']->bundle() === 'news_and_media') {
    $block_manager = \Drupal::service('plugin.manager.block');
    $block_plugin = $block_manager->createInstance('social_sharing_block');
    $variables['social_sharing_block'] = $block_plugin->build();
  }
}

/**
 * Implements hook_preprocess_node__news__full().
 */
function STARTERKIT_preprocess_node__news__full(&$variables) {
  if ($variables['node']->bundle() == 'news') {
    $node = $variables['node'];

    // Get title
    $variables['title'] = $node->getTitle();

    // Source or Location
    $variables['source'] = $node->hasField('field_source') && !$node->get('field_source')
      ->isEmpty()
      ? $node->get('field_source')->value
      : '';

    // Get tags (multi-value taxonomy field)
    $variables['tags'] = [];
    foreach ($node->get('field_tags')->referencedEntities() as $term) {
      $variables['tags'][] = $term->label();
    }

    // News Category
    if ($node->hasField('field_news_category') && !$node->get('field_news_category')->isEmpty()) {
      $term = $node->get('field_news_category')->entity;
      $variables['news_category'] = $term ? $term->label() : '';
    } else {
      $variables['news_category'] = '';
    }

    // Get body and clean it
    $variables['body'] = $node->get('body')->view('full');

    // Handle News Medias field
    if ($node->hasField('field_media') && !$node->get('field_media')
        ->isEmpty()) {
      $media_entity = $node->get('field_media')->entity;

      if ($media_entity) {
        $media_type = $media_entity->bundle();
        $file_url_generator = \Drupal::service('file_url_generator');

        switch ($media_type) {
          case 'remote_video':
            // Render the field value directly without extracting the URL
            $variables['remote_video'] = $media_entity->get('field_media_oembed_video')
              ->view('full');
            break;

          case 'image':
            $image_file = $media_entity->get('field_media_image')->entity;
            if ($image_file) {
              $variables['image'] = $file_url_generator->generateAbsoluteString($image_file->getFileUri());
            }
            break;

          case 'video':
            $video_file = $media_entity->get('field_media_video_file')->entity;
            if ($video_file) {
              $variables['video'] = [
                'url' => $file_url_generator->generateAbsoluteString($video_file->getFileUri()),
              ];
            }
            break;

          case 'document':
            // Determine the correct field that holds the document file.
            if ($media_entity->hasField('field_file') && !$media_entity->get('field_file')
                ->isEmpty()) {
              $doc_file = $media_entity->get('field_file')->entity;
              if ($doc_file) {
                $file_url = \Drupal::service('file_url_generator')
                  ->generateAbsoluteString($doc_file->getFileUri());

                // Check if the file is a PDF to enable inline preview.
                $mime_type = $doc_file->getMimeType();
                $is_pdf = ($mime_type === 'application/pdf');

                $variables['document'] = [
                  'url' => $file_url,
                  'is_pdf' => $is_pdf,
                ];
              }
            }
            else {
              \Drupal::logger('custom')
                ->error('Field field_file not found on the document media type.');
            }
            break;
        }
      }
    }

    //Additional Links
    if ($node->hasField('field_additional_links') && !$node->get('field_additional_links')->isEmpty()) {
      $link_field = $node->get('field_additional_links')->first();

      // Get the URL and title.
      $link_url = $link_field->getUrl()->toString();
      $link_title = $link_field->get('title')->getValue();

      // Fallback to the URL if no title is set.
      $variables['direct_link'] = [
        'url' => $link_url,
        'title' => !empty($link_title) ? $link_title : $link_url,
      ];
    }
  }

  // Get the authored date (created date)
  $created_timestamp = $node->getCreatedTime();
  $date = DrupalDateTime::createFromTimestamp($created_timestamp);
  $variables['authored_date'] = $date->format('F Y');  // Format as "Month Year"

    // News and Media Type
    $variables['field_media_type'] = $node->hasField('field_media_type') && !$node->get('field_media_type')
      ->isEmpty()
      ? $node->get('field_media_type')->value
      : '';

    if ($variables['view_mode'] === 'full' && $variables['node']->bundle() === 'media') {
      $variables['field_media_ype'] = $node->hasField('field_media_ype') && !$node->get('field_media_ype')
        ->isEmpty()
        ? $node->get('field_media_ype')->value
        : '';

      if ($variables['view_mode'] === 'full' && $variables['node']->bundle() === 'media_content') {
        $block_manager = \Drupal::service('plugin.manager.block');
        $block_plugin = $block_manager->createInstance('social_sharing_block');
        $variables['social_sharing_block'] = $block_plugin->build();
      }
    }
}

/**
 * Implements hook_theme_suggestions_node_alter().
 */
function STARTERKIT_theme_suggestions_node_alter(array &$suggestions, array $variables) {
  // Get the current node from the route
  $route_match = \Drupal::routeMatch();
  $node = $route_match->getParameter('node');

  // Ensure $node is a valid Node entity
  if ($node instanceof \Drupal\node\NodeInterface) {
    // Check if the node is of type 'people'
    if ($node->bundle() === 'people') {
      // Check if the node has a Department taxonomy field
      if ($node->hasField('field_department') && !$node->get('field_department')
          ->isEmpty()) {
        $department_terms = $node->get('field_department')
          ->referencedEntities();

        if (!empty($department_terms)) {
          // Use the first department term
          $department = strtolower(str_replace(' ', '_', $department_terms[0]->getName()));
          $template_suggestion = 'node__people__' . $department;
        }
      }

      // Add the final suggestion
      $suggestions[] = $template_suggestion;
    }
  }
}

/**
 * Implements node__people__administration().
 */
function STARTERKIT_preprocess_node__people__administration(&$variables) {
  if ($variables['node']->bundle() == 'people') {
    $node = $variables['node'];
    $variables['title'] = $node->getTitle();

    // Get Position
    $variables['position'] = !$node->get('field_position')->isEmpty()
      ? $node->get('field_position')->value
      : 'N/A';

    // Get Profile Picture (Media Field)
    $variables['profile_picture_url'] = NULL; // Default to NULL

    if (!$node->get('field_media')->isEmpty()) {
      $media = $node->get('field_media')->entity; // Get media entity
      if ($media && $media->hasField('field_media_image')) {
        $file = $media->get('field_media_image')->entity; // Get file entity
        if ($file instanceof File) {
          $file_uri = $file->getFileUri();
          $variables['profile_picture_url'] = \Drupal::service('file_url_generator')
            ->generateAbsoluteString($file_uri);
        }
      }
    }
    $qualifications = [];
    if ($node->hasField('field_qualifications') && !$node->get('field_qualifications')
        ->isEmpty()) {
      foreach ($node->get('field_qualifications')->getValue() as $item) {
        $qualifications[] = $item['value'];
      }
    }

    $variables['qualifications'] = $qualifications;
    $bio_value = $node->hasField('field_bio') ? $node->get('field_bio')->value : '';
    $clean_bio = html_entity_decode(strip_tags($bio_value));
    $variables['bio'] = $clean_bio;

    $variables['phone'] = !$node->get('field_phone')->isEmpty()
      ? $node->get('field_phone')->value
      : 'N/A';

    $variables['email'] = !$node->get('field_email')->isEmpty()
      ? $node->get('field_email')->value
      : 'N/A';
  }
}

/**
 * Implements template_preprocess_node__people__senior_fellows().
 */
function STARTERKIT_preprocess_node__people__senior_fellows(&$variables) {
  if ($variables['node']->bundle() === 'people') {
    //Profile Tab Data
    $node = $variables['node'];

    // Get Profile Picture (Media Field)
    $variables['profile_picture_url'] = NULL; // Default to NULL

    if (!$node->get('field_media')->isEmpty()) {
      $media = $node->get('field_media')->entity; // Get media entity
      if ($media && $media->hasField('field_media_image')) {
        $file = $media->get('field_media_image')->entity; // Get file entity
        if ($file instanceof File) {
          $file_uri = $file->getFileUri();
          $variables['profile_picture_url'] = \Drupal::service('file_url_generator')
            ->generateAbsoluteString($file_uri);
        }
      }
    }

    // Retrieve multi-valued field 'field_qualifications'
    $qualifications = [];
    if ($node->hasField('field_qualifications') && !$node->get('field_qualifications')
        ->isEmpty()) {
      foreach ($node->get('field_qualifications')->getValue() as $item) {
        $qualifications[] = $item['value'];
      }
    }

    // Prepare profile data in a structured array
    $variables['senior_profile_data'] = [
      'title' => $node->getTitle(),
      'position' => !$node->get('field_position')
        ->isEmpty() ? $node->get('field_position')->value : 'N/A',
      'orcid' => !$node->get('field_orcid')
        ->isEmpty() ? $node->get('field_orcid')->value : 'N/A',
      'bio' => ($node->hasField('field_bio') && !$node->get('field_bio')->isEmpty()) ? html_entity_decode(strip_tags($node->get('field_bio')->value)) : '',
      'phone' => !$node->get('field_phone')
        ->isEmpty() ? $node->get('field_phone')->value : 'N/A',
      'email' => !$node->get('field_email')
        ->isEmpty() ? $node->get('field_email')->value : 'N/A',
      'qualifications' => $qualifications,
    ];
  }
}

/**
 * Implements template_preprocess_node__people__research_associates().
 */
function STARTERKIT_preprocess_node__people__research_associates(&$variables) {
  if ($variables['node']->bundle() === 'people') {
    //Profile Tab Data
    $node = $variables['node'];

    // Get Profile Picture (Media Field)
    $variables['profile_picture_url'] = NULL; // Default to NULL

    if (!$node->get('field_media')->isEmpty()) {
      $media = $node->get('field_media')->entity; // Get media entity
      if ($media && $media->hasField('field_media_image')) {
        $file = $media->get('field_media_image')->entity; // Get file entity
        if ($file instanceof File) {
          $file_uri = $file->getFileUri();
          $variables['profile_picture_url'] = \Drupal::service('file_url_generator')
            ->generateAbsoluteString($file_uri);
        }
      }
    }

    // Retrieve multi-valued field 'field_qualifications'
    $qualifications = [];
    if ($node->hasField('field_qualifications') && !$node->get('field_qualifications')
        ->isEmpty()) {
      foreach ($node->get('field_qualifications')->getValue() as $item) {
        $qualifications[] = $item['value'];
      }
    }

    // Prepare profile data in a structured array
    $variables['research_profile_data'] = [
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
      'qualifications' => $qualifications,
    ];
  }
}

/**
 * Implements template_preprocess_node__vacancy__full().
 */
function STARTERKIT_preprocess_node__vacancy__full(&$variables) {
  if ($variables['node']->bundle() == 'vacancy') {
    $node = $variables['node'];

    // Get the title
    $variables['title'] = $node->getTitle();

    // Get the created time (timestamp)
    $created_timestamp = $node->getCreatedTime();

    // Format the timestamp into a readable date format
    $variables['created_date'] = \Drupal::service('date.formatter')
      ->format($created_timestamp, 'custom', 'd M Y h:i A');

    // Get the Description
    $job_description_view = $node->get('field_job_description')->view([
      'label' => 'hidden',
      'type' => 'full_html',
    ]);

    $variables['job_description'] = \Drupal::service('renderer')
      ->renderPlain($job_description_view);

    // Get the Employment type
    $variables['employment_type'] = $node->get('field_employement_type')->value;

    // Get the Department
    if ($node->hasField('field_department') && !$node->get('field_department')
        ->isEmpty()) {
      $department_entity = $node->get('field_department')->entity;
      if ($department_entity) {
        $variables['department'] = $department_entity->label();
      }
      else {
        $variables['department'] = '';
      }
    }
    else {
      $variables['department'] = ''; // handle empty field gracefully
    }

    $variables['employment_type'] = $node->get('field_employement_type')->value;

    // Get the Webform entity from the field
    if ($node->hasField('field_application_form') && !$node->get('field_application_form')
        ->isEmpty()) {
      $webform = $node->get('field_application_form')->entity;

      if ($webform) {
        $webform_id = $webform->id();

        // Load the Webform entity separately
        $webform_entity = \Drupal::entityTypeManager()
          ->getStorage('webform')
          ->load($webform_id);

        // Generate the render array
        $webform_view = \Drupal::entityTypeManager()
          ->getViewBuilder('webform')
          ->view($webform_entity);

        // Render the Webform
        $variables['application_form'] = \Drupal::service('renderer')
          ->render($webform_view);
      }
    }
  }
}



