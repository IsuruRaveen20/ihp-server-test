<?php
use Drupal\Core\Url;
use Drupal\file\Entity\File;
use Drupal\Core\Datetime\DrupalDateTime;

/**
 * Implements hook_preprocess_node__news_and_media__full().
 */
function STARTERKIT_preprocess_node__news_and_media__full(&$variables) {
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
    if ($node->hasField('field_news_medias') && !$node->get('field_news_medias')->isEmpty()) {
      $media_entity = $node->get('field_news_medias')->entity;

      if ($media_entity) {
        $media_type = $media_entity->bundle();
        $file_url_generator = \Drupal::service('file_url_generator');

        switch ($media_type) {
          case 'remote_video':
            // Render the field value directly without extracting the URL
            $variables['remote_video'] = $media_entity->get('field_media_oembed_video')->view('full');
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
            if ($media_entity->hasField('field_file') && !$media_entity->get('field_file')->isEmpty()) {
              $doc_file = $media_entity->get('field_file')->entity;
              if ($doc_file) {
                $file_url = \Drupal::service('file_url_generator')->generateAbsoluteString($doc_file->getFileUri());

                // Check if the file is a PDF to enable inline preview.
                $mime_type = $doc_file->getMimeType();
                $is_pdf = ($mime_type === 'application/pdf');

                $variables['document'] = [
                  'url' => $file_url,
                  'is_pdf' => $is_pdf,
                ];
              }
            } else {
              \Drupal::logger('custom')->error('Field field_file not found on the document media type.');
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
