# Hosting on Ubuntu (nginx + PHP-FPM)

No Docker, Composer or Node on the server: build on Windows, copy the folder, start with an empty database.
Replace `gates.company.local`, `user@server`, and `other.company.local` (a site already served there, whose
certificate is reused) with your own. The DNS name must point to the server.

## 1. Pack (Windows, PowerShell)

```powershell
cd C:\laragon\www\sen-ti-nel
git pull
composer install
npm ci
npm run build
cd ..
tar -czf $HOME\sen-ti-nel.tar.gz --exclude=node_modules --exclude=public/hot --exclude=.git --exclude=.env --exclude=database.sqlite --exclude=storage/logs/* sen-ti-nel
scp $HOME\sen-ti-nel.tar.gz user@server:/tmp/
```

Your company pack (`packs/<name>`) travels in the archive. The database and `.env` do not, so no demo
accounts reach the server.

## 2. Install (Ubuntu)

```bash
sudo apt update && sudo apt install -y nginx php-fpm php-cli php-sqlite3 php-mysql php-mbstring php-xml php-intl php-zip php-gd php-curl php-bcmath php-sybase freetds-bin
sudo mkdir -p /var/www && sudo tar -xzf /tmp/sen-ti-nel.tar.gz -C /var/www
cd /var/www/sen-ti-nel
sudo rm -f bootstrap/cache/*.php storage/framework/views/*.php
sudo mkdir -p storage/logs && sudo touch database/database.sqlite
sudo cp .env.example .env
sudo sed -i 's|^APP_URL=.*|APP_URL=https://gates.company.local|; s|^SESSION_SECURE_COOKIE=.*|SESSION_SECURE_COOKIE=true|' .env
sudo chown -R root:www-data .
sudo chown -R www-data:www-data storage bootstrap/cache database
sudo chmod -R o= .env storage database packs
sudo php artisan key:generate --force
sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan pack:install packs/YOURPACK
sudo -u www-data php artisan user:admin you@company.example "Your Name"
sudo -u www-data php artisan user:password you@company.example
```

## 3. nginx and the scheduler

```bash
CERT=$(sudo awk '$1=="ssl_certificate"{print $2; exit}' /etc/nginx/sites-available/other.company.local)
KEY=$(sudo awk '$1=="ssl_certificate_key"{print $2; exit}' /etc/nginx/sites-available/other.company.local)
echo "$CERT $KEY"
```

Both paths must show. Then:

```bash
sudo tee /etc/nginx/sites-available/gates.company.local >/dev/null <<NGINX
server {
    listen 80;
    server_name gates.company.local;
    return 301 https://\$host\$request_uri;
}
server {
    listen 443 ssl;
    server_name gates.company.local;
    root /var/www/sen-ti-nel/public;
    index index.php;
    ssl_certificate ${CERT%;};
    ssl_certificate_key ${KEY%;};
    location / { try_files \$uri \$uri/ /index.php?\$query_string; }
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php-fpm.sock;
        fastcgi_read_timeout 120;
    }
    location ~ /\.(?!well-known) { deny all; }
}
NGINX
sudo ln -sf /etc/nginx/sites-available/gates.company.local /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
echo '* * * * * www-data cd /var/www/sen-ti-nel && php artisan schedule:run >/dev/null 2>&1' | sudo tee /etc/cron.d/sen-ti-nel
```

## 4. After the first sign-in

- Admin → Sites: your gates. Admin → Users: guards, each with their gate.
- ERP: [ERP.md](ERP.md). History: below.
- Microsoft sign-in: register `https://gates.company.local/auth/microsoft/callback` in Entra ID, fill in the
  `MICROSOFT_*` lines of `.env`, then set `ENABLE_LOCAL_AUTH=false`.
- Back up `database/database.sqlite` and `.env`.

## Updating

Pack as in step 1 and add `--exclude=sen-ti-nel/storage`, then on the server:

```bash
sudo tar -xzf /tmp/sen-ti-nel.tar.gz -C /var/www
sudo sh /var/www/sen-ti-nel/scripts/update.sh
```

The version at the foot of each page shows what is running.

## History from the old loading screen

Export its tables `order_info_table` and `production_table` as CSV, copy them to the server, then:

```bash
cd /var/www/sen-ti-nel
sudo -u www-data php artisan orders:import 2027-01-01
sudo -u www-data php artisan legacy:import /tmp/order_info_table.csv /tmp/production_table.csv
```

Both can be run again, for instance on the day you switch over. Delete the CSV files afterwards.
