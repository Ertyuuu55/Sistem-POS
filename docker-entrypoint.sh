#!/bin/bash
set -e

cd /app/laravel

# 1. Copy .env if not exists
if [ ! -f .env ]; then
    echo "Creating .env file from .env.example..."
    cp .env.example .env
fi

# 2. Set storage permissions
echo "Setting permissions..."
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chmod -R 777 storage bootstrap/cache

# 3. Install composer dependencies if vendor is missing or incomplete
if [ ! -d "vendor" ] || [ ! -f "vendor/autoload.php" ]; then
    echo "Installing Composer dependencies..."
    composer install --no-interaction --prefer-dist --optimize-autoloader
fi

# 4. Generate app key if needed
if ! grep -q "^APP_KEY=base64:" .env; then
    echo "Generating Application Key..."
    php artisan key:generate --force
fi

# 5. Run database migrations
echo "Running database migrations..."
php artisan migrate --force

echo "Starting Laravel Server on port 8000..."
exec php artisan serve --host=0.0.0.0 --port=8000
