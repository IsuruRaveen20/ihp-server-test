<?php

namespace Drupal\ihp_project_validation\Form;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Datetime\DrupalDateTime;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Form validation handler for Project content type date fields.
 */
class ProjectDateValidationForm {
  use StringTranslationTrait;

  /**
   * Validates the date fields based on project status.
   *
   * @param array $form
   *   The form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state object.
   */
  public static function validateDateFields(array &$form, FormStateInterface $form_state) {
    $status_value = $form_state->getValue(['field_status', 0, 'target_id']);
    $date_range = $form_state->getValue('field_date_range');

    // Debug logging
    \Drupal::logger('ihp_project_validation')
      ->debug('Status value: @status, Date range: @date_range', [
        '@status' => $status_value,
        '@date_range' => print_r($date_range, TRUE)
      ]);

    if (empty($status_value)) {
      return;
    }

    // Get the status term name for comparison
    $status_term = self::getStatusTermName($status_value);
    
    if ($status_term === 'ongoing') {
      self::validateOngoingStatus($form_state, $date_range);
    }
    elseif ($status_term === 'completed') {
      self::validateCompletedStatus($form_state, $date_range);
    }
  }

  /**
   * Validates date fields when status is "ongoing".
   *
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state object.
   * @param mixed $date_range
   *   The date range field values.
   */
  protected static function validateOngoingStatus(FormStateInterface $form_state, $date_range) {
    // For ongoing status, we only care about the start date not being in the future
    // End date can be empty/null (which is what we want)
    
    if (empty($date_range) || !isset($date_range[0])) {
      return;
    }

    // Check start date if it exists
    if (isset($date_range[0]['value']) && !empty($date_range[0]['value'])) {
      $start_date = self::extractDateValue($date_range[0]['value']);
      
      if ($start_date) {
        $today = new DrupalDateTime('today');
        
        if ($start_date > $today) {
          $form_state->setErrorByName(
            'field_date_range][0][value][date',
            new TranslatableMarkup('Start date cannot be in the future. Please select today or a previous date.')
          );
        }
      }
    }
  }

  /**
   * Validates date fields when status is "completed".
   *
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state object.
   * @param mixed $date_range
   *   The date range field values.
   */
  protected static function validateCompletedStatus(FormStateInterface $form_state, $date_range) {
    // Only validate if we have date range data
    if (empty($date_range) || !isset($date_range[0])) {
      return;
    }

    // Both start and end dates are required for completed status
    $start_date = null;
    $end_date = null;

    // Extract start date
    if (isset($date_range[0]['value']) && !empty($date_range[0]['value'])) {
      $start_date = self::extractDateValue($date_range[0]['value']);
    }

    // Extract end date
    if (isset($date_range[0]['end_value']) && !empty($date_range[0]['end_value'])) {
      $end_date = self::extractDateValue($date_range[0]['end_value']);
    }

    // Validate start date is not in the future (same rule for both statuses)
    if ($start_date) {
      $today = new DrupalDateTime('today');
      
      if ($start_date > $today) {
        $form_state->setErrorByName(
          'field_date_range][0][value][date',
          new TranslatableMarkup('Start date cannot be in the future. Please select today or a previous date.')
        );
        return;
      }
    }

    // Validate end date is not in the future (same rule as start date)
    if ($end_date) {
      $today = new DrupalDateTime('today');
      
      if ($end_date > $today) {
        $form_state->setErrorByName(
          'field_date_range][0][end_value][date',
          new TranslatableMarkup('End date cannot be in the future. Please select today or a previous date.')
        );
        return;
      }
    }

    // Only validate end date logic if both dates are provided
    if ($start_date && $end_date) {
      // Validate end date is not before start date
      if ($end_date < $start_date) {
        $form_state->setErrorByName(
          'field_date_range][0][end_value][date',
          new TranslatableMarkup('For Completed status, the End date cannot be before the Start date.')
        );
      }
    }
    // If dates are missing, let Drupal's core validation handle required field errors
  }

  /**
   * Helper method to extract date value from various formats.
   *
   * @param mixed $date_value
   *   The date value (can be DrupalDateTime, string, or array).
   *
   * @return \Drupal\Core\Datetime\DrupalDateTime|null
   *   The extracted date or null if invalid.
   */
  protected static function extractDateValue($date_value) {
    if (is_object($date_value) && method_exists($date_value, 'getTimestamp')) {
      // Already a DrupalDateTime object
      return $date_value;
    }
    elseif (is_string($date_value) && !empty($date_value)) {
      // String date value
      try {
        return new DrupalDateTime($date_value);
      }
      catch (\Exception $e) {
        return null;
      }
    }
    elseif (is_array($date_value) && isset($date_value['date']) && !empty($date_value['date'])) {
      // Array with date key
      try {
        return new DrupalDateTime($date_value['date']);
      }
      catch (\Exception $e) {
        return null;
      }
    }

    return null;
  }

  /**
   * Gets the status term name from the term ID.
   *
   * @param int $term_id
   *   The taxonomy term ID.
   *
   * @return string|null
   *   The term name or null if not found.
   */
  public static function getStatusTermName($term_id) {
    try {
      $term = \Drupal::entityTypeManager()
        ->getStorage('taxonomy_term')
        ->load($term_id);
      
      if ($term) {
        return strtolower(trim($term->label()));
      }
    }
    catch (\Exception $e) {
      // Log the error but don't break validation
      \Drupal::logger('ihp_project_validation')
        ->error('Error loading status term: @error', ['@error' => $e->getMessage()]);
    }

    return null;
  }

  /**
   * Cleans up end date values for ongoing status projects.
   *
   * @param array $form
   *   The form array.
   * @param \Drupal\Core\Form\FormStateInterface $form_state
   *   The form state object.
   */
  public static function cleanupEndDateForOngoing(array &$form, FormStateInterface $form_state) {
    $status_value = $form_state->getValue(['field_status', 0, 'target_id']);
    
    if (empty($status_value)) {
      return;
    }

    // Get the status term name for comparison
    $status_term = self::getStatusTermName($status_value);
    
    if ($status_term === 'ongoing') {
      // Clear end date values for ongoing status
      $form_state->setValue(['field_date_range', 0, 'end_value', 'date'], '');
      $form_state->setValue(['field_date_range', 0, 'end_value', 'time'], '');
      
      // Also clear any default values that might have been set
      if (isset($form['field_date_range']['widget'][0]['end_value']['#default_value'])) {
        $form['field_date_range']['widget'][0]['end_value']['#default_value'] = '';
      }
    }
  }
}
