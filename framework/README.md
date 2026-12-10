# Prototype de framework web modulaire

Ce prototype PHP extrait une idée de l’étude de cas. Le framework pilote le cycle HTTP, exécute les fonctions transversales, trouve la route et appelle le code du module. La démonstration utilise un catalogue vidéo fictif.

```mermaid
flowchart TD
    A["Requête HTTP"] --> B["Point d’entrée public"]
    B --> C["Middleware"]
    C --> D["Routeur"]
    D --> E["Fonction du module"]
    E --> F["Réponse JSON"]
```

## Lancer le prototype

PHP 8.1 ou supérieur suffit pour la démo. Depuis la racine du portfolio :

```sh
php -S 127.0.0.1:8080 -t framework/public framework/public/index.php
```

Depuis un autre terminal :

```sh
curl -i http://127.0.0.1:8080/health
curl -i http://127.0.0.1:8080/demo/media
curl -i -X POST http://127.0.0.1:8080/demo/media
```

La troisième requête retourne `405 Method Not Allowed` et précise la méthode acceptée. Une route inconnue retourne `404`.

## Ajouter un module

Un module enregistre ses routes dans une fonction qui reçoit l’objet `Application`. Chaque route reçoit la requête et renvoie le statut HTTP, les en-têtes et les données JSON. Une fonction enregistrée comme middleware peut envelopper le traitement. Le point d’entrée de démonstration montre les deux mécanismes.

Le prototype implémente le cycle HTTP, le routage à chemins fixes et les middlewares. Les modules de session et d’autorisation, l’administration et l’audit, les tâches en arrière-plan, la persistance et la reprise sont décrits dans l’[architecture](../architecture-detaillee.md) et le [dossier d’administration](../administration.md). Ils restent à extraire sous forme de composants réutilisables.
