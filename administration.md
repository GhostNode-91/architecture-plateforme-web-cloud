# Panneau d’administration et chaîne de modération

Le back-office regroupe la gestion des contenus, des comptes, des jeux, du commerce et de l’exploitation. Il associe un tableau de bord général à des pages PHP spécialisées. Un hub de modération rassemble les files qui demandent une décision humaine.

## Accès et parcours

```mermaid
flowchart TD
    A["Administrateur ou modérateur"] --> B["Session PHP et MFA"]
    B --> C["Tableau de bord ou hub"]
    C --> D["Contrôle du rôle sur la page métier"]
    D --> E["Action POST avec jeton CSRF"]
    E --> F["Validation et décision PHP"]
    F --> G[("État en SQLite")]
    F --> H["Visibilité du média"]
    F --> I[("Journal d’audit")]
```

Le panneau général exige une session d’administration et une MFA récente. Un parcours de délégation donne accès à un ensemble d’outils de modération avec une vérification côté serveur de l’état du compte et du droit accordé. La revue vidéo autorise des actions réversibles comme masquer ou restaurer. La suppression définitive suit une autorisation propriétaire. Le réseau social applique également ses propres rôles, dont des droits à l’échelle d’une communauté.

## Modules

| Domaine | Fonctionnement |
| --- | --- |
| Vidéos | Gérer titres, catégories, visibilité et miniatures. Voir les contrôles en attente ou les conversions échouées. Décider de la publication, du maintien en revue ou d’une nouvelle tentative. |
| Médias des utilisateurs | Examiner miniatures et avatars en attente à travers des vues réservées. Une décision conditionne la visibilité du média et la mise à jour de son état. |
| Communauté | Traiter les signalements, commentaires et messages, ainsi que les contributions éditoriales et avis. Les compteurs sur certaines cartes rendent les files actives visibles. |
| Réseau social | Examiner les signalements, gérer les comptes, communautés et rôles. Les opérations sont limitées au périmètre autorisé et consignées dans le journal du module. |
| Jeux | Examiner les signalements de joueurs, résultats refusés et sanctions de classement. Les contrôles se rapportent au jeu et aux éléments de preuve associés. |
| Commerce et soutien | Suivre les commandes, paiements, dons et avis. La confirmation du paiement passe par un webhook signé. |
| Exploitation | Consulter statistiques et diagnostics, traiter les tickets et gérer la diffusion en direct. Les outils de préproduction et de production ont des parcours distincts. |

## Pourquoi cette organisation

- **Des contrôles dans chaque page métier** permettent d’imposer les droits au moment de l’action. L’interface peut alors évoluer sans déplacer les validations dans le navigateur.
- **Un rôle de modération délégué** permet de traiter les files du quotidien avec un périmètre d’autorisation limité. Les opérations irréversibles ont des contrôles dédiés.
- **Des décisions liées à l’état du contenu** permettent à la modération automatique, à la revue humaine et aux jobs de reprise de travailler sur la même file.
- **Des journaux par domaine** facilitent la relecture des décisions. La revue vidéo enregistre l’acteur, la cible, l’action et le motif quand il est fourni. Le réseau social tient son propre historique. La couverture d’audit se vérifie module par module.

Pour une reprise, la vérification suit un scénario complet : ouvrir une session de test, traiter un signalement avec le rôle prévu, vérifier la visibilité publique et retrouver la décision dans le journal. Les parcours de restauration concernent aussi les médias en attente et les réglages qui permettent de retrouver les accès administratifs.
