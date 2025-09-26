# No Cache Errors

Un module Drupal pour empêcher la mise en cache des pages d'erreur, bloquer les robots indésirables et fournir des pages d'erreur 4xx/5xx entièrement personnalisables.

## Fonctionnalités

*   **Désactivation du cache sur erreur** : Désactive automatiquement le cache de la page (interne et externe) pour toutes les réponses avec un code HTTP 4xx ou 5xx.
*   **Blocage de robots** : Bloque les robots et les crawlers indésirables en se basant sur leur `User-Agent`. Les robots bloqués reçoivent une réponse `403 Forbidden`.
*   **Pages d'erreur personnalisées** :
    *   Contrôle total sur le rendu HTML des pages d'erreur (4xx/5xx).
    *   Titres et messages configurables pour chaque code d'erreur (401, 403, 404, 500, 503).
    *   Chemin de logo personnalisable pour les pages d'erreur.
    *   Couleurs CSS (fond, texte, ombre du titre, liens) entièrement configurables via l'interface d'administration.
    *   Styles indépendants du thème principal.
*   **Configuration flexible** : Chaque fonctionnalité peut être activée ou désactivée indépendamment via l'interface d'administration.
*   **Haute performance** : Le module est conçu pour être léger et performant, en utilisant les événements du noyau de Symfony (`kernel.request` et `kernel.exception`) pour n'exécuter le code que lorsque c'est strictement nécessaire.

## Pourquoi utiliser ce module ?

La mise en cache des pages d'erreur peut poser problème :
- Une page `404 Not Found` mise en cache peut continuer à être servie même après que la page a été créée.
- Une page `500 Server Error` mise en cache peut masquer la résolution d'un bug.

Ce module résout ce problème en s'assurant que les erreurs ne sont jamais mises en cache. De plus, en bloquant les robots malveillants, vous protégez les ressources de votre serveur. Enfin, il vous offre un contrôle esthétique et fonctionnel complet sur l'apparence de vos pages d'erreur, améliorant l'expérience utilisateur même en cas de problème.

## Installation

1.  Placez le module dans le dossier `web/modules/custom` de votre projet Drupal.
2.  Activez le module via l'interface d'administration (`/admin/modules`) ou avec Drush :
    ```bash
    ddev drush en nocache_errors -y
    ```
3.  **Intégration du template d'erreur** : Copiez le fichier `html--error-page.html.twig` depuis le module (`modules/custom/nocache_errors/templates/html--error-page.html.twig`) vers le dossier `templates` de votre thème (par exemple `web/themes/custom/votre_theme/templates/html--error-page.html.twig`).
4.  **Intégration du `html.html.twig` du thème** : Copiez le fichier `html.html.twig` depuis le module (`modules/custom/nocache_errors/templates/html.html.twig`) vers le dossier `templates` de votre thème (par exemple `web/themes/custom/votre_theme/templates/html.html.twig`). Ce fichier contient la logique conditionnelle nécessaire.

## Configuration

1.  Rendez-vous sur la page de configuration : `Administration > Configuration > Système > No Cache Errors settings` (ou via l'URL `/admin/config/system/nocache-errors`).
2.  **Section "Features"** :
    *   Activez/désactivez la désactivation du cache sur erreur.
    *   Activez/désactivez le blocage des robots.
    *   Spécifiez un chemin de logo personnalisé pour les pages d'erreur.
3.  **Section "Blocked robots"** : Ajoutez les `User-Agent` à bloquer (un par ligne).
4.  **Section "Error Page Color Settings"** : Configurez les couleurs (fond, texte, ombre du titre, liens) en utilisant des codes hexadécimaux.
5.  **Section "Custom Error Page Content"** : Pour chaque code d'erreur (401, 403, 404, 500, 503), personnalisez le titre et le message affichés.

---
*Ce README a été généré par Gemini.*