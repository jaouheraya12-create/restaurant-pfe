# Modèle de Données — Restaurant PFE (Sujet 2)

## 1. Diagramme Entité-Association (Mermaid)

```mermaid
erDiagram
    UNIT ||--o{ INGREDIENT : "baseUnit"
    UNIT ||--o{ RECIPE : "yieldUnit"
    UNIT ||--o{ RECIPE_LINE : "unit"
    UNIT ||--o{ PURCHASE_ORDER_LINE : "unit"

    INGREDIENT ||--o{ RECIPE_LINE : "ingredient"
    INGREDIENT ||--o{ PURCHASE_ORDER_LINE : "ingredient"
    INGREDIENT ||--o{ STOCK_MOVEMENT : "ingredient"
    INGREDIENT ||--o{ INVENTORY_LINE : "ingredient"

    SUPPLIER ||--o{ PURCHASE_ORDER : "supplier"
    PURCHASE_ORDER ||--|{ PURCHASE_ORDER_LINE : "lines"

    RECIPE ||--|{ RECIPE_LINE : "lines"
    RECIPE ||--o{ RECIPE_LINE : "subRecipe (recursif)"
    RECIPE ||--o{ DISH : "recipe"

    MENU ||--|{ MENU_ITEM : "items"
    MENU_ITEM }o--o{ DISH : "dishes"

    APP_USER ||--o{ RESTAURANT_ORDER : "createdBy"
    APP_USER ||--o{ INVENTORY : "createdBy"

    RESTAURANT_ORDER ||--|{ ORDER_LINE : "lines"
    DISH ||--o{ ORDER_LINE : "dish"
    MENU ||--o{ ORDER_LINE : "menu (optionnel)"

    INVENTORY ||--|{ INVENTORY_LINE : "lines"
```

## 2. Explication des choix de modélisation

1. **Unités et précision (`Unit`, `DECIMAL`)** :
   - Chaque unité appartient à une famille (`mass`, `volume`, `piece`) et possède un facteur vers l'unité de base (`g`, `ml`, `piece`).
   - Les stocks, mouvements, coûts moyens et quantités de recettes sont stockés en `DECIMAL(12,4)` / `DECIMAL(10,4)` afin d'éviter toute erreur d'arrondi flottant.
2. **Recettes récursives (`Recipe`, `RecipeLine`)** :
   - Une `RecipeLine` référence soit un `Ingredient`, soit une `subRecipe` (`Recipe` marquée `isSubRecipe = true`, ex. *Sauce Tomate Maison*, *Chermoula*, *Fond de Volaille*).
   - Les cycles sont interdits par validation métier (`RecipeResolver`) avant toute persistance ou calcul.
3. **Menus composés (`Menu`, `MenuItem`)** :
   - Un menu est une entité distincte avec son propre prix et des créneaux (`MenuItem`, ex. Entrée / Plat / Dessert) proposant chacun une liste de `Dish` éligibles.
4. **Traçabilité financière et stock (`OrderLine`, `StockMovement`)** :
   - `OrderLine` fige le `unitPrice` et le `unitCost` (snapshot au moment de la commande) et suit le cycle de vie cuisine (`pending` → `preparing` → `ready` → `served` / `cancelled`).
   - `StockMovement` est un journal immuable typé (`purchase`, `consumption`, `loss`, `inventory`, `correction`) avec motif de perte (`breakage`, `expiry`, `kitchen_error`) et référence à l'entité source.
5. **Allergènes & Sécurité alimentaire (`Ingredient`)** :
   - Chaque ingrédient porte `allergens`, `traces` et un `allergenStatus` explicite (`unknown`, `synced`, `manual`). L'absence de données n'est jamais assimilée à « sans allergène ».
