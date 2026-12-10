# Architecture d’une plateforme web de divertissement

Étude de cas anonymisée d’une plateforme qui réunit vidéos communautaires, jeux web et fonctionnalités sociales. Elle présente les choix de conception et les contraintes d’exploitation d’un même produit.

[Lire l’architecture détaillée](architecture-detaillee.md) pour les trois schémas, les flux applicatifs, les services et la procédure de reconstruction.

Le [panneau d’administration](administration.md) couvre les rôles, les files de revue et l’audit.

Le [prototype de framework PHP](framework/README.md) fournit un cycle HTTP réutilisable. Il appelle les modules enregistrés et laisse leurs règles métier dans leurs propres fichiers.

## Architecture

```mermaid
flowchart TD
    U["Navigateur et PWA"] --> C["Cloudflare"]
    C --> N["Nginx · ModSecurity et OWASP CRS"]
    N --> P["PHP-FPM · site et API"]
    N --> R["Node.js · temps réel"]
    P --> D[("SQLite et Redis")]
    P --> M["Jobs médias et modération"]
    D -.-> B["Restic · sauvegardes hors site"]
```

## Décisions techniques

Le socle serveur repose sur des composants open source et auto-hébergés, dont Ubuntu, Nginx, PHP, SQLite et FFmpeg. Une installation Ubuntu Server sans interface graphique limite les services de base à faire tourner. Le regroupement sur un VPS et l’usage de SQLite pour les modules concernés réduisent le nombre de services à exploiter. Les configurations et les données restent portables vers un autre hôte Linux compatible. Les paiements, le DNS et la modération distante conservent leurs propres dépendances fournisseurs.

| Choix | Objectif | Compromis |
| --- | --- | --- |
| Ubuntu Linux | Ubuntu Server est open source et s’exécute sans interface graphique, ce qui limite les services de base sur le VPS. Les paquets système et systemd simplifient l’installation et la reprise de Nginx, PHP-FPM, Redis et FFmpeg. Une version maintenue facilite les mises à jour de sécurité. | Il faut maintenir l’OS et tester les changements de version des paquets sur une instance de recette. |
| VPS | Un hôte généraliste permet de réunir HTTP, PHP, Node.js et les workers avec le contrôle des paquets, du réseau et du stockage. La location cloud évite l’achat initial et l’entretien d’un serveur physique. Pour cette charge, regrouper les services sur un VPS peut réduire le coût de départ. | Une panne ou une saturation de CPU, de mémoire ou de disque touche plusieurs modules. Mesurer les ralentissements pendant le transcodage pour décider quand isoler les workers. |
| Nginx et PHP-FPM | Servir les fichiers statiques et les pages dynamiques avec un socle simple à déployer. Réutiliser les comptes et la session entre fonctionnalités | Les tâches médias longues ont besoin de leur propre cycle d’exécution et de reprise |
| SQLite en mode WAL et Redis | Garder les données persistantes dans des bases locales et confier à Redis les caches et compteurs temporaires | SQLite sérialise les écritures. Un déploiement sur plusieurs hôtes demanderait de revoir le stockage partagé et la réplication |
| Node.js et Socket.IO | Garder l’état des parties en temps réel sur le serveur et synchroniser les joueurs | Service supplémentaire à exploiter et à tester avec le reverse proxy |
| PWA et Web Push | Permettre l’installation depuis le navigateur et l’envoi de notifications après consentement | La disponibilité et les conditions d’installation varient selon les navigateurs |
| Cloudflare et ModSecurity avec OWASP CRS | Filtrer le trafic en bordure puis inspecter les requêtes au niveau de l’origine | Les règles doivent être testées sur les uploads et les connexions temps réel pour limiter les blocages légitimes |
| Media processing et modération | Convertir les uploads avec FFmpeg et envoyer une planche d’images au workflow de modération. Utiliser un service de repli puis, selon le cas, un détecteur local | L’échantillonnage couvre une partie de la vidéo. Les quotas, les erreurs de traitement et les signalements nécessitent une politique de reprise et une revue humaine |
| Restic | Conserver une copie hors site et disposer d’une procédure de reprise documentée | Une reprise complète exige de vérifier la cohérence entre la base, les médias et les configurations au moment de la restauration |

## Du navigateur à la publication

Le navigateur transmet le média à une API PHP. FFmpeg et FFprobe valident et convertissent le fichier, puis extraient des images sélectionnées. Le système assemble une planche JPEG avec la miniature et les images pour limiter le nombre d’appels de modération.

La décision de publication est enregistrée en base. Une anomalie peut déclencher une revue humaine. Les problèmes temporaires de disponibilité ou de quota suivent des chemins de reprise distincts, et les décisions sont réévaluées lorsque l’analyse reprend.

## Exploitation

La documentation interne rassemble l’ordre de démarrage des services, la configuration des fournisseurs, les sauvegardes et les tests d’intégrité. L’initialisation du schéma SQLite a été vérifiée sur une base vide. La validation d’une reprise intégrale sur un nouvel hôte reste à faire.

## Exemples à exécuter

**PHP et FFmpeg.** Génère une planche JPEG à partir d’une vidéo locale. La démonstration s’arrête après la préparation des images et ne contacte aucun service.

```sh
ffmpeg -hide_banner -loglevel error -f lavfi -i testsrc2=duration=8:size=640x360 demo.mp4
php examples/contact-sheet.php demo.mp4 demo-sheet.jpg
```

**Reprise SQLite.** Crée une base fictive dans un dossier temporaire, en réalise une sauvegarde, la restaure dans une nouvelle base et vérifie l’intégrité et la présence du média.

```sh
sh examples/sqlite-recovery.sh
```
