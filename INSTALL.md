# Guide d'installation et d'exécution — Restaurant PFE

## 1. Prérequis
- **Docker** & **Docker Compose** (Docker Desktop sous Windows/macOS, ou Docker Engine + plugin compose sous Linux).
- Port `8080` disponible pour l'interface web (Nginx) et `3307` pour MySQL (hôte).

## 2. Lancement en une commande
```bash
docker compose up --build
```
L'entrypoint PHP attend automatiquement que MySQL soit sain (`healthcheck`), exécute les migrations Doctrine, et charge les fixtures de démonstration au premier démarrage.

Accès à l'application : **http://localhost:8080**

## 3. Comptes de démonstration
Mot de passe commun : `password123`
- **Serveur** (`ROLE_SERVEUR`) : `serveur@restaurant.local` → `/waiter`
- **Cuisine** (`ROLE_CUISINE`) : `cuisine@restaurant.local` → `/kitchen`
- **Gérant** (`ROLE_GERANT`) : `gerant@restaurant.local` → `/manager` et `/admin` (EasyAdmin)

## 4. Lancer la suite de tests PHPUnit
```bash
docker compose exec php-fpm php bin/console doctrine:database:create --env=test --if-not-exists
docker compose exec php-fpm php bin/console doctrine:migrations:migrate --env=test --no-interaction
docker compose exec php-fpm php vendor/bin/phpunit
```

## 5. Dépannage courant
- **Port 8080 déjà occupé** : modifier `"8080:80"` dans `docker-compose.yml` (ex. `"8081:80"`).
- **MySQL pas prêt au premier lancement** : l'entrypoint boucle jusqu'à la connexion réussie ; en cas d'arrêt brutal, relancer `docker compose down -v && docker compose up --build`.
- **Particularités Windows / fins de ligne (`entrypoint.sh`)** : `entrypoint.sh` doit être en LF (`\n`). Si Git sous Windows le convertit en CRLF (`\r\n`), exécuter `git config core.autocrlf input` ou convertir avec `dos2unix`.
- **Permissions sur `var/`** : gérées automatiquement par `entrypoint.sh` (`chown -R www-data:www-data var`).
