# Journal de Bord IA — Restaurant PFE (Sujet 2)

Ce journal trace l'avancement étape par étape, les problèmes rencontrés et les corrections apportées.

---

## Étape 0 — Initialisation & Diagnostic de l'environnement
- **Action** : Inspection du dépôt `restaurant-pfe`. Création du premier commit (`chore: initialisation du squelette Symfony 7.4`).
- **Observation** :
  - `php` n'est pas installé globalement sur l'hôte Windows ; Docker Desktop est disponible (`docker.exe`).
  - `composer.json` contient déjà les dépendances principales, mais `config/bundles.php` ne déclarait que `FrameworkBundle`.
- **Correction** : Configuration manuelle de `config/bundles.php`, `config/packages/*.yaml`, `.env.example`, `docs/DECISIONS.md`.

## Étape 1 — Niveau 1 : Modèle Doctrine, Migrations, Fixtures, EasyAdmin
- **Action** : Création des 16 entités (`Unit`, `Ingredient`, `Supplier`, `PurchaseOrder`, `PurchaseOrderLine`, `Recipe`, `RecipeLine`, `Dish`, `Menu`, `MenuItem`, `Order`, `OrderLine`, `StockMovement`, `Inventory`, `InventoryLine`, `User`), migration initiale `Version20261202204000.php`, `AppFixtures` (50 ingrédients, 20 plats marocains et classiques, 4 sous-recettes, 2 menus, 3 rôles) et contrôleurs EasyAdmin 4.
- **Décision** : Stockage strict en `DECIMAL` et unité de base (`g`, `ml`, `piece`), documentation avec diagramme Mermaid dans `docs/MODELE.md`.

## Étape 2 — Niveau 2 : Règles métier & Tests PHPUnit
- **Action** : Implémentation de `UnitConverter`, `RecipeResolver` (résolution récursive + détection de cycles), `StockService` (verrouillage `PESSIMISTIC_WRITE`, tri des IDs anti-deadlock, CMP sur réception d'achats, pertes typées, inventaire, annulation avant/après service), `OrderService`, `ReplenishmentService`, et tests unitaires + intégration (`phpunit.xml.dist`).

## Étape 3 — Niveau 3 : Produit (Interfaces par rôle)
- **Action** : Contrôleurs et vues Twig pour `ROLE_SERVEUR` (`/waiter` avec plats grisés si indisponibles), `ROLE_CUISINE` (`/kitchen` KDS avec transitions en 1 clic et rafraîchissement auto), `ROLE_GERANT` (`/manager` avec marges, best-sellers Chart.js, alertes, réapprovisionnement, pertes) et `/login`.

## Étape 4 — Niveau 5 : Docker Compose & INSTALL.md
- **Action** : Création de `docker/php/Dockerfile`, `docker/php/entrypoint.sh`, `docker/nginx/default.conf`, `docker-compose.yml`, `.gitattributes` (LF forcé pour `.sh`) et `INSTALL.md`.

## Étape 5 — Niveau 4 : Open Food Facts
- **Action** : Implémentation de `OpenFoodFactsClient` (API v2, cache 24h, timeout 5s, User-Agent, statut `unknown` si absent, priorité saisie manuelle), commande `app:off:sync` et tests avec `MockHttpClient`.
