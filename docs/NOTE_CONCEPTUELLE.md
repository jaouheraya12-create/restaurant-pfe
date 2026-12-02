# Note Conceptuelle — Gestion d'un Restaurant (Sujet 2)

## 1. Pourquoi ce sujet
La gestion d'un restaurant combine des contraintes temps réel (prise de commande en salle, exécution en cuisine) et des contraintes comptables/sanitaires strictes (coût matière, rupture de stock, traçabilité des pertes, allergènes). Ce sujet permet de concevoir un système transactionnel complet où chaque vente impacte immédiatement les stocks et la rentabilité.

## 2. Découpage du besoin
Le système s'articule autour de trois profils opérationnels :
- **Serveur (`ROLE_SERVEUR`)** : ouverture de tables, consultation de la carte avec disponibilité calculée en temps réel et allergènes visibles, envoi des commandes.
- **Cuisine (`ROLE_CUISINE`)** : écran KDS ordonné par arrivée, passage des lignes de `pending` → `preparing` → `ready` → `served` en un clic.
- **Gérant (`ROLE_GERANT`)** : pilotage des marges par plat, suivi des best-sellers, valorisation du stock, alertes de rupture, suggestions de réapprovisionnement, déclaration des pertes et back-office EasyAdmin.

## 3. Choix d'architecture
- **Monolithe modulaire Symfony 7.4 + Twig** : pas de SPA ni de microservice séparé, afin de livrer rapidement un produit maintenable et testable.
- **Précision financière et stock** : toutes les quantités sont ramenées en unité de base (`g`, `ml`, `piece`) et stockées en `DECIMAL` (`bcmath` côté PHP).
- **Service Layer & Concurrence** : toute la logique critique réside dans `UnitConverter`, `RecipeResolver`, `StockService`, `OrderService` et `ReplenishmentService`. Les décrémentations utilisent `LockMode::PESSIMISTIC_WRITE` dans une transaction Doctrine avec tri des IDs pour éviter les deadlocks et garantir qu'aucun stock ne devienne négatif.
- **Sécurité alimentaire** : l'API Open Food Facts v2 complète les fiches ingrédients via code-barres, mais toute donnée absente force le statut `unknown` (« à vérifier ») et la saisie manuelle reste prioritaire.

## 4. Ordre d'avancement
Développement itératif strict : **Niveau 1** (modèle + migrations + fixtures + EasyAdmin) → **Niveau 2** (règles métier + tests unitaires et intégration) → **Niveau 3** (écrans par rôle) → **Niveau 5** (Docker Compose reproductible) → **Niveau 4** (Open Food Facts + `MockHttpClient`).

## 5. Place de l'IA
L'IA (Antigravity) a servi d'accélérateur d'ingénierie sous contrôle strict : génération des entités, migrations, services, tests et documentation, avec traçabilité complète dans `docs/ai-traces/`. Une fois la base Docker et les niveaux 1 à 5 validés, un module IA optionnel (prévision déterministe, assistant gérant lecture seule, anti-gaspillage) peut être greffé sans compromettre le cœur transactionnel.

## 6. Avec une semaine de plus
- Ajout d'un module de prévision de consommation (lissage exponentiel avec saisonnalité week-end) et d'alerte anti-gaspillage sur DLC.
- Gestion multi-dépôts et réception partielle de bons de commande fournisseurs avec scan de code-barres en mobilité.
- Export comptable mensuel (CSV/PDF) des marges, pertes et écarts d'inventaire.

---
*Pour générer le PDF localement : `pandoc docs/NOTE_CONCEPTUELLE.md -o docs/NOTE_CONCEPTUELLE.pdf` ou export Markdown → PDF via VS Code / navigateur.*
