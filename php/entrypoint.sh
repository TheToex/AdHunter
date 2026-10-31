#!/bin/sh
set -e

# Ensure all session directories exist with proper permissions
mkdir -p /var/www/sessions/adhunter \
         /var/www/sessions/crawlers/divar \
         /var/www/sessions/crawlers/sheypoor \
         /var/www/sessions/senders/rubika \
         /var/www/sessions/senders/bale \
         /var/www/sessions/senders/whatsapp 2>/dev/null || true

chmod -R 777 /var/www/sessions 2>/dev/null || true
chmod -R 777 /var/www/crawlers 2>/dev/null || true
chown -R www-data:www-data /var/www/sessions 2>/dev/null || true

exec docker-php-entrypoint "$@"
