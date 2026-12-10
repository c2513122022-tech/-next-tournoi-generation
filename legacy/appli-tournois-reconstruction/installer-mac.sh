#!/bin/bash
set -e
if ! command -v composer >/dev/null; then echo 'Installez PHP et Composer avant de lancer ce script.'; exit 1; fi
DIR="$(cd "$(dirname "$0")" && pwd)"
TARGET="${1:-$HOME/appli-tournois}"
if [ -e "$TARGET" ]; then echo "Le dossier $TARGET existe déjà. Choisissez un autre chemin."; exit 1; fi
composer create-project laravel/laravel "$TARGET" '^12.0'
cp -R "$DIR/app/." "$TARGET/app/"
cp -R "$DIR/routes/." "$TARGET/routes/"
cp -R "$DIR/resources/." "$TARGET/resources/"
cp -R "$DIR/database/migrations/." "$TARGET/database/migrations/"
cd "$TARGET"
touch database/database.sqlite
php artisan key:generate
php artisan migrate --force
printf '\nInstallation terminée. Lancez :\ncd "%s"\nphp artisan serve\n' "$TARGET"
