#!/bin/sh
# Run on the server after unpacking a new archive over the app: sudo sh scripts/update.sh
# Your .env, database and storage are not touched by the archive.
set -e
cd "$(dirname "$0")/.."
rm -f bootstrap/cache/*.php storage/framework/views/*.php
chown -R root:www-data .
chown -R www-data:www-data storage bootstrap/cache database
chmod -R o= .env storage database packs
runuser -u www-data -- php artisan migrate --force
systemctl restart 'php*-fpm'
echo "Now running: $(runuser -u www-data -- php artisan config:show app.version | grep version)"
