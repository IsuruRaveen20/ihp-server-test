<?php

namespace Drupal\ihp_search\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\Request;

/**
 * Provides the Advanced Search page.
 */
class SearchController extends ControllerBase {
  /**
   * Display the advanced search form/results.
   */
  public function advancedSearch(Request $request) {
    $keyword = $request->query->get('keyword', '');
    // For now, we just pass the keyword to the Twig template.
    return [
      '#keyword' => $keyword,
      '#attached' => [
        'library' => ['ihp_search/ihp_search_navbar_submit'],
      ],
    ];
  }
}
