# Plan de tests - LavageAutoBack

Outil : PHPUnit 12 via `php artisan test` (base SQLite en memoire, voir `phpunit.xml`).
Les tests sont lances automatiquement a chaque push par GitHub Actions (`.github/workflows/tests.yml`).

| ID | Fichier | Objectif | Donnees d entree | Resultat attendu |
|----|---------|----------|------------------|------------------|
| T1 | AuthTest | Connexion valide | Email et mot de passe corrects | 200 + access_token |
| T2 | AuthTest | Connexion refusee | Mauvais mot de passe | 401 + message generique |
| T3 | AuthTest | Route protegee sans token | POST /api/prestations sans token | 401 |
| T4 | AuthTest | Route protegee avec token | GET /api/devis avec token Sanctum | 200 |
| T5 | CatalogueTest | Catalogue public des prestations | GET /api/prestations | 200 + liste |
| T6 | CatalogueTest | Catalogue public des produits | GET /api/produits | 200 + liste |
| T7 | DevisTest | Prix recalcules par le serveur | Prix falsifie dans la requete | total_ht = 110.50, 2 lignes, PDF cree |
| T8 | DevisTest | Email invalide | client_email = pas-un-email | 422 |
| T9 | DevisTest | Article inexistant | id = 9999 | 422 |
| T10 | DevisTest | Quantite hors limites | quantite = 101 | 422 |
| T11 | DevisTest | Liste des devis protegee | GET /api/devis sans token | 401 |
| T12 | DevisTest | Changement de statut | statut = accepte (admin) | 200 + statut modifie |
| T13 | DevisTest | Statut invalide | statut = inconnu | 422 |
| T14 | DevisTest | PDF public juste apres creation | GET /api/devis/{id}/pdf | 200 application/pdf |
| T15 | DevisTest | PDF public expire | devis cree il y a 10 minutes | 410 + expired |

## Execution

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan test
```

Note : T7 valide l email par DNS (`email:rfc,dns`), une connexion Internet est donc necessaire.

## Resultat

A completer avec une capture de `php artisan test` (tous les tests au vert) et une capture de l onglet Actions de GitHub.
