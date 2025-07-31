<?php

namespace Drupal\ihp_admin_hide\Node;

use Drupal\node\NodeTypeListBuilder;
use Drupal\Core\Entity\EntityInterface;

/**
 * Overrides the node type list builder to filter out event, vacancy & webform.
 */
class NodeTypeListBuilderAlter extends NodeTypeListBuilder {

  /**
   * {@inheritdoc}
   */
  public function load() {
    $entities = parent::load();
    $current_user = \Drupal::currentUser();

    if (!in_array('engineer', $current_user->getRoles(), TRUE)) {
      foreach ($entities as $id => $entity) {
        if (in_array($id, ['event', 'vacancy', 'webform', 'news', 'media_content', 'project'])) {
          unset($entities[$id]);
        }
      }
    }

    return $entities;
  }
}


