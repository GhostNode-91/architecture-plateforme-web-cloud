# Architecture détaillée d’une plateforme de divertissement

Cette étude de cas reprend l’architecture d’un site qui réunit vidéos communautaires, réseau social, jeux, direct et boutique. Les noms des applications et les points d’entrée ci-dessous sont génériques.

## 1. Infrastructure

### Entrée web

```mermaid
flowchart TD
    U["Navigateurs et PWA"] -->|"HTTPS"| C["Cloudflare · DNS, TLS et WAF"]
    C -->|"HTTPS"| N["Nginx · proxy, ModSecurity et OWASP CRS"]
    N -->|"FastCGI"| P["PHP-FPM · pages et API"]
    N -->|"Socket.IO"| J["Node.js · jeux"]
    N -->|"HLS"| L["MediaMTX · direct"]
```

### Données et traitements

```mermaid
flowchart TD
    P["PHP-FPM · application"] --> D[("SQLite · données persistantes")]
    P --> R[("Redis · cache et compteurs")]
    P --> W["PHP CLI · traitements médias"]
    W --> F["FFmpeg, FFprobe et Python"]
    W --> M[("Médias sur disque")]
    D -.-> B["Restic · sauvegardes hors site"]
    M -.-> B
```

### Déploiement et services complémentaires

| Flux | Chemin |
| --- | --- |
| Mise en production du site | PR GitHub → lint PHP via GitHub Actions → déploiement Git via cron |
| Direct vidéo | OBS → RTMP → MediaMTX → HLS via Nginx → lecteur web. Le backend PHP valide le droit de diffuser |
| Minecraft Java | Client → TCPShield → Velocity → hub ou serveur de survie Paper dans Docker |
| Intégrations | Application PHP → fournisseurs d’authentification, de modération, de paiement et de courrier. Stripe revient via webhook signé |

Cloudflare traite la connexion publique et applique ses politiques de bordure. Nginx sert les ressources et dirige les requêtes dynamiques vers PHP-FPM. ModSecurity, avec OWASP Core Rule Set, inspecte les requêtes à l’origine. Les règles locales tiennent compte des uploads, de la lecture de médias et du trafic Socket.IO. Les sessions et données privées sont accessibles via les contrôles applicatifs.

Le socle utilise PHP sans framework, HTML, CSS et JavaScript. PDO SQLite en mode WAL permet les lectures pendant une écriture, et plusieurs fonctionnalités ont leur propre base. Redis sert au cache et aux compteurs temporaires. Les fichiers des utilisateurs restent sur disque et la base en conserve les métadonnées. Cette organisation limite le nombre de services à administrer. Une montée en charge sur plusieurs hôtes demanderait de revoir la persistance et la coordination des écritures.

## 2. Carte du produit

```mermaid
flowchart TD
    A["Accueil"] --> V["Vidéos · catalogue, formats courts, recherche et chaînes"]
    A --> S["Réseau social · fil, communautés, messages et PWA"]
    A --> J["Arcade · jeux, multijoueur et classements"]
    A --> L["Direct · lecteur et studio de diffusion"]
    A --> B["Boutique, dons et soutien"]
    A --> E["Outils, archives et espaces communautaires"]
    V --> I["Compte partagé · session et profil"]
    S --> I
    J --> I
    L --> I
    V --> M["Revue des médias et administration"]
    S --> M
    J --> P["Scores, progression et sauvegardes de jeu"]
    P -->|"Scores et niveaux vérifiés"| S
```

Le compte partagé sert aux chaînes vidéo, au réseau social et au studio de direct. Google Identity Services fournit un mode de connexion et reCAPTCHA protège certains formulaires. Le réseau social conserve sa propre base SQLite avec FTS5 pour la recherche. Il peut afficher les scores et niveaux vérifiés par les API de jeu.

Le [dossier sur le panneau d’administration](administration.md) détaille la connexion du personnel, les rôles, les modules métier, les décisions de modération et leur audit.

## 3. Flux applicatifs

```mermaid
flowchart TD
    subgraph Media["Upload et modération"]
        A["Navigateur · fichier envoyé éventuellement par morceaux"] --> B["API PHP · contrôle de session et enregistrement"]
        B --> C["FFmpeg et FFprobe · conversion et extraction"]
        C --> D["JPEG · miniature et images échantillonnées"]
        D --> E["Sightengine · workflow image"]
        E -->|"Repli si configuré"| Z["Azure Content Safety"]
        E -->|"Analyse concluante"| F["Décision et écriture SQLite"]
        Z -->|"Analyse concluante"| F
        F -->|"Accepté"| G["Publication"]
        F -->|"Signalement"| H["Revue humaine"]
        Z -->|"Quota épuisé"| I["Contrôle local NudeNet si disponible"]
        I -->|"Signalement"| H
        I -->|"Autres résultats"| K["Publication provisoire selon la règle de quota"]
        K --> W["Job PHP de reprise"]
        E -->|"Erreur sans repli concluant"| W
        W --> D
    end
    subgraph Social["PWA et notifications"]
        S["Manifeste web · installation"] --> T["API PHP · fil, messages et abonnement Web Push"]
        T --> U[("SQLite · abonnements et file de jobs")]
        U --> V["Worker PHP · traitement des notifications"]
        V -->|"Web Push signé VAPID"| X["Service push du navigateur"]
        X --> Y["Service worker · notification et ouverture du lien"]
    end
    subgraph Shop["Boutique et dons"]
        Q["Page d’achat ou de soutien"] --> R["API PHP · création du Checkout"]
        R --> SC["Stripe Checkout"]
        SC -->|"Webhook signé"| PHP["PHP · confirmation et traitement"]
        PHP --> DB[("SQLite · commandes et dons")]
        PHP --> PF["Printful · exécution des articles éligibles"]
    end
```

### Vidéo

L’API valide la session et enregistre l’upload. FFmpeg convertit le fichier et extrait des images, tandis que FFprobe récupère les propriétés du média. Les scripts PHP assemblent la miniature et 3 images jusqu’à 60 secondes, ou 7 images pour les vidéos plus longues. Une planche par vidéo réduit le nombre d’appels de modération. L’échantillonnage limite la couverture, et les signalements peuvent aboutir à une revue humaine.

Sightengine intervient en premier. Azure Content Safety peut prendre le relais. Lorsque les quotas sont épuisés, le contrôle local NudeNet utilise Python, NumPy et ONNX Runtime sur des images individuelles. La règle de quota peut permettre une publication provisoire avec une analyse en attente. Une panne et un quota épuisé suivent des chemins différents. Une nouvelle tentative peut ensuite confirmer la publication ou envoyer le média en revue.

### PWA, jeux et direct

Le manifeste web permet l’installation. Après consentement, l’abonnement au service push est conservé avec la file de notifications. Un worker PHP signe les envois avec VAPID, et le service worker affiche la notification puis ouvre le lien concerné. Le service worker de ce module est consacré aux notifications.

Les jeux web utilisent JavaScript avec Canvas et Web Audio selon le titre. Pour les jeux Socket.IO, le serveur Node.js calcule l’état partagé et le diffuse aux joueurs. Les scores et la progression passent par des API PHP. Un jeu indépendant conserve sa propre application Node.js et sa base SQLite.

OBS transmet le flux à MediaMTX via RTMP. Le studio vérifie le droit de diffuser auprès de l’application PHP. Nginx relaie le flux HLS, lu nativement ou avec hls.js selon le navigateur.

## 4. Services externes

| Service | Rôle et intérêt opérationnel |
| --- | --- |
| Cloudflare | DNS, certificats et proxy web. Le WAF en bordure complète ModSecurity et OWASP CRS sur l’origine. |
| Google Search Console | Vérification de domaine, soumission du sitemap et suivi de l’indexation. Un script Python interroge Search Analytics en lecture seule et publie un agrégat de clics. |
| ExoClick, AdSense et AppLixir | Zones publicitaires selon la page et vidéos récompensées pour certains jeux. Les zones et les entrées `ads.txt` sont liées au compte éditeur. |
| Google Identity Services et reCAPTCHA | Connexion fédérée et contrôles de formulaire dépendants du domaine. |
| Sightengine et Azure Content Safety | Workflows d’analyse de médias et gestion de repli selon la disponibilité des fournisseurs. |
| Stripe, Printful et CoinGecko | Paiements, exécution des commandes éligibles et cotations crypto. Les événements de paiement sont traités côté serveur. |
| Resend et Brevo | Courrier applicatif et campagnes d’avis marchand prévues dans l’intégration. |
| Discord | Liens et fonctionnalités communautaires. |
| restic et stockage compatible S3 | Sauvegarde hors site des éléments regroupés par les tâches de sauvegarde. |

## 5. Pourquoi ces choix techniques

Le socle serveur repose sur des composants open source et auto-hébergés, dont Ubuntu, Nginx, PHP, SQLite et FFmpeg. Une installation Ubuntu Server sans interface graphique limite les services de base à faire tourner. Le regroupement sur un VPS et l’usage de SQLite pour les modules concernés réduisent le nombre de services à exploiter. Les configurations et les données restent portables vers un autre hôte Linux compatible. Les paiements, le DNS et la modération distante conservent leurs propres dépendances fournisseurs.

| Décision | Ce qu’elle simplifie | Limite et signal de changement |
| --- | --- | --- |
| Ubuntu Linux | Ubuntu Server est open source et s’exécute sans interface graphique, ce qui limite les services de base sur le VPS. Les paquets système et systemd simplifient l’installation et la reprise de Nginx, PHP-FPM, Redis et FFmpeg. Une version maintenue facilite les mises à jour de sécurité. | Il faut maintenir l’OS et tester les changements de version des paquets sur une instance de recette. |
| VPS | Un hôte généraliste permet de réunir HTTP, PHP, Node.js et les workers avec le contrôle des paquets, du réseau et du stockage. La location cloud évite l’achat initial et l’entretien d’un serveur physique. Pour cette charge, regrouper les services sur un VPS peut réduire le coût de départ. | Une panne ou une saturation de CPU, de mémoire ou de disque touche plusieurs modules. Mesurer les ralentissements pendant le transcodage pour décider quand isoler les workers. |
| Nginx + PHP-FPM pour le socle | Nginx sert les fichiers et oriente les requêtes. PHP réutilise la session et les règles métier pour les pages, l’admin et les API | Les traitements de plusieurs secondes occupent des processus FPM. Si les files média ralentissent les requêtes utilisateur, augmenter l’isolation et la supervision des workers |
| SQLite en WAL, avec Redis à côté | La base et les fichiers restent administrables sur une machine. Redis accélère des lectures répétées et gère des compteurs temporaires | SQLite sérialise les écritures. Mesurer les attentes et erreurs de verrouillage avant d’envisager une base client-serveur pour les modules qui en ont besoin |
| Node.js et Socket.IO pour le multijoueur | Le serveur garde l’état de référence d’une partie. Les joueurs reçoivent le même état et la reconnexion passe par une connexion persistante | Davantage d’exploitation et d’état à récupérer en cas de redémarrage. Suivre latence de boucle, reconnexions et charge par salle avant de répartir les parties entre instances |
| PHP CLI et FFmpeg pour les médias | Les traitements longs peuvent être repris indépendamment de la requête initiale. La planche d’images réduit le coût par vidéo du fournisseur de modération | L’échantillonnage a une couverture partielle et une conversion peut saturer le CPU. Suivre l’âge de la file, les échecs par format et le taux de revue humaine |
| Sightengine, Azure et NudeNet | Les fournisseurs couvrent les workflows d’analyse et permettent un repli selon la disponibilité. Le détecteur local fournit un contrôle ciblé quand les quotas sont épuisés | Les fournisseurs et le détecteur local ont des signaux différents. Les transitions de quota et les décisions de publication restent des règles métier à tester explicitement |
| PWA et Web Push | Distribution depuis le navigateur et notifications liées au compte existant. Le manifeste et le service worker restent dans la même application | L’installation et la permission push dépendent du navigateur. Tester les parcours par appareil et préserver les clés VAPID lors d’une restauration |
| Cloudflare + ModSecurity avec OWASP CRS | Le trafic public passe par une protection de bordure. L’origine applique aussi ses propres règles HTTP à côté de l’application | Les faux positifs peuvent casser les uploads, les webhooks ou le temps réel. Vérifier ces parcours à chaque changement de règles |
| Webhook Stripe pour la confirmation | La commande suit l’événement de paiement reçu côté serveur. Le navigateur peut fermer la page après avoir payé | Les webhooks sont rejouables. La signature et l’idempotence doivent être contrôlées avant de transmettre la commande à Printful |
| MediaMTX pour le direct | L’ingestion RTMP et la distribution HLS ont un service dédié, tandis que PHP conserve la logique d’autorisation | Le direct dépend de la santé de l’ingestion et du proxy HLS. Tester le démarrage, l’arrêt et la lecture indépendamment du catalogue vidéo |
| restic hors site | Les sauvegardes restent accessibles en cas de perte du VPS. Un environnement indépendant peut servir à répéter la restauration | La validité d’un snapshot dépend de son contenu et de sa cohérence. Mesurer le délai de restauration et vérifier plusieurs médias avec leur base |

## 6. Refaire l’environnement et préparer la reprise

1. Épingler les révisions du site et des services complémentaires. Installer Ubuntu, Nginx, PHP-FPM avec PDO SQLite, GD et cURL, puis Redis, Node.js, FFmpeg et Python selon les modules à démarrer.
2. Créer les dossiers de données et les droits des comptes de service. Initialiser les schémas SQLite ou restaurer les bases avec leurs médias correspondants. Utiliser des secrets distincts pour l’environnement de test.
3. Configurer HTTPS, FastCGI, les proxys temps réel et HLS, puis charger ModSecurity. L’ordre de chargement comprend le moteur, les paramètres CRS, les exclusions locales avant les règles et les éventuelles exclusions finales. Valider Nginx et les parcours upload, webhook, vidéo privée et Socket.IO.
4. Configurer les intégrations avec le nouveau domaine, notamment les URI OAuth, les destinations webhook, les zones publicitaires et les enregistrements DNS. Valider d’abord avec des comptes et des moyens de paiement de test.
5. Réactiver les jobs PHP CLI et les services persistants sous cron ou systemd. Tester un upload, un scan, une notification push, une partie à deux et une diffusion OBS.
6. Pour une reprise après incident, restaurer restic vers un dossier intermédiaire. Contrôler `PRAGMA integrity_check`, vérifier que les médias correspondent aux bases, puis remettre en service le socle, les jobs et les intégrations. Basculer le trafic et vérifier une nouvelle sauvegarde restaurable.

Le schéma de base a été vérifié à vide sur le projet de référence. Une reprise intégrale sur un hôte neuf reste à valider. Les [démonstrations](README.md#exemples-à-exécuter) utilisent des données fictives et illustrent deux vérifications faisables en local.


### Stratégie de sauvegarde

La cible prévoit **deux copies en ligne et une hors ligne**. La copie du disque chez l’hébergeur sert à récupérer rapidement l’hôte. Une archive applicative dans un dépôt distant indépendant protège un périmètre de fichiers défini. Une copie chiffrée sur support amovible, vérifiée puis déconnectée, permet de récupérer des données si les accès en ligne sont compromis. Les archives préparées localement facilitent aussi une reprise ciblée. Vérifier le périmètre et la date de chaque copie. La restauration complète sur un nouvel hôte reste à valider.

## 7. Principes d’architecture cloud et de sécurité

| Principe | Application dans cette architecture | Repère |
| --- | --- | --- |
| Responsabilité partagée | L’hébergeur fournit le VPS. L’exploitant applique les mises à jour d’Ubuntu, configure le réseau et les services, et protège les comptes et les données. | [AWS Well-Architected, responsabilité partagée](https://docs.aws.amazon.com/wellarchitected/latest/framework/sec-shared-responsibility.html) |
| Défense en profondeur et TLS à l’origine | Cloudflare applique un premier filtrage. Nginx applique ModSecurity et les règles OWASP CRS à l’origine. Le mode TLS strict vérifie le certificat du serveur d’origine. | [OWASP Core Rule Set](https://coreruleset.org/docs/) · [Cloudflare Full (strict)](https://developers.cloudflare.com/ssl/origin-configuration/ssl-modes/full-strict/) |
| Moindre privilège | Les rôles propriétaire et modérateur ont des droits distincts. Le serveur contrôle l’autorisation au moment de l’action. La MFA protège l’accès administratif et les décisions de modération sont journalisées dans les modules concernés. | [OWASP Authorization Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html) |
| Reprise et séparation des sauvegardes | La stratégie prévoit deux copies en ligne et un support chiffré hors ligne. La démonstration SQLite vérifie la restauration et l’intégrité sur des données fictives. | [CISA StopRansomware Guide](https://www.cisa.gov/sites/default/files/2025-03/StopRansomware-Guide%20508.pdf#page=5) |

Ces références permettent d’expliquer les pratiques appliquées. La reprise intégrale sur un hôte neuf reste à valider. Le VPS concentre plusieurs services et sa perte impose une restauration ou une reconstruction.

## 8. Règles de la plateforme et gouvernance des contenus

| Politique | Application dans le produit |
| --- | --- |
| Conditions d’utilisation et règles de contenu | Des pages publiques décrivent les conditions d’accès et les contenus interdits. Elles sont accessibles depuis les pages principales et le catalogue vidéo. |
| Modération et signalements | Les contrôles automatisés alimentent une file de revue. Les modérateurs peuvent masquer, maintenir en revue ou restaurer un contenu selon leurs droits. Certains modules acceptent les signalements des utilisateurs et consignent la décision. |
| Confidentialité | La politique publique décrit les données collectées, leurs finalités et leur conservation. Les droits d’accès aux médias sont contrôlés à la lecture. Les délais réellement appliqués se vérifient dans les bases, les tâches de maintenance et les sauvegardes. |
| Droits d’auteur | Une page publique explique comment adresser une demande de retrait. La revue humaine permet de décider du retrait et de mettre à jour la visibilité du contenu concerné. |

Les règles publiées définissent les attentes des utilisateurs. Les états de modération et le journal d’audit permettent aux équipes de les appliquer et de retrouver une décision. En cas d’évolution du pipeline, vérifier que le texte public décrit toujours les états réels, notamment les cas de quota et de vérification différée.
