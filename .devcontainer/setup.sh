#!/usr/bin/env bash
set -e
cd "$(dirname "$0")/.."

echo "==> Installing PHP dependencies..."
composer install --no-interaction --prefer-dist

echo "==> Preparing .env..."
cp -n .env.example .env || true
php artisan key:generate --ansi

echo "==> Setting up SQLite database..."
mkdir -p database
touch database/database.sqlite

echo "==> Running migrations + seeder..."
php artisan migrate:fresh --seed --ansi

echo ""
echo "============================================================"
echo " Setup selesai."
echo " Jalankan server dengan:"
echo "   php artisan serve --host=0.0.0.0 --port=8000"
echo ""
echo " Login default (akun admin/pusat hasil seeder):"
echo "   Email    : admin@admin.com"
echo "   Password : password"
echo "============================================================"
