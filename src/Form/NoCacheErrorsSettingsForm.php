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

    $form['tabs'] = [
      '#type' => 'vertical_tabs',
      '#default_tab' => 'general',
    ];

    // Section Paramètres généraux
    $form['general'] = [
      '#type' => 'details',
      '#title' => $this->t('Paramètres généraux'),
      '#group' => 'tabs',
      '#open' => TRUE,
    ];

    $form['general']['error_nocache_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Désactiver le cache pour les pages d\'erreur'),
      '#default_value' => $config->get('error_nocache_enabled'),
      '#description' => $this->t('Si activé, les pages d\'erreur ne seront jamais mises en cache.'),
    ];

    // Section Robots
    $form['robots'] = [
      '#type' => 'details',
      '#title' => $this->t('Protection contre les robots'),
      '#group' => 'tabs',
      '#open' => TRUE,
    ];

    $form['robots']['robot_blocking_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Bloquer les robots malveillants'),
      '#default_value' => $config->get('robot_blocking_enabled'),
      '#description' => $this->t('Si activé, les robots listés ci-dessous seront bloqués.'),
    ];

    $form['robots']['blocked_robots'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Liste des robots à bloquer'),
      '#default_value' => $config->get('blocked_robots') ?: "AhrefsBot\nSemrushBot\nMJ12bot\nPetalBot\nBLEXBot",
      '#description' => $this->t('Un robot par ligne. Les noms sont sensibles à la casse. Exemple : AhrefsBot'),
      '#rows' => 10,
      '#states' => [
        'visible' => [
          ':input[name="robot_blocking_enabled"]' => ['checked' => TRUE],
        ],
      ],
    ];

    // Section Apparence
    $form['appearance'] = [
      '#type' => 'details',
      '#title' => $this->t('Apparence'),
      '#group' => 'tabs',
      '#open' => TRUE,
    ];

    $form['appearance']['logo_path'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Chemin du logo'),
      '#default_value' => $config->get('logo_path'),
      '#description' => $this->t('Chemin vers le logo à afficher sur les pages d\'erreur. Laissez vide pour utiliser le logo du thème.'),
    ];

    $form['appearance']['google_fonts_url'] = [
      '#type' => 'textfield',
      '#title' => $this->t('URL Google Fonts'),
      '#default_value' => $config->get('google_fonts_url') ?: 'https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap',
      '#description' => $this->t('URL de la police Google Fonts à utiliser sur les pages d\'erreur. Laissez vide pour désactiver. Exemple: https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap'),
    ];

    $form['appearance']['colors'] = [
      '#type' => 'details',
      '#title' => $this->t('Couleurs'),
      '#open' => TRUE,
    ];

    $form['appearance']['colors']['background_color'] = [
      '#type' => 'color',
      '#title' => $this->t('Couleur de fond'),
      '#default_value' => $config->get('colors.background_color') ?: '#ffd1ca',
    ];

    $form['appearance']['colors']['text_color'] = [
      '#type' => 'color',
      '#title' => $this->t('Couleur du texte'),
      '#default_value' => $config->get('colors.text_color') ?: '#e3ffb8',
    ];

    $form['appearance']['colors']['link_color'] = [
      '#type' => 'color',
      '#title' => $this->t('Couleur des liens'),
      '#default_value' => $config->get('colors.link_color') ?: '#733388',
    ];

    $form['appearance']['colors']['title_shadow_color'] = [
      '#type' => 'color',
      '#title' => $this->t('Couleur de l\'ombre du titre'),
      '#default_value' => $config->get('colors.title_shadow_color') ?: '#d8afe1',
    ];

    // Section Messages d'erreur
    $form['errors'] = [
      '#type' => 'details',
      '#title' => $this->t('Messages d\'erreur'),
      '#group' => 'tabs',
      '#open' => TRUE,
    ];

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

    $error_codes = [401, 403, 404, 500, 503];

    foreach ($error_codes as $code) {
      $form['errors'][$code] = [
        '#type' => 'details',
        '#title' => $this->t('Erreur @code', ['@code' => $code]),
        '#open' => FALSE,
      ];

      $form['errors'][$code]["errors.{$code}.title"] = [
        '#type' => 'textfield',
        '#title' => $this->t('Titre'),
        '#default_value' => $config->get("errors.{$code}.title"),
        '#description' => $this->t('Laissez vide pour utiliser le titre par défaut.'),
        '#placeholder' => $default_error_data[$code]['title'],
      ];

      $form['errors'][$code]["errors.{$code}.message"] = [
        '#type' => 'textarea',
        '#title' => $this->t('Message'),
        '#default_value' => $config->get("errors.{$code}.message"),
        '#description' => $this->t('Laissez vide pour utiliser le message par défaut.'),
        '#placeholder' => $default_error_data[$code]['message'],
        '#rows' => 3,
      ];
    }

    return parent::buildForm($form, $form_state);
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $config = $this->config('nocache_errors.settings');

    // Paramètres généraux
    $config->set('error_nocache_enabled', $form_state->getValue('error_nocache_enabled'));

    // Robots
    $config->set('robot_blocking_enabled', $form_state->getValue('robot_blocking_enabled'));
    $config->set('blocked_robots', $form_state->getValue('blocked_robots'));

    // Apparence
    $config->set('logo_path', $form_state->getValue('logo_path'));
    $config->set('google_fonts_url', $form_state->getValue('google_fonts_url'));

    // Couleurs
    $config
      ->set('colors.background_color', $form_state->getValue(['appearance', 'colors', 'background_color']))
      ->set('colors.text_color', $form_state->getValue(['appearance', 'colors', 'text_color']))
      ->set('colors.link_color', $form_state->getValue(['appearance', 'colors', 'link_color']))
      ->set('colors.title_shadow_color', $form_state->getValue(['appearance', 'colors', 'title_shadow_color']));

    // Messages d'erreur
    $error_codes = [401, 403, 404, 500, 503];
    foreach ($error_codes as $code) {
      $config
        ->set("errors.{$code}.title", $form_state->getValue("errors.{$code}.title"))
        ->set("errors.{$code}.message", $form_state->getValue("errors.{$code}.message"));
    }

    $config->save();

    parent::submitForm($form, $form_state);
  }

}
