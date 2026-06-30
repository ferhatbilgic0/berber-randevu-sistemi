#!/bin/bash
set -e

echo "=== PHP extension kurulumu ==="
apt-get update -qq
apt-get install -y -qq \
    php8.2-mysqli \
    php8.2-mysql \
    php8.2-mbstring \
    php8.2-xml \
    php8.2-curl \
    php8.2-zip \
    php8.2-gd \
    php8.2-intl \
    2>/dev/null || true

echo "=== Composer install ==="
composer install --no-dev --optimize-autoloader --no-interaction

echo "=== Build tamamlandi ==="
