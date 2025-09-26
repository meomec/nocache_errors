# No Cache Errors

Un module Drupal pour empêcher la mise en cache des pages d'erreur et pour bloquer les robots indésirables.

## Fonctionnalités

*   **Désactivation du cache sur erreur** : Désactive automatiquement le cache de la page (interne et externe) pour toutes les réponses avec un code HTTP 4xx ou 5xx.
*   **Blocage de robots** : Bloque les robots et les crawlers indésirables en se basant sur leur `User-Agent`. Les robots bloqués reçoivent une réponse `403 Forbidden`.
*   **Configuration flexible** : Chaque fonctionnalité peut être activée ou désactivée indépendamment via l'interface d'administration.
*   **Haute performance** : Le module est conçu pour être léger et performant, en utilisant les événements du noyau de Symfony (`kernel.request` et `kernel.exception`) pour n'exécuter le code que lorsque c'est strictement nécessaire.

## Pourquoi utiliser ce module ?

La mise en cache des pages d'erreur peut poser problème :
- Une page `404 Not Found` mise en cache peut continuer à être servie même après que la page a été créée.
- Une page `500 Server Error` mise en cache peut masquer la résolution d'un bug.

Ce module résout ce problème en s'assurant que les erreurs ne sont jamais mises en cache. De plus, en bloquant les robots malveillants, vous protégez les ressources de votre serveur.

## Installation

1.  Placez le module dans le dossier `web/modules/custom` de votre projet Drupal.
2.  Activez le module via l'interface d'administration (`/admin/modules`) ou avec Drush :
    ```bash
    ddev drush en nocache_errors -y
    ```

## Configuration

1.  Rendez-vous sur la page de configuration : `Administration > Configuration > Système > No Cache Errors settings` (ou via l'URL `/admin/config/system/nocache-errors`).
2.  Activez les fonctionnalités que vous souhaitez utiliser.
3.  Pour bloquer des robots, ajoutez les `User-Agent` à bloquer dans la zone de texte, à raison d'un par ligne.

**Exemple de configuration pour le blocage de robots :**

```
SemrushBot
AhrefsBot
MJ12bot
```