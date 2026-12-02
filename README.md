# Restaurant PFE — Sujet 2 : Carte, Cuisine & Stocks

Application de gestion opérationnelle d'un restaurant (prise de commande en salle, écran cuisine KDS, gestion des stocks en unité de base, recettes récursives, coûts/marges, inventaires, pertes et allergènes Open Food Facts) développée avec **Symfony 7.4**, **PHP 8.3**, **MySQL 8**, **EasyAdmin 4**, **Twig** et **Docker**.

## Niveaux atteints (Sujet 2)
- **Niveau 1 — Modéliser** : Schéma Doctrine complet (`Unit`, `Ingredient`, `Supplier`, `PurchaseOrder`, `Recipe`/`RecipeLine` récursives, `Dish`, `Menu`/`MenuItem`, `Order`/`OrderLine`, `StockMovement`, `Inventory`, `User`), migration initiale, fixtures réalistes (50 ingrédients, 20 plats marocains & classiques, 4 préparations de base, 2 menus, 3 rôles), EasyAdmin 4, `docs/MODELE.md`.
- **Niveau 2 — Règles métier** : Conversions d'unités (`DECIMAL`), résolution récursive anti-cycles, décrémentation transactionnelle avec `LockMode::PESSIMISTIC_WRITE`, stock jamais négatif, snapshot coût/prix, CMP à la réception d'achats, pertes typées, inventaire, annulations, tests unitaires et d'intégration PHPUnit.
- **Niveau 3 — Produit** : Authentification par rôle, écran serveur (plats grisés si indisponibles), écran cuisine KDS (transitions en un clic + rafraîchissement auto), tableau de bord gérant (marges, best-sellers Chart.js, valeur stock, alertes, réapprovisionnement par moyenne mobile, déclaration de pertes).
- **Niveau 5 — Livrer** : `docker-compose.yml` (`php-fpm`, `nginx`, `mysql:8` + healthcheck), entrypoint automatique (migrations + fixtures au premier lancement), `INSTALL.md`.
- **Niveau 4 — API externe** : `OpenFoodFactsClient` (API v2, cache, timeouts, `MockHttpClient`), statut explicite « inconnu / à vérifier », priorité à la saisie manuelle, commande `app:off:sync`.

## Lancement rapide
```bash
docker compose up --build
```
Accès : **http://localhost:8080** (voir [INSTALL.md](INSTALL.md) pour les tests PHPUnit et le dépannage).

## Comptes de démonstration
Mot de passe : `password123`
- **Serveur** : `serveur@restaurant.local`
- **Cuisine** : `cuisine@restaurant.local`
- **Gérant** : `gerant@restaurant.local`

## Documentation
- [docs/MODELE.md](docs/MODELE.md) — Modèle de données & diagramme Mermaid
- [docs/DECISIONS.md](docs/DECISIONS.md) — Décisions d'architecture & 5 questions métier
- [docs/NOTE_CONCEPTUELLE.md](docs/NOTE_CONCEPTUELLE.md) — Note conceptuelle (1 page)
- [docs/ai-traces/JOURNAL.md](docs/ai-traces/JOURNAL.md) — Journal des traces IA
