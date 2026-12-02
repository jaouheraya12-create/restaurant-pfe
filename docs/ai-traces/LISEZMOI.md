# Traces IA — Restaurant PFE

## Outils utilisés et rôle
- **Antigravity (Google Deepmind)** : agent de développement utilisé pour structurer l'architecture Symfony 7.4, générer les entités Doctrine, les migrations, les services métier (`StockService`, `RecipeResolver`, `UnitConverter`, `OpenFoodFactsClient`), les contrôleurs, les vues Twig, les tests PHPUnit et la configuration Docker.

## Contenu du dossier `docs/ai-traces/`
- `JOURNAL.md` : journal chronologique des étapes, problèmes rencontrés et corrections appliquées.
- `LISEZMOI.md` : présent document de synthèse.

## 3 enseignements clés
1. **Où l'IA fait gagner du temps** : création rapide et cohérente d'un domaine métier complet (16 entités, fixtures réalistes de 50 ingrédients et 20 plats, CRUD EasyAdmin et tests associés) tout en respectant les conventions Symfony.
2. **Où l'IA peut se tromper / limites rencontrées** :
   - Sur Windows, les fins de ligne CRLF dans `entrypoint.sh` peuvent casser l'exécution dans un conteneur Linux (`exec: no such file or directory`).
   - Un squelette Symfony sans recettes Flex exécutées nécessite de déclarer manuellement `config/bundles.php` et `config/packages/*.yaml`, et d'ajouter `doctrine-fixtures-bundle` / `phpunit` dans `composer.json`.
3. **Comment cela a été repéré et corrigé** : inspection systématique de `config/bundles.php` et `vendor/` dès l'initialisation, ajout explicite de `.gitattributes` (`*.sh text eol=lf`), et vérification réelle via `docker compose up --build` et `phpunit`.
