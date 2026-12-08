# MarketMada — Marketplace multi-vendeurs avec commission

Projet *« Gestion des ventes à double entrée (Clients & Vendeurs) »* — React · Symfony 7 · PostgreSQL.

## Option A — Tout lancer en une commande (Docker, recommandé)
Prérequis : Docker Desktop.
```bash
docker compose up --build
```
Le premier démarrage installe les dépendances (quelques minutes), crée la base, les tables et les données de démo.
- Site : **http://localhost:5173**
- API : http://localhost:8000/api/catalogue

## Option B — Sans Docker
Prérequis : PHP ≥ 8.2 (extensions `pdo_pgsql`, `intl`, `mbstring`), Composer, PostgreSQL, Node ≥ 18.

**Back-end**
```bash
cd backend
# créer .env.local avec votre connexion, ex :
# DATABASE_URL="postgresql://postgres:MOTDEPASSE@127.0.0.1:5432/marketplace?serverVersion=16&charset=utf8"
composer install
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:schema:update --force
php bin/console app:seed
php -S localhost:8000 -t public
```
**Front-end** (autre terminal)
```bash
cd frontend
npm install
npm run dev
```
Si l'API n'est pas sur `localhost:8000`, modifier `VITE_API_URL` dans `frontend/.env`.

## Comptes de démonstration (mot de passe : `password`)
| Rôle | Email |
|---|---|
| Administrateur | admin@market.mg |
| Vendeur | vendeur@market.mg |
| Client | client@market.mg |

Une vente déjà payée est créée pour alimenter les tableaux de bord. Pour tout réinitialiser : `docker compose down -v`.

## Parcours à tester
1. **Client** : catalogue → ajouter au panier → choisir Mvola/Airtel/… → « Valider et payer » → « Confirmer (code validé) » → *Mes commandes* → facture (imprimable en PDF).
2. **Vendeur** : *Espace vendeur* → publier un article, importer `exemple_import.csv`, voir ventes et **solde net** (brut − commission).
3. **Administrateur** : modifier le **taux de commission**, suivre les gains, les transactions, suspendre un compte, rejeter un article.

## Correspondance avec le cahier des charges
| Exigence | Implémentation |
|---|---|
| RO1/RG1 rôles stricts | `security.yaml` (ROLE_CLIENT/VENDEUR/ADMIN), jeton Bearer, routes protégées côté React |
| RO2 saisie en ligne ou par fichier | `VendeurController` : CRUD + import CSV |
| MCT1 contrôle auto, publication instantanée / rejet avec motif | `VendeurController::appliquer`, modération admin |
| RG2 article ↔ un seul vendeur | `Article.vendeur` |
| RG3 commande multi-vendeurs | `CommandeService`, `LigneCommande` |
| RG4 stock décrémenté (anti-survente `FOR UPDATE`) | `FinanceService` |
| RG5/RG9 commission sur le brut, taux fixé par l'admin | `ParametreService`, `FinanceService` |
| RG6 séparation part vendeur / commission | tables `Commission` + `Reversement` |
| RG7 un seul mode de paiement par commande | `Commande.modePaiement` |
| RG8 statut « Payée » après confirmation seulement | webhook `POST /api/webhook/paiement` (en-tête `X-Webhook-Secret`) |
| Facture numérique | `GET /api/client/commandes/{id}/facture` + page imprimable |

## Limites connues
- Paiements **simulés** (écran de confirmation) ; en production, brancher les API Mvola/Airtel/Orange/carte/crypto sur le webhook et désactiver la simulation (`APP_ENV=prod`).
- Import CSV uniquement (pas Excel) ; facture sans PDF serveur ni email ; panier conservé dans le navigateur.
- Le code PHP a été vérifié syntaxiquement mais je n'ai pas pu l'exécuter dans mon environnement : si une erreur apparaît au lancement, envoyez-moi le message exact.
