# Journal de Bord IA — Restaurant PFE (Sujet 2)

Ce journal trace l'avancement étape par étape, les problèmes rencontrés et les corrections apportées.

---

## Étape 0 — Initialisation & Diagnostic de l'environnement
- **Action** : Inspection du dépôt `restaurant-pfe`. Création du premier commit (`chore: initialisation du squelette Symfony 7.4`) avec le squelette existant.
- **Observation** :
  - `php` n'est pas installé globalement sur l'hôte Windows ; Docker Desktop est disponible (`docker.exe`).
  - `composer.json` contient déjà les dépendances (`orm-pack`, `easyadmin-bundle`, `security-bundle`, `twig-bundle`, `ux-turbo`, `stimulus-bundle`, `http-client`, `monolog-bundle`, `validator`), mais les recettes Flex (`config/bundles.php` et `config/packages/*.yaml`) n'ont pas encore été générées.
- **Décision / Correction** :
  - Création de `.env.example`, `docs/DECISIONS.md` et `docs/ai-traces/JOURNAL.md`.
  - Mise en place rapide de l'environnement Docker (PHP 8.3-FPM + MySQL 8) ou conteneur de travail pour exécuter Composer/Symfony CLI/PHPUnit, et ajout manuel des configurations de bundles manquantes.
