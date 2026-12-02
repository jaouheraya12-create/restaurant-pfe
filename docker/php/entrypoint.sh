#!/usr/bin/env sh
set -e

cd /var/www/html

if [ ! -d "vendor" ] || [ ! -f "vendor/autoload.php" ] || [ ! -f "vendor/bin/phpunit" ]; then
    composer update --no-interaction --prefer-dist
fi

# Ensure var directory is writable
mkdir -p var/cache var/log
chown -R www-data:www-data var

echo "En attente de MySQL..."
until php -r "
    try {
        new PDO('mysql:host=mysql;port=3306;dbname=restaurant', 'restaurant', 'restaurant');
        exit(0);
    } catch (Throwable \$e) {
        exit(1);
    }
"; do
    sleep 2
done
echo "MySQL est prêt."

php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

# Charge les fixtures uniquement si la table unit est vide
UNIT_COUNT=$(php -r "
    \$pdo = new PDO('mysql:host=mysql;port=3306;dbname=restaurant', 'restaurant', 'restaurant');
    echo (int) \$pdo->query('SELECT COUNT(*) FROM unit')->fetchColumn();
" 2>/dev/null || echo "0")

if [ "$UNIT_COUNT" = "0" ]; then
    echo "Chargement des fixtures de démonstration..."
    php bin/console doctrine:fixtures:load --no-interaction --append || true
fi

php bin/console cache:clear --no-warmup || true
chown -R www-data:www-data var

exec "$@"
