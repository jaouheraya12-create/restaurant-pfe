# Journal des Décisions d'Architecture (ADR)

Ce document consigne les choix techniques et métier structurants du projet **Restaurant PFE (Sujet 2 : carte, cuisine, stocks)**, ainsi que les réponses argumentées aux 5 questions clés.

---

## 1. Questions métier à trancher

### Décision 1 — Coût d'un plat déjà servi quand le prix d'achat évolue
- **Date** : 2026-12-02
- **Décision** : Le coût d'un plat déjà vendu/servi est **figé (snapshot)** sur la `OrderLine` (`unitPrice` et `unitCost`) au moment de la commande. Le coût moyen unitaire (`averageCost`) de l'ingrédient est mis à jour selon la méthode du **Coût Moyen Pondéré (CMP)** lors de chaque réception d'achat (`PurchaseOrder`), ce qui n'affecte que les futures commandes.
- **Alternatives considérées** : Recalculer dynamiquement le coût depuis les prix actuels (fausse l'historique comptable et les marges passées) ; FIFO par lot (complexité excessive pour le périmètre).
- **Justification** : Garantit l'intégrité comptable des marges historiques tout en reflétant l'évolution des coûts d'achat sur les ventes futures.

### Décision 2 — Enregistrement des pertes
- **Date** : 2026-12-02
- **Décision** : Les pertes sont enregistrées comme des `StockMovement` typés (`type = loss`) avec un motif explicite (`waste_reason` : casse, péremption, erreur cuisine) et valorisées au `averageCost` courant de l'ingrédient, distinctes des mouvements de `consumption`.
- **Alternatives considérées** : Déduire silencieusement du stock ou mélanger avec la consommation (rend impossible le pilotage du gaspillage).
- **Justification** : Permet au gérant de mesurer séparément la consommation réelle liée aux ventes et les pertes opérationnelles.

### Décision 3 — Statut d'un menu composé (« entrée + plat + dessert au choix »)
- **Date** : 2026-12-02
- **Décision** : `Menu` est une **entité distincte** de `Dish`, composée de `MenuItem` (catégorie/slot + plats éligibles) et dotée de son propre prix de vente. Lors d'une commande, les choix effectifs du client créent des `OrderLine` liées aux `Dish` choisis (ou référençant le menu), et la décrémentation s'effectue sur les recettes des plats effectivement choisis. Un menu est indisponible dès qu'un de ses slots n'a plus aucun plat disponible.
- **Alternatives considérées** : Modéliser un menu comme un `Dish` avec une recette moyenne (imprécis sur les stocks et les allergènes).
- **Justification** : Reflète exactement la réalité de la cuisine et garantit une décrémentation de stock exacte.

### Décision 4 — Stock négatif autorisé ou refusé
- **Date** : 2026-12-02
- **Décision** : Le stock d'un ingrédient **ne peut jamais devenir négatif** lors d'une commande ou d'une validation cuisine. La commande est refusée avec un message explicite si le stock est insuffisant (vérifié sous verrou pessimiste `LockMode::PESSIMISTIC_WRITE`). Les écarts d'inventaire physique négatifs sont ramenés à 0 minimum ou régularisés par `Inventory` + `StockMovement(inventory)`.
- **Alternatives considérées** : Autoriser le stock négatif et régulariser a posteriori (masque les ruptures réelles et provoque des erreurs de prise de commande en salle).
- **Justification** : Assure la cohérence stricte entre la carte affichée au serveur et la capacité réelle de la cuisine.

### Décision 5 — Information allergène absente ou incohérente (Open Food Facts)
- **Date** : 2026-12-02
- **Décision** : Une absence d'information ou une réponse ambiguë/échouée d'Open Food Facts positionne explicitement `allergenStatus = unknown` (« allergènes inconnus / à vérifier ») — **jamais** « sans allergène ». La saisie manuelle (`allergenStatus = manual`) est prioritaire et préservée lors des synchronisations. Un avertissement visible est affiché sur la fiche plat dès qu'un ingrédient a le statut `unknown`.
- **Alternatives considérées** : Considérer un champ vide comme l'absence d'allergène (risque sanitaire grave).
- **Justification** : Principe de précaution alimentaire absolu.

---

## 2. Décisions techniques

### Décision 6 — Stockage des quantités en unité de base et `DECIMAL`
- **Date** : 2026-12-02
- **Décision** : Toutes les quantités de stock, recettes, achats et mouvements sont stockées en `DECIMAL(12, 4)` (et prix/coûts en `DECIMAL(10, 4)`) dans l'unité de base de la famille (`g` pour masse, `ml` pour volume, `piece` pour pièce).
- **Justification** : Évite les erreurs d'arrondi flottant (`float`) et simplifie les calculs récursifs de recettes et de coûts.

### Décision 7 — Verrouillage pessimiste pour la concurrence
- **Date** : 2026-12-02
- **Décision** : Utilisation de `LockMode::PESSIMISTIC_WRITE` dans une transaction Doctrine lors de la décrémentation des stocks (`StockService`), avec tri déterministe des IDs d'ingrédients avant verrouillage pour prévenir les deadlocks.
- **Justification** : Empêche deux commandes simultanées de consommer le dernier stock disponible.

### Décision 8 — Environnement d'exécution via Docker
- **Date** : 2026-12-02
- **Décision** : L'environnement cible repose sur `docker-compose.yml` (`php-fpm` 8.2+, `nginx`, `mysql:8`) car PHP n'est pas installé nativement sur le poste hôte Windows.
- **Justification** : Garantit la reproductibilité exacte et permet de valider `docker compose up --build` directement.
