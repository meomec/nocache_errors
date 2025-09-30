# No Cache Errors

Un module Drupal pour empêcher la mise en cache des pages d'erreur, bloquer les robots indésirables et fournir des pages d'erreur 4xx/5xx entièrement personnalisables.

## Fonctionnalités

*   **Désactivation du cache sur erreur** :
    * Désactive automatiquement le cache de la page (interne et externe) pour toutes les réponses avec un code HTTP 4xx ou 5xx
    * Headers HTTP optimisés (no-cache, no-store, must-revalidate)
    * Gestion intelligente via le KillSwitch de Drupal

*   **Blocage de robots** :
    * Bloque les robots et les crawlers indésirables en se basant sur leur `User-Agent`
    * Les robots bloqués reçoivent une réponse `403 Forbidden`
    * Mise en cache optimisée de la liste des robots
    * Logging détaillé des tentatives d'accès avec IP

*   **Contrôle de cache par URL** :
    *   Désactive la mise en cache pour des URLs spécifiques ou des motifs d'URL définis par l'administrateur.
    *   Utilise des expressions régulières pour une flexibilité maximale.
    *   Applique les en-têtes `no-cache` pour garantir que ces pages ne sont jamais mises en cache.

*   **Pages d'erreur personnalisées** :
    * Contrôle total sur le rendu HTML des pages d'erreur (4xx/5xx)
    * Titres et messages configurables pour chaque code d'erreur (401, 403, 404, 500, 503)
    * Messages par défaut intégrés pour chaque type d'erreur
    * Chemin de logo personnalisable pour les pages d'erreur
    * Couleurs CSS (fond, texte, ombre du titre, liens) entièrement configurables
    * Styles indépendants du thème principal

*   **Système de logging** :
    * Format unifié pour tous les types d'événements
    * Logs des erreurs : `[404] URL inconnue : /page`
    * Logs des robots : `[BOT] Robot bloqué : UserAgent sur /url (ip)`
    * Logs des accès refusés : `[403] Accès refusé à : /admin`
    * Consultation via : `drush ws --type=nocache_errors`

*   **Configuration flexible** :
    * Interface d'administration structurée en sections
    * Paramètres généraux (cache)
    * Apparence (logo, couleurs)
    * Protection des robots (liste configurable)
    * Messages d'erreur personnalisables
    * Chaque fonctionnalité activable indépendamment

## Pourquoi utiliser ce module ?

La mise en cache des pages d'erreur peut poser problème :
- Une page `404 Not Found` mise en cache peut continuer à être servie même après que la page a été créée mais surtout fait gonfler la base (cache_page) démeusurement.
- Une page `500 Server Error` mise en cache peut masquer la résolution d'un bug.

Ce module résout ce problème en s'assurant que les erreurs ne sont jamais mises en cache. De plus, en bloquant les robots malveillants, vous protégez les ressources de votre serveur. Enfin, il vous offre un contrôle esthétique et fonctionnel complet sur l'apparence de vos pages d'erreur, améliorant l'expérience utilisateur même en cas de problème.

## Installation

1.  Placez le module dans le dossier `web/modules/custom` de votre projet Drupal.
2.  Activez le module via l'interface d'administration (`/admin/modules`) ou avec Drush :
    ```bash
    ddev drush en nocache_errors -y
    ```
3.  **Intégration du template d'erreur** : Copiez le fichier `html--error-page.html.twig` depuis le module (`modules/custom/nocache_errors/templates/html--error-page.html.twig`) vers le dossier `templates` de votre thème (par exemple `web/themes/custom/votre_theme/templates/html--error-page.html.twig`).

## Configuration

1.  Rendez-vous sur la page de configuration : `Administration > Configuration > Système > No Cache Errors settings` (ou via l'URL `/admin/config/system/nocache-errors`).
2.  **Section "Paramètres généraux"** :
    *   Activez/désactivez la désactivation du cache sur erreur.
3.  **Section "Protection contre les robots"** :
    *   Ajoutez les `User-Agent` à bloquer (un par ligne).
    *   Activez/désactivez le blocage des robots.
4.  **Section "Cache Control"** :
    *   Listez les motifs d'expressions régulières (un par ligne) pour les URLs dont la mise en cache doit être désactivée. Par exemple, `^/search.*` pour toutes les pages commençant par `/search`.
5.  **Section "Apparence"** :
   *   Configurez les couleurs (fond, texte, ombre du titre, liens) en utilisant des codes hexadécimaux.
   *   Spécifiez un chemin de logo personnalisé pour les pages d'erreur.
7.  **Section "Messages d'erreur"** : Pour chaque code d'erreur (401, 403, 404, 500, 503), personnalisez le titre et le message affichés.

---
