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

    $form['features']['logo_path'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Custom logo path for error pages'),
      '#description' => $this->t('Enter the path to a custom logo image (e.g., /themes/custom/mytheme/logo-error.svg). Leave empty to use the default site logo.'),
      '#default_value' => $config->get('logo_path') ?? '',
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

    $form['error_pages'] = [
      '#type' => 'vertical_tabs',
      '#title' => $this->t('Custom Error Page Content'),
      '#description' => $this->t('Configure the title and message for specific HTTP error codes.'),
    ];

    $form['color_settings'] = [
      '#type' => 'details',
      '#title' => $this->t('Error Page Color Settings'),
      '#group' => 'error_pages',
    ];

    $form['color_settings']['background_color'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Background Color'),
      '#default_value' => $config->get('colors.background_color') ?? '#ffd1ca',
      '#description' => $this->t('Enter a hex color code (e.g., #RRGGBB).'),
    ];
    $form['color_settings']['text_color'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Text Color'),
      '#default_value' => $config->get('colors.text_color') ?? '#e3ffb8',
      '#description' => $this->t('Enter a hex color code.'),
    ];
    $form['color_settings']['title_shadow_color'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Title Shadow Color'),
      '#default_value' => $config->get('colors.title_shadow_color') ?? '#d8afe1',
      '#description' => $this->t('Enter a hex color code.'),
    ];
    $form['color_settings']['link_color'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Link Color'),
      '#default_value' => $config->get('colors.link_color') ?? '#733388',
      '#description' => $this->t('Enter a hex color code.'),
    ];

    $error_codes = [401, 403, 404, 500, 503];
    $default_error_data = [
      401 => [
        'title' => $this->t('Accès non autorisé'),
        'message' => $this->t('Vous n\'êtes pas autorisé à accéder à cette ressource. Veuillez vous connecter ou vérifier vos identifiants.'),
      ],
      403 => [
        'title' => $this->t('Accès refusé'),
        'message' => $this->t('Vous n\'avez pas la permission d\'accéder à cette page.'),
      ],
      404 => [
        'title' => $this->t('Page introuvable'),
        'message' => $this->t('La page que vous recherchez n\'existe pas ou a été déplacée.'),
      ],
      500 => [
        'title' => $this->t('Erreur interne du serveur'),
        'message' => $this->t('Une erreur inattendue est survenue sur le serveur. Veuillez réessayer plus tard.'),
      ],
      503 => [
        'title' => $this->t('Service indisponible'),
        'message' => $this->t('Le service est temporairement indisponible en raison d\'une maintenance ou d\'une surcharge. Veuillez réessayer dans quelques instants.'),
      ],
    ];

    foreach ($error_codes as $code) {
      $form['error_pages']['error_' . $code] = [
        '#type' => 'details',
        '#title' => $this->t('Error @code', ['@code' => $code]),
        '#group' => 'error_pages',
      ];
      $form['error_pages']['error_' . $code]['title_' . $code] = [
        '#type' => 'textfield',
        '#title' => $this->t('Title for @code error', ['@code' => $code]),
        '#default_value' => $config->get('errors.' . $code . '.title') ?? ($default_error_data[$code]['title'] ?? ''),
        '#placeholder' => $default_error_data[$code]['title'] ?? $this->t('Error @code', ['@code' => $code]),
      ];
      $form['error_pages']['error_' . $code]['message_' . $code] = [
        '#type' => 'textarea',
        '#title' => $this->t('Message for @code error', ['@code' => $code]),
        '#default_value' => $config->get('errors.' . $code . '.message') ?? ($default_error_data[$code]['message'] ?? ''),
        '#placeholder' => $default_error_data[$code]['message'] ?? $this->t('An error has occurred.'),
      ];
    }

    return parent::buildForm($form, $form_state);
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $config = $this->config('nocache_errors.settings');

    $config
      ->set('error_nocache_enabled', $form_state->getValue('error_nocache_enabled'))
      ->set('robot_blocking_enabled', $form_state->getValue('robot_blocking_enabled'))
      ->set('logo_path', $form_state->getValue('logo_path'))
      ->set('blocked_robots', $form_state->getValue('blocked_robots'))
      ->set('colors.background_color', $form_state->getValue('background_color'))
      ->set('colors.text_color', $form_state->getValue('text_color'))
      ->set('colors.title_shadow_color', $form_state->getValue('title_shadow_color'))
      ->set('colors.link_color', $form_state->getValue('link_color'));

    $error_codes = [401, 403, 404, 500, 503];
    foreach ($error_codes as $code) {
      $config->set('errors.' . $code . '.title', $form_state->getValue('title_' . $code));
      $config->set('errors.' . $code . '.message', $form_state->getValue('message_' . $code));
    }

    $config->save();

    parent::submitForm($form, $form_state);
  }

}