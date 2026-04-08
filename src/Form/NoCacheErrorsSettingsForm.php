<?php

namespace Drupal\nocache_errors\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\HtmlCommand;
use Drupal\Core\Ajax\InvokeCommand;
use Drupal\Component\Utility\Xss;
use GuzzleHttp\Exception\GuzzleException;
use Drupal\nocache_errors\EventSubscriber\NoCacheErrorsSubscriber;

class NoCacheErrorsSettingsForm extends ConfigFormBase {

  protected function getEditableConfigNames(): array {
    return ['nocache_errors.settings'];
  }

  public function getFormId(): string {
    return 'nocache_errors_settings_form';
  }

  /**
   * Fetch bot list from URL.
   */
  protected function fetchBotListFromUrl(string $url): ?string {
    if (empty($url)) {
      return NULL;
    }

    try {
      $client = \Drupal::httpClient();
      $response = $client->get($url, ['timeout' => 10]);
      $body = (string) $response->getBody();
      return $body !== '' ? $body : NULL;
    }
    catch (GuzzleException $e) {
      \Drupal::logger('nocache_errors')->error(t('Bot list retrieval failed from @url: @message'), [
        '@url' => $url,
        '@message' => $e->getMessage(),
      ]);
      return NULL;
    }
    catch (\Exception $e) {
      \Drupal::logger('nocache_errors')->error(t('Unexpected error during bot list retrieval from @url: @message'), [
        '@url' => $url,
        '@message' => $e->getMessage(),
      ]);
      return NULL;
    }
  }

  /**
   * Merge two bot lists (string multiline) without duplicates.
   */
  protected function mergeBotLists(string $existing, string $fetched): string {
    $lines_existing = array_filter(array_map('trim', preg_split("/\r\n|\n|\r/", $existing)));
    $lines_fetched = array_filter(array_map('trim', preg_split("/\r\n|\n|\r/", $fetched)));

    $lines_existing = array_map(fn($l) => Xss::filterAdmin($l), $lines_existing);
    $lines_fetched = array_map(fn($l) => Xss::filterAdmin($l), $lines_fetched);

    $set = array_fill_keys($lines_existing, TRUE);
    foreach ($lines_fetched as $line) {
      if ($line === '') continue;
      if (!isset($set[$line])) {
        $lines_existing[] = $line;
        $set[$line] = TRUE;
      }
    }

    return implode("\n", $lines_existing);
  }

  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('nocache_errors.settings');

    $form['tabs'] = [
      '#type' => 'vertical_tabs',
      '#default_tab' => 'general',
    ];

    // --- General section ---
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

    // --- Robots section ---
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

    $form['robots']['bot_list_url'] = [
      '#type' => 'url',
      '#title' => $this->t('Bot list URL'),
      '#default_value' => $config->get('bot_list_url') ?? 'https://raw.githubusercontent.com/mitchellkrogza/apache-ultimate-bad-bot-blocker/master/_generator_lists/bad-user-agents.list',
      '#description' => $this->t('URL to fetch the list of blocked User-Agents from (one per line).'),
      '#states' => [
        'visible' => [
          ':input[name="robots[robot_blocking_enabled]"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['robots']['bot_list_auto_update'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable automatic bot list updates'),
      '#default_value' => $config->get('bot_list_auto_update'),
      '#description' => $this->t('If enabled, the bot list will be updated automatically via cron.'),
      '#states' => [
        'visible' => [
          ':input[name="robots[robot_blocking_enabled]"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['robots']['bot_list_update_frequency'] = [
      '#type' => 'number',
      '#title' => $this->t('Update frequency (in days)'),
      '#default_value' => $config->get('bot_list_update_frequency') ?? 1,
      '#min' => 1,
      '#description' => $this->t('How often to update the bot list automatically.'),
      '#states' => [
        'visible' => [
          ':input[name="robots[robot_blocking_enabled]"]' => ['checked' => TRUE],
          ':input[name="robots[bot_list_auto_update]"]' => ['checked' => TRUE],
        ],
      ],
    ];

    // --- Textarea avec bouton AJAX ---
    $form['robots']['blocked_robots_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'nocache-errors-blocked-robots-wrapper'],
    ];
    $form['robots']['blocked_robots_wrapper']['blocked_robots'] = [
      '#type' => 'textarea',
      '#title' => $this->t('List of robots to block'),
      '#default_value' => $config->get('blocked_robots') ?: '',
      '#rows' => 10,
      '#attributes' => ['id' => 'blocked-robots-textarea'], // ID fixe
    ];
    $form['robots']['blocked_robots_wrapper']['import_from_url'] = [
      '#type' => 'button',
      '#name' => 'robots_import_from_url',
      '#value' => $this->t('Import from URL'),
      '#ajax' => [
        'callback' => '::importBotListAjax',
        'event' => 'click',
        'progress' => [
          'type' => 'throbber',
          'message' => $this->t('Import in progress...'),
        ],
      ],
    ];

    // --- IP Blocking section ---
    $form['ip_blocking'] = [
      '#type' => 'details',
      '#title' => $this->t('IP blocking'),
      '#group' => 'tabs',
      '#open' => FALSE,
      '#tree' => TRUE,
    ];

    $form['ip_blocking']['ip_blocking_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Block specific IPs'),
      '#default_value' => $config->get('ip_blocking_enabled'),
      '#description' => $this->t('If enabled, IPs and CIDR ranges listed below will be blocked.'),
    ];

    $form['ip_blocking']['ip_list_url'] = [
      '#type' => 'url',
      '#title' => $this->t('IP blocklist URL'),
      '#default_value' => $config->get('ip_list_url') ?? 'https://raw.githubusercontent.com/duggytuxy/Data-Shield_IPv4_Blocklist/refs/heads/main/prod_data-shield_ipv4_blocklist.txt',
      '#description' => $this->t('URL to fetch the list of blocked IPs/CIDR ranges from (one per line).'),
      '#states' => [
        'visible' => [
          ':input[name="ip_blocking[ip_blocking_enabled]"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['ip_blocking']['ip_list_auto_update'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable automatic IP list updates'),
      '#default_value' => $config->get('ip_list_auto_update'),
      '#description' => $this->t('If enabled, the IP list will be updated automatically via cron.'),
      '#states' => [
        'visible' => [
          ':input[name="ip_blocking[ip_blocking_enabled]"]' => ['checked' => TRUE],
        ],
      ],
    ];

    $form['ip_blocking']['ip_list_update_frequency'] = [
      '#type' => 'number',
      '#title' => $this->t('Update frequency (in days)'),
      '#default_value' => $config->get('ip_list_update_frequency') ?? 1,
      '#min' => 1,
      '#description' => $this->t('How often to update the IP list automatically.'),
      '#states' => [
        'visible' => [
          ':input[name="ip_blocking[ip_blocking_enabled]"]' => ['checked' => TRUE],
          ':input[name="ip_blocking[ip_list_auto_update]"]' => ['checked' => TRUE],
        ],
      ],
    ];

    // --- Textarea avec bouton AJAX ---
    $form['ip_blocking']['blocked_ips_wrapper'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'nocache-errors-blocked-ips-wrapper'],
    ];
    $form['ip_blocking']['blocked_ips_wrapper']['blocked_ips'] = [
      '#type' => 'textarea',
      '#title' => $this->t('List of IPs/CIDR to block'),
      '#default_value' => $config->get('blocked_ips') ?: '',
      '#rows' => 10,
      '#attributes' => ['id' => 'blocked-ips-textarea'],
      '#description' => $this->t('Enter one IP address or CIDR range per line. Examples: 192.168.1.1 or 192.168.0.0/24 or 2001:db8::1 or 2001:db8::/32'),
    ];
    $form['ip_blocking']['blocked_ips_wrapper']['import_from_url'] = [
      '#type' => 'button',
      '#name' => 'ips_import_from_url',
      '#value' => $this->t('Import from URL'),
      '#ajax' => [
        'callback' => '::importIpListAjax',
        'event' => 'click',
        'progress' => [
          'type' => 'throbber',
          'message' => $this->t('Import in progress...'),
        ],
      ],
    ];

    // --- Cache Control section ---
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

    // --- Appearance section ---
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

    // --- Font settings ---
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

    // --- Error messages section ---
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

  /**
   * Callback AJAX pour importer la liste depuis l'URL.
   */
  public function importBotListAjax(array &$form, FormStateInterface $form_state) {
    $response = new AjaxResponse();
    $input = $form_state->getUserInput();

    $url = trim((string) ($input['robots']['bot_list_url'] ?? $form_state->getValue(['robots', 'bot_list_url']) ?? ''));
    if ($url === '') {
      \Drupal::messenger()->addError($this->t('Please provide a URL.'));
      return $response;
    }

    $fetched = $this->fetchBotListFromUrl($url);
    if ($fetched === NULL) {
      \Drupal::messenger()->addError($this->t('Could not retrieve the list from @url.', ['@url' => $url]));
      return $response;
    }

    // Use raw user input first to preserve unsaved textarea changes.
    $existing = (string) ($input['robots']['blocked_robots_wrapper']['blocked_robots']
      ?? $form_state->getValue(['robots', 'blocked_robots_wrapper', 'blocked_robots'])
      ?? '');
    $merged = $this->mergeBotLists($existing, $fetched);

    $response->addCommand(new InvokeCommand('#blocked-robots-textarea', 'val', [$merged]));
    \Drupal::messenger()->addStatus($this->t('The list has been imported and merged. Remember to save the configuration.'));

    return $response;
  }

  /**
   * AJAX callback for importing IP list.
   */
  public function importIpListAjax(array &$form, FormStateInterface $form_state) {
    $response = new AjaxResponse();

    $url = $form_state->getValue(['ip_blocking', 'ip_list_url']) ?? '';
    if (empty($url)) {
      \Drupal::messenger()->addError($this->t('Please provide a URL.'));
      return $response;
    }

    $ipBlockingService = \Drupal::service('nocache_errors.ip_blocking');
    $fetched = $ipBlockingService->fetchIpListFromUrl($url);
    if ($fetched === NULL) {
      \Drupal::messenger()->addError($this->t('Could not retrieve the list from @url.', ['@url' => $url]));
      return $response;
    }

    // Get the current textarea content
    $existing = $form_state->getValue(['ip_blocking', 'blocked_ips_wrapper', 'blocked_ips']) ?? '';
    $merged = $ipBlockingService->mergeIpLists($existing, $fetched);

    // Update only the textarea value
    $response->addCommand(new InvokeCommand('#blocked-ips-textarea', 'val', [$merged]));

    \Drupal::messenger()->addStatus($this->t('The IP list has been imported and merged. Remember to save the configuration.'));

    return $response;
  }


  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $config = $this->config('nocache_errors.settings');

    // --- General settings ---
    $config->set('error_nocache_enabled', $form_state->getValue(['general', 'error_nocache_enabled']));

    // --- Robots ---
    $config->set('robot_blocking_enabled', $form_state->getValue(['robots', 'robot_blocking_enabled']));
    $config->set('bot_list_url', $form_state->getValue(['robots', 'bot_list_url']));
    $config->set('bot_list_auto_update', $form_state->getValue(['robots', 'bot_list_auto_update']));
    $config->set('bot_list_update_frequency', $form_state->getValue(['robots', 'bot_list_update_frequency']));
    $config->set('blocked_robots', $form_state->getValue(['robots', 'blocked_robots_wrapper', 'blocked_robots']));

    // --- IP Blocking ---
    $config->set('ip_blocking_enabled', $form_state->getValue(['ip_blocking', 'ip_blocking_enabled']));
    $config->set('ip_list_url', $form_state->getValue(['ip_blocking', 'ip_list_url']));
    $config->set('ip_list_auto_update', $form_state->getValue(['ip_blocking', 'ip_list_auto_update']));
    $config->set('ip_list_update_frequency', $form_state->getValue(['ip_blocking', 'ip_list_update_frequency']));
    $config->set('blocked_ips', $form_state->getValue(['ip_blocking', 'blocked_ips_wrapper', 'blocked_ips']));

    // Clear the IP cache when configuration is saved
    \Drupal::service('nocache_errors.ip_blocking')->clearCache();

    // --- Cache Control ---
    $config->set('nocache_url_patterns', $form_state->getValue(['cache_control', 'nocache_url_patterns']));
    $config->set('query_ignore', $form_state->getValue(['cache_control', 'query_ignore']));

    // --- Appearance ---
    $appearance_values = $form_state->getValue('appearance');
    $config->set('logo', $appearance_values['logo']);
    $config->set('font', $appearance_values['font']);

    $config->set('colors', [
      'background_color' => $appearance_values['background_color'],
      'title_color' => $appearance_values['title_color'],
      'text_color' => $appearance_values['text_color'],
      'title_shadow_color' => $appearance_values['title_shadow_color'],
      'link_color' => $appearance_values['link_color'],
    ]);

    // --- Error messages ---
    $errors_values = $form_state->getValue('errors');
    $error_codes = [401, 403, 404, 500, 503];
    foreach ($error_codes as $code) {
      $config
        ->set("errors.{$code}.title", $errors_values[$code]['title'])
        ->set("errors.{$code}.message", $errors_values[$code]['message']);
    }

    $config->save();

    parent::submitForm($form, $form_state);
  }

}
