<?php

namespace Drupal\ihp_search\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Drupal\taxonomy\Entity\Term;

class TaxonomyController {

  public function getTermName($tid) {
    $term = Term::load($tid);

    if ($term) {
      return new JsonResponse(['term_name' => $term->getName()]);
    }

    return new JsonResponse(['term_name' => '']);
  }
}
