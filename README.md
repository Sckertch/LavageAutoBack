# LavageAuto – API

API REST Laravel pour l'application LavageAuto : gestion des prestations, des produits, des devis (avec génération PDF), des images et authentification admin.

Front associé : [LavageAuto](https://github.com/Sckertch/LavageAuto)

## Fonctionnalités

- Authentification admin par token (Laravel Sanctum)
- CRUD des prestations et des produits
- Création de devis publique, limitée par un rate limiting (`throttle:devis`)
- Génération et téléchargement des devis en PDF (DomPDF)
- Changement de statut d'un devis
- Gestion des images : upload, liste, suppression, création et suppression de dossiers

## Stack technique

- PHP `^8.3`
- Laravel `^13.8`
- Laravel Sanctum
- barryvdh/laravel-dompdf
- PHPUnit 12
- Laravel Pint (formatage)
- SQLite par défaut (configurable en MySQL)

## Installation

```bash
git clone [https://github.com/Sckertch/LavageAutoBack.git](https://github.com/Sckertch/LavageAutoBack.git)
cd LavageAutoBack
composer setup
```

`composer setup` installe les dépendances, crée le `.env`, génère la clé d'application, lance les migrations et build les assets.

Installation manuelle :

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
```

## Configuration

Variables principales du `.env` :

| Variable | Description |
|---|---|
| `APP_URL` | URL de l'API |
| `DB_CONNECTION` | `sqlite` par défaut (ou `mysql`, avec `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) |
| `FILESYSTEM_DISK` | Disque de stockage des images |
| `SESSION_DRIVER` / `QUEUE_CONNECTION` / `CACHE_STORE` | `database` par défaut |

Pour autoriser le front, vérifie aussi la config CORS / Sanctum avec l'URL du front. <!-- À vérifier selon ta config -->

## Lancer le projet

```bash
php artisan serve
```

Mode dev complet (serveur, queue, logs, Vite) :

```bash
composer dev
```

## Tests

```bash
composer test
```

Le plan de tests est dans [`docs/PLAN_DE_TESTS.md`](docs/PLAN_DE_TESTS.md).

## Déploiement

Voir [`docs/DEPLOIEMENT.md`](docs/DEPLOIEMENT.md).

## Endpoints de l'API

### Publics

| Méthode | Route | Description |
|---|---|---|
| GET | `/api/prestations` | Liste des prestations |
| GET | `/api/produits` | Liste des produits |
| POST | `/api/login` | Connexion admin |
| POST | `/api/devis` | Création d'un devis (rate limited) |
| GET | `/api/devis/{devis}/pdf` | Téléchargement public du PDF |

### Protégés (`auth:sanctum`)

| Méthode | Route | Description |
|---|---|---|
| POST | `/api/logout` | Déconnexion |
| POST / PUT / DELETE | `/api/prestations`, `/api/prestations/{id}` | Gestion des prestations |
| POST / PUT / DELETE | `/api/produits`, `/api/produits/{id}` | Gestion des produits |
| GET | `/api/devis` | Liste des devis |
| GET | `/api/devis/{devis}` | Détail d'un devis |
| GET | `/api/devis/{devis}/download` | Téléchargement du PDF (admin) |
| PATCH | `/api/devis/{devis}/statut` | Mise à jour du statut |
| GET | `/api/images` | Liste des images |
| POST | `/api/upload` | Upload d'une image |
| DELETE | `/api/images/{filename}` ou `/api/images` | Suppression d'image(s) |
| POST / DELETE | `/api/directories` | Création / suppression de dossier |

Les routes protégées demandent le header `Authorization: Bearer <token>`.

## Structure

app/ # Controllers, models, logique métier
config/ # Configuration Laravel
database/ # Migrations, factories, seeders
docs/ # Déploiement et plan de tests
routes/ # api.php, web.php, console.php
tests/ # Tests automatisés

## Auteur

[Sckertch](https://github.com/Sckertch)
