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

    $form['blocked_robots'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Blocked robots'),
      '#description' => $this->t('One User-Agent per line. These bots will get a 403 response.'),
      '#default_value' => $config->get('blocked_robots') ?? '',
    ];

    return parent::buildForm($form, $form_state);
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('nocache_errors.settings')
      ->set('blocked_robots', $form_state->getValue('blocked_robots'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
