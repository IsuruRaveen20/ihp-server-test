<?php

namespace Drupal\ihp_ckeditor_cleanup\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configuration form for IHP CKEditor Cleanup settings.
 */
class AdminConfigForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['ihp_ckeditor_cleanup.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'ihp_ckeditor_cleanup_admin_config';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('ihp_ckeditor_cleanup.settings');

    $form['general'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('General Settings'),
    ];

    $form['general']['enable_auto_cleanup'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable automatic cleanup'),
      '#description' => $this->t('Automatically cleanup temporary files when media is deleted.'),
      '#default_value' => $config->get('enable_auto_cleanup') ?? TRUE,
    ];

    $form['general']['cleanup_threshold'] = [
      '#type' => 'number',
      '#title' => $this->t('Cleanup threshold (seconds)'),
      '#description' => $this->t('How long to wait before cleaning up temporary files (default: 300 seconds = 5 minutes).'),
      '#default_value' => $config->get('cleanup_threshold') ?? 300,
      '#min' => 60,
      '#max' => 3600,
    ];

    $form['ckeditor'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('CKEditor Integration'),
    ];

    $form['ckeditor']['enable_ckeditor_plugin'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable CKEditor plugin'),
      '#description' => $this->t('Enable the CKEditor plugin for automatic file cleanup during upload.'),
      '#default_value' => $config->get('enable_ckeditor_plugin') ?? TRUE,
    ];

    $form['ckeditor']['show_notifications'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show notifications'),
      '#description' => $this->t('Show notifications to users when file cleanup occurs.'),
      '#default_value' => $config->get('show_notifications') ?? TRUE,
    ];

    $form['logging'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Logging'),
    ];

    $form['logging']['enable_logging'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable detailed logging'),
      '#description' => $this->t('Log all file cleanup operations for debugging purposes.'),
      '#default_value' => $config->get('enable_logging') ?? TRUE,
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->config('ihp_ckeditor_cleanup.settings')
      ->set('enable_auto_cleanup', $form_state->getValue('enable_auto_cleanup'))
      ->set('cleanup_threshold', $form_state->getValue('cleanup_threshold'))
      ->set('enable_ckeditor_plugin', $form_state->getValue('enable_ckeditor_plugin'))
      ->set('show_notifications', $form_state->getValue('show_notifications'))
      ->set('enable_logging', $form_state->getValue('enable_logging'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
