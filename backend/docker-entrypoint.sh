#!/usr/bin/env bash
set -e
cd /app
[ -d vendor ] || composer install --no-interaction --prefer-dist
echo "→ Attente de PostgreSQL…"
until php bin/console doctrine:database:create --if-not-exists >/dev/null 2>&1; do sleep 2; done
php bin/console doctrine:schema:update --force
php bin/console app:seed
echo "→ API prête sur http://localhost:8000"
exec php -S 0.0.0.0:8000 -t public
