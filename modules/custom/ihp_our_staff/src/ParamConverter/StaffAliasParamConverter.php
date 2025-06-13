<?php

namespace Drupal\ihp_our_staff\ParamConverter;

use Drupal\Core\ParamConverter\ParamConverterInterface;
use Symfony\Component\Routing\Route;
use Symfony\Component\HttpFoundation\Request;
use Drupal\node\Entity\Node;

/**
 * Converts 'person' from alias (like senior-staff-7) to a Node.
 */
class StaffAliasParamConverter implements ParamConverterInterface {

  public function convert($value, $definition, $name, array $defaults) {
    $path_alias = '/staff/' . $value;
    $system_path = \Drupal::service('path_alias.manager')->getPathByAlias($path_alias);

    if (str_starts_with($system_path, '/node/')) {
      $nid = str_replace('/node/', '', $system_path);
      $node = Node::load($nid);
      if ($node && $node->bundle() === 'people') {
        return $node;
      }
    }

    return NULL;
  }

  public function applies($definition, $name, Route $route) {
    return isset($definition['type']) && $definition['type'] === 'ihp_node_alias';
  }
}
