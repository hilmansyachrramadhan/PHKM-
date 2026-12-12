#!/usr/bin/env bash

# Pastikan script berhenti jika terjadi error
set -e

# Pindah ke direktori root project
PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$PROJECT_DIR"

echo "=================================================="
echo "🚀 Memulai SIMPEG & SIKEP Analytics Dashboard"
echo "📂 Direktori: $PROJECT_DIR"
echo "=================================================="

# 1. Cek file .env
if [ ! -f .env ]; then
    echo "⚠️  File .env tidak ditemukan. Menyalin dari .env.example..."
    cp .env.example .env
    php artisan key:generate
fi

# 2. Cek vendor (Composer)
if [ ! -d vendor ]; then
    echo "📦 Menginstal dependensi PHP (Composer)..."
    composer install
fi

# 3. Cek node_modules (NPM)
if [ ! -d node_modules ]; then
    echo "📦 Menginstal dependensi Frontend (NPM)..."
    npm install
fi

# 4. Info status MySQL
echo "ℹ️  Pastikan MySQL / MariaDB lokal Anda aktif (database: db_dinas_digital)."
echo "   (Contoh start MySQL via brew: brew services start mysql)"
echo ""

echo "🌐 Dashboard tersedia di : http://127.0.0.1:8000"
echo "Tekan [CTRL + C] untuk menghentikan server."
echo "=================================================="
echo ""

# Jalankan Laravel backend & Vite frontend secara bersamaan
if [ -f node_modules/.bin/concurrently ]; then
    ./node_modules/.bin/concurrently -k -p "[{name}]" -n "Laravel,Vite" -c "cyan.bold,green.bold" \
        "php artisan serve" \
        "npm run dev"
else
    trap 'kill $(jobs -p) 2>/dev/null' EXIT
    php artisan serve &
    npm run dev &
    wait
fi
