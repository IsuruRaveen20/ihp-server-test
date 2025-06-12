<?php

namespace Drupal\ihp_tools\Commands;

use Drush\Commands\DrushCommands;
use Drupal\node\Entity\Node;
use Drupal\media\Entity\Media;
use Drupal\file\Entity\File;

/**
 * Provides Drush commands for default profile image.
 */
class DefaultImageCommand extends DrushCommands {

  /**
   * Set default profile image to people nodes missing field_media.
   *
   * @command ihp:set-default-profile-image
   * @aliases ihp-default-img
   */
  public function setDefaultProfileImage() {
    $filename = 'user-placeholder.png';
    $media_name = 'Default User Image';
    $file_path = 'public://' . $filename;
    $real_path = DRUPAL_ROOT . '/sites/default/files/' . $filename;

    // Move file to public:// if not already there.
    if (!file_exists($real_path) && file_exists(DRUPAL_ROOT . '/' . $filename)) {
      copy(DRUPAL_ROOT . '/' . $filename, $real_path);
      $this->output()->writeln("Moved $filename to sites/default/files/");
    }

    // Create file entity.
    $file = \Drupal::entityTypeManager()->getStorage('file')->create([
      'uri' => $file_path,
    ]);
    $file->save();

    // Check for existing media.
    $existing = \Drupal::entityTypeManager()->getStorage('media')->loadByProperties(['name' => $media_name]);
    $media = reset($existing);

    if (!$media) {
      $media = Media::create([
        'bundle' => 'image',
        'name' => $media_name,
        'status' => 1,
        'field_media_image' => [
          'target_id' => $file->id(),
          'alt' => 'Default profile image',
        ],
      ]);
      $media->save();
      $this->output()->writeln("Media created with ID: {$media->id()}");
    } else {
      $this->output()->writeln("Media already exists with ID: {$media->id()}");
    }

    // Update people nodes.
    $nids = \Drupal::entityQuery('node')
      ->condition('type', 'people')
      ->notExists('field_media')
      ->execute();

    if (empty($nids)) {
      $this->output()->writeln("No people nodes without profile image.");
      return;
    }

    $nodes = Node::loadMultiple($nids);

    foreach ($nodes as $node) {
      $node->set('field_media', ['target_id' => $media->id()]);
      $node->save();
      $this->output()->writeln("Updated node ID: {$node->id()}");
    }

    $this->output()->writeln('✔ All done.');
  }

}
