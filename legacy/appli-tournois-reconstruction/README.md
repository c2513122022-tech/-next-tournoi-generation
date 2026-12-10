# APPLI TOURNOIS — reconstruction de travail

**Important :** ceci est une reconstruction à partir des décisions retrouvées dans nos échanges, **pas une récupération des fichiers exacts du PC cassé**. Le projet n'a pas été testé de bout en bout sur un serveur Laravel installé.

## Installation Mac

Prérequis : PHP 8.2+, Composer, terminal. Depuis le dossier extrait :

```bash
bash installer-mac.sh
cd ~/appli-tournois
php artisan serve
```

Ouvrir ensuite http://127.0.0.1:8000.

Le script installe un squelette Laravel 12 officiel, puis copie les fichiers reconstruits. La base SQLite est créée automatiquement. Une connexion Internet est nécessaire pour Composer.

## Fonctionnalités reconstruites

- Création de tournois et paramètres (équipes, poules, terrains, horaires).
- Équipes et liens d'accès coach par code ; joueurs.
- Tirage aléatoire des poules.
- Matchs de poules sur plusieurs terrains avec prévention des collisions par créneau.
- Scores enregistrés en AJAX et classement 4/2/1 (victoire/nul/défaite).
- Blocage des playoffs tant que les matchs de poules ne sont pas tous terminés ; pas de nul en phase finale.
- Création du premier tour des playoffs (progression des tours suivants à compléter).

## Points non récupérés / à terminer

- Authentification et autorisations organisateur/coach : **non sécurisées** dans cette reconstruction, ne pas déployer en public en l'état.
- Génération automatique des tours suivants, buteurs et historique détaillé des buts.
- Design exact et éventuelles modifications postérieures non disponibles.
- Données d'anciennes bases non récupérées.

**Attention :** les codes coach donnent un accès non authentifié aux effectifs. Usage local de développement uniquement.

## Mise à jour décembre 2026 — état réel
Cette archive est une mise à jour partielle de la reconstruction précédente, pas la version finale du cahier des charges. Authentification organisateur, isolation par user_id, page publique des rencontres, report individuel, forfait individuel, décalage d'un terrain et notifications internes de changement sont ajoutés. Un conflit de planning annule la transaction plutôt que de rechercher un autre créneau. Les rappels de match et d'effectif sont visibles lors du chargement de la page coach, sans push ni email. Les matchs joués ne sont pas déplacés. Aucun test Laravel exécuté (Composer absent dans l'environnement de génération); fichiers PHP applicatifs vérifiés avec php -l.
Restent notamment : super-admin, récupération de mot de passe, CRUD complet, paiements, annuaire, votes, buteurs, progression des phases finales, qualification notifiée, PDF, QR, écran géant, publication/archivage, classement public, replanification automatique globale, notifications en arrière-plan, tests d'intégration et sécurité. Les liens coach sont des secrets à conserver privés. Ne pas déployer en production sans tests et revue de sécurité. L'installateur crée un projet Laravel neuf et nécessite Internet et Composer. Ne pas l'utiliser sur une base existante sans sauvegarde.
