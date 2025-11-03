<?php

/**
 * @file
 * Set up variables to be placed within the template (.html.twig) files.
 *
 * The variables set up here apply to both templates (.html.twig) files and
 * functions (theme_HOOK). These are also used for providing
 * @link https://www.drupal.org/node/2354645 Twig Template naming conventions @endlink.
 *
 * @see process.inc
 */

 /**
 * Implements template_preprocess_paragraph().
 *
 * Extract Color Pickr field value safely to avoid render array issues.
 * Processes page_banner paragraphs (works for any view mode or direct includes).
 */
function ihp_theme_preprocess_paragraph(array &$variables) {
    $paragraph = $variables['paragraph'] ?? NULL;
    
    // Process page_banner paragraphs
    if ($paragraph && $paragraph->bundle() === 'page_banner') {
      if ($paragraph->hasField('field_banner_overlay_color')) {
        $field = $paragraph->get('field_banner_overlay_color');
        
        if (!$field->isEmpty()) {
          // Get the first field item
          $field_item = $field->first();
          
          if ($field_item) {
            // Color Pickr stores the value - get the raw value
            $color_value = $field_item->getValue();
            
            // Extract the color value - Color Pickr typically stores it in 'value' key
            $color = NULL;
            if (is_array($color_value) && isset($color_value['value'])) {
              $color = $color_value['value'];
            }
            elseif (is_array($color_value) && isset($color_value['color'])) {
              $color = $color_value['color'];
            }
            elseif (is_string($color_value)) {
              $color = $color_value;
            }
            else {
              // Fallback: try to get it as a string representation
              $color = $field_item->getString();
            }
            
            // Ensure the color has # prefix if it's a hex color without it
            if ($color && !empty($color) && strpos($color, '#') !== 0 && preg_match('/^[0-9A-Fa-f]{6}$/', $color)) {
              $color = '#' . $color;
            }
            
            $variables['banner_overlay_color'] = $color;
          }
        }
        
        // CRITICAL: Remove the Color Pickr field from content array to prevent render errors
        // This field cannot be rendered through Drupal's formatter - it causes render array errors
        if (isset($variables['content']['field_banner_overlay_color'])) {
          unset($variables['content']['field_banner_overlay_color']);
        }
      }
    }
  }
/**
 * Implements template_preprocess_page().
 */
/* -- Delete this line if you want to use this function
function STARTERKIT_preprocess_page(&$variables) {
}
// */

/**
 * Implements template_preprocess_block().
 */
/* -- Delete this line if you want to use this function
function STARTERKIT_preprocess_block(&$variables) {
}
// */

/**
 * Implements template_preprocess_breadcrumb().
 */
/* -- Delete this line if you want to use this function
function STARTERKIT_preprocess_breadcrumb(&$variables) {
}
// */

/**
 * Implements template_preprocess_details().
 */
/* -- Delete this line if you want to use this function
function STARTERKIT_preprocess_details(&$variables) {
}
// */

/**
 * Implements hook_preprocess_HOOK() for feed-icon.html.twig.
 */
/* -- Delete this line if you want to use this function
function STARTERKIT_preprocess_feed_icon(&$variables) {
}
// */

/**
 * Implements template_preprocess_form_element().
 */
/* -- Delete this line if you want to use this function
function STARTERKIT_preprocess_form_element(&$variables) {
}
// */

/**
 * Implements template_preprocess_form_element() for form-element--advanced.html.twig.
 */
/* -- Delete this line if you want to use this function
function STARTERKIT_preprocess_form_element__advanced(&$variables) {
}
// */

/**
 * Implements template_preprocess_links() for links--dropbutton.html.twig.
 */
/* -- Delete this line if you want to use this function
function STARTERKIT_preprocess_links__dropbutton(&$variables) {
}
// */

/**
 * Implements template_preprocess_menu_local_action().
 */
/* -- Delete this line if you want to use this function
function STARTERKIT_preprocess_menu_local_action(&$variables) {
}
// */

/**
 * Implements hook_preprocess_HOOK() for menu-local-tasks.html.twig.
 */
/* -- Delete this line if you want to use this function
function STARTERKIT_preprocess_menu_local_tasks(&$variables) {
}
// */

/**
 * Implements hook_preprocess_HOOK() for menu--navbar.html.twig
 */
/* -- Delete this line if you want to use this function
function STARTERKIT_preprocess_menu__navbar(&$variables) {
}
// */

/**
 * Implements hook_preprocess_HOOK() for menu--offcanvas.html.twig
 */
/* -- Delete this line if you want to use this function
function STARTERKIT_preprocess_menu__offcanvas(&$variables) {
}
// */
