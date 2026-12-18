# Espace O+

Plateforme communautaire pour trouver des lieux accessibles et partager son ressenti de confort.

| Dossier | Contenu |
|---|---|
| `api/` | API REST : Symfony 7.4 LTS, API Platform, Doctrine |
| `web/` | Application web : React, TypeScript, Vite |
| `docker/` | Images et configuration Docker |
| `docs/` | Conception et exploitation |

## Prérequis

- Docker et Docker Compose
- Node.js (pour l'application web)
- Git

## Installation

```bash
git clone <url-du-depot> espace-o
cd espace-o

# 1. Variables Docker : copier le modèle, puis changer les mots de passe
cp .env.example .env

# 2. Secrets Symfony : créer api/.env.local (non versionné) avec
#    le même mot de passe que MYSQL_PASSWORD et un APP_SECRET aléatoire
cat > api/.env.local <<EOF
DATABASE_URL="mysql://espace_o:MOT_DE_PASSE@database:3306/espace_o?serverVersion=8.4&charset=utf8mb4"
APP_SECRET=$(openssl rand -hex 16)
JWT_PASSPHRASE=$(openssl rand -hex 32)
EOF

# 3. Démarrer les conteneurs
docker compose up -d --build

# 4. Installer les dépendances PHP
docker compose exec php composer install

# 5. Clés JWT (générées dans api/config/jwt/, jamais versionnées)
docker compose exec php bin/console lexik:jwt:generate-keypair

# 6. Base de test : même DATABASE_URL et même JWT_PASSPHRASE que api/.env.local
grep -E '^(DATABASE_URL|JWT_PASSPHRASE)=' api/.env.local > api/.env.test.local

# 7. Créer le schéma et charger le jeu d'essai, puis lancer les tests
docker compose exec php bin/console doctrine:migrations:migrate -n
docker compose exec php bin/console doctrine:fixtures:load -n
docker compose exec php bin/console doctrine:migrations:migrate -n --env=test
docker compose exec php bin/phpunit

# 8. Application web
cd web
cp .env.example .env.local
npm install
npm run dev
```

L'application utilise un utilisateur MySQL dédié (pas root). Les détails, ainsi que la sauvegarde et la restauration, sont dans [docs/exploitation/base-de-donnees.md](docs/exploitation/base-de-donnees.md).

## Services

| Service | URL | Rôle |
|---|---|---|
| API (documentation Swagger) | http://localhost:8000/api | Nginx + PHP-FPM 8.4 |
| Application web | http://localhost:5173 | Serveur de développement Vite |
| Mailpit | http://localhost:8025 | Capture des emails en local |
| MySQL 8.4 | `localhost:3307` | Base de données |

## Commandes utiles

```bash
docker compose ps                                       # état des conteneurs
docker compose exec php bin/console <commande>          # console Symfony
docker compose exec php bin/console dbal:run-sql "SELECT 1"   # tester la connexion à la base
docker compose down                                     # arrêter
```
