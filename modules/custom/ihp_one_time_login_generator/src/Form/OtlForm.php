<?php

namespace Drupal\ihp_Øone_time_login_generator\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\user\Entity\User;

/**
 * Password-protected OTL generator form.
 */
class OtlForm extends FormBase {

  public function getFormId() {
    return 'otl_generator_form';
  }

  /**
   * {@inheritdoc}
   *
   * @param int $uid
   *   The user ID from the route.
   */
  public function buildForm(array $form, FormStateInterface $form_state, $uid = NULL) {
    $form_state->set('target_uid', $uid);

    $form['password'] = [
      '#type' => 'password',
      '#title' => $this->t('Shared secret'),
      '#required' => TRUE,
    ];

    // After successful submit we store the link in form state and rebuild.
    if ($form_state->get('otl_link')) {
      $form['link'] = [
        '#type' => 'markup',
        '#markup' => '<p><strong>' . $this->t('One-time-login link:') .
          '</strong> <a href="' . $form_state->get('otl_link') . '" target="_blank">' .
          $form_state->get('otl_link') . '</a></p>',
      ];
    }

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Generate'),
    ];

    return $form;
  }

  public function validateForm(array &$form, FormStateInterface $form_state) {
    $submitted_pass = $form_state->getValue('password');
    $stored_pass = $this->config('ihp_one_time_login_generator.settings')->get('access_password');

    if ($submitted_pass !== $stored_pass) {
      $form_state->setErrorByName('password', $this->t('Incorrect password.'));
    }
  }

  public function submitForm(array &$form, FormStateInterface $form_state) {
    $uid = (int) $form_state->get('target_uid');
    if (!$account = User::load($uid)) {
      $this->messenger()->addError($this->t('User %uid not found.', ['%uid' => $uid]));
      return;
    }

    // Core helper that builds a fresh OTL URL good for 24 h by default.
    $url = user_pass_reset_url($account);
    //  [oai_citation:0‡api.drupal.org](https://api.drupal.org/api/drupal/core%21modules%21user%21user.module/function/user_pass_reset_url/11.x?utm_source=chatgpt.com)

    $form_state->set('otl_link', $url);
    $form_state->setRebuild();
  }

}
