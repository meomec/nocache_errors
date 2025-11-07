# No Cache Errors

Un module Drupal pour empêcher la mise en cache des pages d'erreur, bloquer les robots indésirables et fournir des pages d'erreur 4xx/5xx entièrement personnalisables.

## Fonctionnalités

*   **Désactivation du Cache sur Erreur** :
    *   Désactive automatiquement le cache de la page (interne et externe) pour toutes les réponses avec un code HTTP 4xx ou 5xx.
    *   En-têtes HTTP optimisés (`no-cache`, `no-store`, `must-revalidate`).
    *   Gestion intelligente via le KillSwitch de Drupal pour une performance optimale.

*   **Blocage de Robots** :
    *   Bloque les robots et les crawlers indésirables en se basant sur leur `User-Agent`.
    *   Les robots bloqués reçoivent une réponse `403 Forbidden`.
    *   Mise en cache optimisée de la liste des robots pour des performances accrues.
    *   Logging détaillé des tentatives d'accès avec IP.

*   **Contrôle Fin du Cache** :
    *   **Par URL** : Désactive la mise en cache pour des URLs spécifiques ou des motifs d'URL (expressions régulières).
    *   **Par Paramètres de Requête** : Ignore certains paramètres de requête (ex: `utm_*`) pour la génération de la clé de cache, améliorant ainsi le taux de succès du cache.

*   **Pages d'Erreur Personnalisées** :
    *   Contrôle total sur le rendu HTML des pages d'erreur (4xx/5xx).
    *   Titres et messages configurables pour chaque code d'erreur (401, 403, 404, 500, 503).
    *   Personnalisation de l'apparence : logo, taille du logo, couleurs (fond, texte, liens), et polices (via Google Fonts).
    *   Styles indépendants du thème principal pour un affichage cohérent.

*   **Système de Logging** :
    *   Format unifié pour tous les types d'événements.
    *   Logs des erreurs : `[404] URL inconnue : /page`
    *   Logs des robots : `[BOT] Robot bloqué : UserAgent sur /url (ip)`
    *   Consultation facile via : `drush ws --type=nocache_errors`

*   **Configuration Flexible** :
    *   Interface d'administration structurée en sections.
    *   Chaque fonctionnalité peut être activée ou désactivée indépendamment.

## Pourquoi utiliser ce module ?

La mise en cache des pages d'erreur peut poser problème :
- Une page `404 Not Found` mise en cache peut continuer à être servie même après que la page a été créée, et surtout, elle peut faire gonfler la base de données (`cache_page`) de manière démesurée.
- Une page `500 Server Error` mise en cache peut masquer la résolution d'un bug.

Ce module résout ces problèmes en s'assurant que les erreurs ne sont jamais mises en cache. De plus, en bloquant les robots malveillants et en optimisant le cache des requêtes, vous protégez et améliorez les performances de votre serveur. Enfin, il vous offre un contrôle esthétique et fonctionnel complet sur l'apparence de vos pages d'erreur, améliorant l'expérience utilisateur même en cas de problème.

## Installation

1.  Placez le module dans le dossier `web/modules/custom` de votre projet Drupal.
2.  Activez le module via l'interface d'administration (`/admin/modules`) ou avec Drush :
    ```bash
    ddev drush en nocache_errors -y
    ```
3.  Videz les caches de Drupal pour que les services et les hooks soient correctement enregistrés :
    ```bash
    ddev drush cr
    ```
4.  **Intégration du template d'erreur** : Pour une personnalisation complète, copiez le fichier `html--error-page.html.twig` depuis le module (`modules/custom/nocache_errors/templates/`) vers le dossier `templates` de votre thème (par exemple `web/themes/custom/votre_theme/templates/`).

## Configuration

1.  Rendez-vous sur la page de configuration : `Administration > Configuration > Système > No Cache Errors settings` (ou via l'URL `/admin/config/system/nocache-errors`).

2.  **Section "Paramètres généraux"** :
    *   Activez/désactivez la désactivation du cache sur erreur.

3.  **Section "Protection contre les robots"** :
    *   Activez/désactivez le blocage des robots.
    *   Ajoutez les `User-Agent` à bloquer (un par ligne).

4.  **Section "Cache Control"** :
    *   **URL patterns** : Listez les motifs d'expressions régulières (un par ligne) pour les URLs dont la mise en cache doit être désactivée.
    *   **Query parameters** : Activez et listez les paramètres de requête à ignorer lors de la génération de la clé de cache (par exemple, `utm_source`, `gclid`).

5.  **Section "Apparence"** :
    *   **Logo** : Spécifiez le chemin et la taille du logo.
    *   **Polices** : Configurez l'URL Google Fonts et le nom de la police.
    *   **Couleurs** : Personnalisez les couleurs du fond, des titres, du texte et des liens.

6.  **Section "Messages d'erreur"** :
    *   Pour chaque code d'erreur (401, 403, 404, 500, 503), personnalisez le titre et le message affichés.

---