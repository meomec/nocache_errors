<?php

namespace Drupal\nocache_errors\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

use Drupal\nocache_errors\EventSubscriber\NoCacheErrorsSubscriber;

class NoCacheErrorsSettingsForm extends ConfigFormBase {

  protected function getEditableConfigNames(): array {
    return ['nocache_errors.settings'];
  }

  public function getFormId(): string {
    return 'nocache_errors_settings_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('nocache_errors.settings');

    $form['tabs'] = [
      '#type' => 'vertical_tabs',
      '#default_tab' => 'general',
    ];

    // General section
    $form['general'] = [
      '#type' => 'details',
      '#title' => $this->t('General settings'),
      '#group' => 'tabs',
      '#open' => TRUE,
      '#tree' => TRUE,
    ];

    $form['general']['error_nocache_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Disable cache for error pages'),
      '#default_value' => $config->get('error_nocache_enabled'),
      '#description' => $this->t('If enabled, error pages will never be cached.'),
    ];

    // Robots section
    $form['robots'] = [
      '#type' => 'details',
      '#title' => $this->t('Robot protection'),
      '#group' => 'tabs',
      '#open' => FALSE,
      '#tree' => TRUE,
    ];

    $form['robots']['robot_blocking_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Block malicious robots'),
      '#default_value' => $config->get('robot_blocking_enabled'),
      '#description' => $this->t('If enabled, robots listed below will be blocked.'),
    ];

    $form['robots']['blocked_robots'] = [
      '#type' => 'textarea',
      '#title' => $this->t('List of robots to block'),
      '#default_value' => $config->get('blocked_robots') ?: "AhrefsBot\nSemrushBot\nMJ12bot\nPetalBot\nBLEXBot",
      '#description' => $this->t('One robot per line. Names are case-sensitive. Example: AhrefsBot'),
      '#rows' => 10,
      '#states' => [
        'visible' => [
          ':input[name="robot_blocking_enabled"]' => ['checked' => TRUE],
        ],
      ],
    ];

    // Cache Control section
    $form['cache_control'] = [
      '#type' => 'details',
      '#title' => $this->t('Cache Control'),
      '#group' => 'tabs',
      '#open' => FALSE,
      '#tree' => TRUE,
    ];

    $form['cache_control']['nocache_url_patterns'] = [
      '#type' => 'textarea',
      '#title' => $this->t('URL patterns to never cache'),
      '#default_value' => $config->get('nocache_url_patterns') ?? '',
      '#description' => $this->t('Enter one regular expression pattern per line. If a URL matches any pattern, its caching will be disabled. Example: ^/search.*'),
      '#rows' => 5,
    ];

    $query_ignore = $config->get('query_ignore');

    $form['cache_control']['query_ignore']['enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Ignore query parameters'),
      '#default_value' => $query_ignore['enabled'] ?? FALSE,
      '#description' => $this->t('Enable to ignore certain query parameters for caching.'),
    ];

    $form['cache_control']['query_ignore']['parameters'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Query parameters'),
      '#default_value' => $query_ignore['parameters'] ?? '',
      '#description' => $this->t('List of query parameters to exclude or include (one parameter per line).'),
      '#states' => [
        'visible' => [
          ':input[name="cache_control[query_ignore][enabled]"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['cache_control']['query_ignore']['action'] = [
      '#type' => 'radios',
      '#title' => $this->t('Ignore action'),
      '#options' => [
        'exclude' => $this->t('Exclude these query parameters from cache key'),
        'include' => $this->t('Include only these query parameters in the cache key'),
      ],
      '#default_value' => $query_ignore['action'] ?? 'exclude',
      '#states' => [
        'visible' => [
          ':input[name="cache_control[query_ignore][enabled]"]' => ['checked' => TRUE],
        ],
      ],
    ];

    // Appearance section
    $form['appearance'] = [
      '#type' => 'details',
      '#title' => $this->t('Appearance'),
      '#group' => 'tabs',
      '#open' => FALSE,
      '#tree' => TRUE,
    ];

    $form['appearance']['logo'] = [
      '#type' => 'details',
      '#title' => $this->t('Logo settings'),
      '#open' => TRUE,
    ];

    $logo = $config->get('logo');

    $form['appearance']['logo']['path'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Logo path'),
      '#default_value' => $logo['path'] ?? '',
      '#description' => $this->t('Path to the logo to display on error pages. Leave empty to use the theme\'s logo.'),
    ];

    $form['appearance']['logo']['size'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Logo size'),
      '#default_value' => $logo['size'] ?? '15rem',
      '#description' => $this->t('Size(in rem) of the logo to display on error pages.'),
    ];

    // Nouvelle sous-section pour les polices
    $form['appearance']['font'] = [
      '#type' => 'details',
      '#title' => $this->t('Font settings'),
      '#open' => TRUE,
    ];

    $font = $config->get('font');

    $form['appearance']['font']['google_fonts_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Google Fonts URL'),
      '#default_value' => $font['google_fonts_url'] ?? 'https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap',
      '#description' => $this->t('URL of the Google Fonts to use on error pages. Leave empty to disable.'),
    ];

    $form['appearance']['font']['font_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Font name'),
      '#default_value' => $font['font_name'] ?? 'Roboto',
      '#description' => $this->t('Name of the font to use (example: Roboto). Must match the font loaded via Google Fonts URL.'),
    ];

    $colors = $config->get('colors');

    $form['appearance']['background_color'] = [
      '#type' => 'color',
      '#title' => $this->t('Background color'),
      '#default_value' => $colors['background_color'] ?? '#ffd1ca',
    ];

    $form['appearance']['title_color'] = [
      '#type' => 'color',
      '#title' => $this->t('Title color'),
      '#default_value' => $colors['title_color'] ?? '#e3ffb8',
    ];

    $form['appearance']['text_color'] = [
      '#type' => 'color',
      '#title' => $this->t('Text color'),
      '#default_value' => $colors['text_color'] ?? '#733388',
    ];

    $form['appearance']['title_shadow_color'] = [
      '#type' => 'color',
      '#title' => $this->t('Title shadow color'),
      '#default_value' => $colors['title_shadow_color'] ?? '#d8afe1',
    ];

    $form['appearance']['link_color'] = [
      '#type' => 'color',
      '#title' => $this->t('Link color'),
      '#default_value' => $colors['link_color'] ?? '#733388',
    ];

    // Error messages section
    $form['errors'] = [
      '#type' => 'details',
      '#title' => $this->t('Error messages'),
      '#group' => 'tabs',
      '#open' => FALSE,
      '#tree' => TRUE,
    ];

    $default_error_data = NoCacheErrorsSubscriber::getDefaultErrorData();

    $error_codes = [401, 403, 404, 500, 503];

    foreach ($error_codes as $code) {
      $form['errors'][$code] = [
        '#type' => 'details',
        '#title' => $this->t('Error @code', ['@code' => $code]),
        '#open' => FALSE,
      ];

      $form['errors'][$code]['title'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Title'),
        '#default_value' => $config->get("errors.{$code}.title"),
        '#description' => $this->t('Leave empty to use the default title.'),
        '#placeholder' => $default_error_data[$code]['title'],
      ];

      $form['errors'][$code]['message'] = [
        '#type' => 'textarea',
        '#title' => $this->t('Message'),
        '#default_value' => $config->get("errors.{$code}.message"),
        '#description' => $this->t('Leave empty to use the default message.'),
        '#placeholder' => $default_error_data[$code]['message'],
        '#rows' => 3,
      ];
    }

    return parent::buildForm($form, $form_state);
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $config = $this->config('nocache_errors.settings');

    // General settings
    $config->set('error_nocache_enabled', $form_state->getValue(['general', 'error_nocache_enabled']));

    // Robots
    $config->set('robot_blocking_enabled', $form_state->getValue(['robots', 'robot_blocking_enabled']));
    $config->set('blocked_robots', $form_state->getValue(['robots', 'blocked_robots']));

    // Cache Control
    $config->set('nocache_url_patterns', $form_state->getValue(['cache_control', 'nocache_url_patterns']));
    $config->set('query_ignore', $form_state->getValue(['cache_control', 'query_ignore']));

    // Apparence
    $appearance_values = $form_state->getValue('appearance');
    $config->set('logo', $appearance_values['logo']);
    $config->set('font', $appearance_values['font']);

    // Couleurs
    $config->set('colors', [
      'background_color' => $appearance_values['background_color'],
      'title_color' => $appearance_values['title_color'],
      'text_color' => $appearance_values['text_color'],
      'title_shadow_color' => $appearance_values['title_shadow_color'],
      'link_color' => $appearance_values['link_color'],
    ]);

    // Messages d'erreur
    $error_codes = [401, 403, 404, 500, 503];
    $errors_values = $form_state->getValue('errors');
    foreach ($error_codes as $code) {
      $config
        ->set("errors.{$code}.title", $errors_values[$code]['title'])
        ->set("errors.{$code}.message", $errors_values[$code]['message']);
    }

    $config->save();

    parent::submitForm($form, $form_state);
  }

}
