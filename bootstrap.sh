#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
docker compose build app
run_app() { docker compose run --rm --no-deps app "$@"; }
if [[ ! -f src/artisan ]]; then
  rm -f src/.gitkeep
  run_app composer create-project laravel/laravel . '^12.0' --no-interaction
else
  if [[ ! -f src/.env ]]; then cp src/.env.example src/.env; fi
  run_app composer install --no-interaction
  if ! grep -Eq "^APP_KEY=.+$" src/.env; then run_app php artisan key:generate; fi
fi
if [[ ! -f src/resources/js/Pages/Auth/Login.tsx ]]; then
  run_app composer require laravel/breeze --dev
  run_app php artisan breeze:install react --typescript --no-interaction
fi
if [[ ! -f src/config/reverb.php ]]; then
  run_app composer require laravel/reverb
  run_app php artisan vendor:publish --tag=reverb-config
fi
python3 - <<'PY'
from pathlib import Path
p=Path('src/.env'); s=p.read_text(); values={'APP_URL':'http://localhost:8080','DB_CONNECTION':'pgsql','DB_HOST':'postgres','DB_PORT':'5432','DB_DATABASE':'tournois','DB_USERNAME':'tournois','DB_PASSWORD':'localdev','REDIS_HOST':'redis','QUEUE_CONNECTION':'redis','BROADCAST_CONNECTION':'reverb','REVERB_HOST':'reverb','REVERB_PORT':'8081','REVERB_SCHEME':'http','VITE_REVERB_HOST':'localhost','VITE_REVERB_PORT':'18081','VITE_REVERB_SCHEME':'http'}
import re, secrets
values.update(APP_NAME='"Next Tournoi Generation"',APP_LOCALE='fr')
for key in ['REVERB_APP_ID','REVERB_APP_KEY','REVERB_APP_SECRET']:
 if not re.search(r'^'+key+r'=.+$',s,re.M): values[key]=secrets.token_hex(16)
values['VITE_REVERB_APP_KEY']='"${REVERB_APP_KEY}"'
for k,v in values.items():
 s=re.sub(r'(?m)^#?\s*'+k+r'=.*\n?', '',s); s+='\n'+k+'='+v+'\n'
p.write_text(s)
PY
cp resources/css/variables.css src/resources/css/variables.css
python3 - <<'CSS'
from pathlib import Path
p = Path('src/resources/css/app.css')
s = p.read_text()
if './variables.css' not in s:
    p.write_text('@import "./variables.css";\n' + s)
CSS
docker compose run --rm --no-deps node npm install
docker compose up -d postgres redis app nginx
docker compose exec app php artisan migrate
docker compose up -d --no-build
