# APPLI TOURNOIS — instructions Codex
Construire dans src/ une application Laravel 12, React TypeScript, Inertia, PostgreSQL, Redis, Reverb. Le dossier legacy/ contient la reconstruction Blade incomplète à auditer et porter, pas le code original. Ne pas écraser les fichiers existants sans audit. Docker Compose à la racine. Tester chaque module avant de le déclarer terminé.
## Périmètre obligatoire
- Authentification organisateurs, tableau de bord et CRUD de leurs tournois (nom, lieu, dates, nombre équipes/poules/terrains, horaires, règles).
- Super-admin plateforme uniquement : comptes et supervision, aucune modification sportive. Isolation stricte par propriétaire, policies côté serveur sur toutes les écritures. Coach par code individuel sécurisé, uniquement son équipe et ses joueurs, aucun score. Public sans compte en lecture, sauf vote et demande d'inscription.
- CRUD équipes (club, responsable, contacts, ville, notes, inscription, paiements), joueurs (nom, prénom, numéro, poste, naissance, licence; données sensibles privées). Organisateur peut modifier/supprimer équipes et joueurs; coach limité à son équipe.
- Tirage aléatoire équilibré, régénération contrôlée, toutes les rencontres de poule; calendrier automatique multi-terrains, durée, pauses, aucun conflit équipe/terrain.
- Scores exclusivement organisateur, correction et historique, classement recalculé, barème configurable (4 victoire et 1 défaite possibles), départage déterministe.
- Phases finales après tous les résultats de poules, qualification, quarts/demis/finale, progression automatique, pas de nul définitif.
- Buteurs liés aux matchs et joueurs, statistiques, vote meilleur joueur avec protection anti-abus.
- Page publique unique avec calendrier, résultats, classements, équipes, phases finales, buteurs, vote; actualisation temps réel; mode écran géant; QR code public téléchargeable uniquement. Aucun QR privé coach.
- Annuaire public, recherche et demandes d'inscription acceptées/refusées par organisateur.
- Suivi financier des inscriptions (attendu, versé, restant, mode, notes, statut partiel/payé/gratuit/en attente). Paiement en ligne non obligatoire.
- Exports PDF calendrier et résultats.
- Deux seules extensions : retards/imprévus (retard terrain, forfait, terrain indisponible, report, proposition de recalcul sans toucher aux matchs joués, validation organisateur, détection conflits); notifications intelligentes coach (prochain match, changement horaire/terrain, retard, effectif incomplet, ciblage, déduplication et historique). Préciser canal; interne minimum, ne pas prétendre push/email sans implémentation.
- Responsive mobile/tablette/ordinateur. Pas de modules supplémentaires (réseau clubs, multicatégories, bénévoles, PWA, etc.).
## Design
Bleu nuit #0B1120, jaune électrique #E5FF00, crème #F4F2EA, blanc #FFFFFF. Barlow Condensed 800–900 titres XXL majuscules, 600–700 sous-titres; Inter 400–500 texte, 600–700 boutons; IBM Plex Mono 400–500 annotations/scores. Sports editorial, contemporary brutalism, Swiss grid, asymétrie, angles droits, bordures fines, espaces généreux, sections (01), (02). Aucun photo, dégradé, ombre artificielle. Text reveal, stagger, kinetic typography, transitions, marquee, micro-interactions sans scroll forcé, respecter reduced motion.
## Architecture
Contrôleurs et pages Admin/Organizer/Coach/Public; FormRequests, Policies, services métier séparés (GroupDraw, Scheduling, Ranking, Playoff, Scoring, Registration, Finance, Delay, Notifications, QR, PDF). Migrations, factories, seeders, transactions et tests Pest ou PHPUnit. Tests d'isolation, scores, calendrier, playoffs, notifications et QR. Aucun bouton fictif. Documenter les décisions non validées et limites. Git privé, ne jamais commiter .env.
