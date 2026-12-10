# Proposition de publication LinkedIn

Comment faire cohabiter vidéos communautaires, jeux multijoueurs et réseau social sur une même plateforme web ?

J’ai préparé une étude de cas sur son architecture, du chargement d’une page à la reprise après perte du serveur.

- **PHP, Nginx et SQLite** pour le socle applicatif, avec Redis pour le cache et certains compteurs.
- **Node.js et Socket.IO** pour synchroniser les parties multijoueurs.
- **FFmpeg et une chaîne de modération** pour traiter les vidéos et limiter le nombre d’appels aux services d’analyse.
- **PWA et Web Push** pour l’installation et les notifications depuis le navigateur.
- **Cloudflare, ModSecurity et OWASP CRS** pour filtrer le trafic à deux niveaux.

Dans l’étude de cas, j’explique ce que chaque choix simplifie et les contraintes qu’il introduit. Par exemple, SQLite réduit le nombre de services à exploiter, tandis que le temps réel a sa propre exécution côté Node.js. La documentation couvre aussi les sauvegardes et l’ordre de restauration.

Le dépôt contient aussi deux démos exécutables : générer une planche vidéo avec PHP et FFmpeg, puis sauvegarder et restaurer une base SQLite avec vérification d’intégrité.

Étude de cas et exemples sur GitHub → [lien du dépôt portfolio]
