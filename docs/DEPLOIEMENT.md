# Guide de deploiement - LavageAutoBack

API Laravel (Sanctum, DomPDF) deployee sur un serveur PHP + MySQL.

## 1. Prerequis

- PHP 8.3 ou plus (exige par `composer.json`)
- Extensions PHP : mbstring, xml, dom, gd, intl, pdo_mysql, openssl, tokenizer, fileinfo
- Composer 2
- MySQL 8 ou MariaDB
- Serveur web (Apache ou Nginx) dont la racine pointe sur le dossier `public/`
- Git

## 2. Recuperation du code

```bash
git clone https://github.com/Sckertch/LavageAutoBack.git
cd LavageAutoBack
composer install --no-dev --optimize-autoloader
```

## 3. Configuration

```bash
cp .env.example .env
php artisan key:generate
```

Variables a renseigner dans `.env` :

| Variable | Valeur en production |
|----------|----------------------|
| APP_ENV | production |
| APP_DEBUG | false |
| APP_URL | URL publique de l API |
| DB_CONNECTION | mysql |
| DB_HOST, DB_PORT | adresse du serveur MySQL |
| DB_DATABASE, DB_USERNAME, DB_PASSWORD | base et utilisateur dedies |

Le fichier `.env` contient des secrets : il ne doit jamais etre versionne.

## 4. Base de donnees

```bash
php artisan migrate --force
```

Compte administrateur (il n y a pas d inscription publique) :

```bash
php artisan tinker
>>> App\Models\User::create(['name' => 'Admin', 'email' => 'admin@exemple.fr', 'password' => 'MotDePasseFort']);
```

Le mot de passe est hache automatiquement (cast hashed).

## 5. Droits et optimisation

```bash
chmod -R 775 storage bootstrap/cache
php artisan config:cache
php artisan route:cache
```

Les PDF des devis sont enregistres dans `storage/app/private/devis/` : ce dossier doit etre sauvegarde.

## 6. Liaison avec le front

- Dans le front LavageAuto, definir `VITE_API_URL` avec l URL de l API puis lancer `npm run build`.
- Autoriser l URL du front dans la configuration CORS de Laravel.

## 7. Verification

- `GET /api/prestations` renvoie la liste en JSON.
- La connexion admin renvoie un token.
- La creation d un devis genere un PDF.

## 8. Mise a jour

```bash
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
```

## 9. Integration continue

A chaque push sur `main` et a chaque pull request, GitHub Actions installe les dependances et lance `php artisan test`. Le deploiement reste manuel (etapes ci-dessus).
