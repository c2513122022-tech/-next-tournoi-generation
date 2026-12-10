# Appli Next Tournoi Generation

Application Laravel 12, React TypeScript et Inertia. Le cahier des charges figure dans AGENTS.md. La reconstruction Blade initiale se trouve dans legacy/.

## Application locale

Le code actif se trouve dans `src/`. Depuis la racine, `bash bootstrap.sh` installe les dépendances, construit l’image PHP, configure les services locaux et exécute les migrations. Après installation, `docker compose up -d` relance les services. Le volume nommé de PostgreSQL conserve les données. Le service Node recompile les sources modifiées. L’annuaire, les ressources React et les PDF sont servis sur http://localhost:8080. Reverb écoute sur le port local 18081.

Un organisateur crée son compte depuis l’annuaire. Un compte dédié déjà inscrit peut recevoir le rôle de supervision avec `docker compose exec app php artisan tournois:admin adresse@example.org`. Les équipes reçoivent un code affiché à leur création ou à l’acceptation d’une inscription. Le coach le saisit dans l’espace coach. Les données de licence, naissance, paiement et contact sont privées.

### Règles retenues pour les essais

- Les horaires saisis représentent l’heure du tournoi. Toutes les équipes prévues doivent être inscrites avant le tirage. La fenêtre doit accueillir les matchs avec leurs pauses.
- Le barème initial est 4/2/1. Le départage utilise les points, la différence de buts, les buts marqués puis l’identifiant croissant.
- La qualification examine les premiers puis les deuxièmes de poule. Le tableau accueille 2, 4 ou 8 équipes. À rang égal entre poules, les performances sont rapportées aux matchs joués. Un tour déjà constitué protège ses qualifications contre les corrections du tour précédent.
- Le forfait donne un résultat de 3 à 0. Un but attribué peut être retiré avant correction du score. Les montants sont saisis en centimes d’euro.
- Le vote est limité à une voix par connexion réseau et par tournoi. Plusieurs personnes sur le même Wi-Fi partagent cette limite. L’adresse IP sert à calculer une empreinte propre au tournoi.
- Le canal coach est la boîte interne de l’équipe. Le rappel vise les matchs des trente prochaines minutes. L’alerte d’effectif incomplet correspond à une équipe sans joueur enregistré. Le planificateur tourne chaque minute.
- Le QR encode l’adresse publique du tournoi. En mode local, localhost désigne le Mac qui héberge Docker. Pour une utilisation depuis les téléphones du public, un hébergement accessible et sa configuration réseau seront nécessaires.

### Vérifications

`docker compose exec app php artisan test` utilise une base SQLite en mémoire. Pour PostgreSQL, créer une **base de test dédiée** et transmettre explicitement `DB_CONNECTION=pgsql` et son nom dans `DB_DATABASE` à la commande de test. La suite réinitialise le schéma de la base ciblée. Le contrôle TypeScript et la compilation passent par `docker compose exec node npm run build`.
