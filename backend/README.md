# API Marketplace — Symfony 7 + PostgreSQL

```bash
composer install
# adapter DATABASE_URL dans .env (ou .env.local)
php bin/console doctrine:database:create
php bin/console doctrine:schema:update --force
php bin/console app:seed
php -S localhost:8000 -t public      # ou : symfony serve
```
Comptes de démo (mot de passe `password`) : admin@market.mg, vendeur@market.mg, client@market.mg
