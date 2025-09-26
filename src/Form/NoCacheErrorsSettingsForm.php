<?php

namespace Drupal\nocache_errors\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

class NoCacheErrorsSettingsForm extends ConfigFormBase {

  protected function getEditableConfigNames(): array {
    return ['nocache_errors.settings'];
  }

  public function getFormId(): string {
    return 'nocache_errors_settings_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('nocache_errors.settings');

    $form['features'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Features'),
    ];

    $form['features']['error_nocache_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Disable caching for 4xx/5xx errors'),
      '#default_value' => $config->get('error_nocache_enabled') ?? TRUE,
    ];

    $form['features']['robot_blocking_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable robot blocking'),
      '#default_value' => $config->get('robot_blocking_enabled') ?? TRUE,
    ];

    $form['blocked_robots'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Blocked robots'),
      '#description' => $this->t('One User-Agent per line. These bots will get a 403 response.'),
      '#default_value' => $config->get('blocked_robots') ?? '',
      '#states' => [
        'visible' => [
          ':input[name="robot_blocking_enabled"]' => ['checked' => TRUE],
        ],
      ],
    ];

    return parent::buildForm($form, $form_state);
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('nocache_errors.settings')
      ->set('error_nocache_enabled', $form_state->getValue('error_nocache_enabled'))
      ->set('robot_blocking_enabled', $form_state->getValue('robot_blocking_enabled'))
      ->set('blocked_robots', $form_state->getValue('blocked_robots'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
