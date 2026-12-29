# The day's orders from the ERP

The gate screen shows the orders of the day, read from your ERP. **Read only:** the app runs the one
`SELECT` you give it, with the day bound as `:from` and `:to`. Use a database account that can read and
nothing else. What guards type stays in the app's own database. The last copy is kept, so the gate works
when the ERP does not answer.

1. **PHP driver (Ubuntu, SQL Server):** `sudo apt install -y php-sybase freetds-bin`, restart PHP-FPM,
   check `php -m | grep -i dblib`.
2. **`.env` on the server** (never in git or chat): `ERP_ENABLED=true`, `ERP_DRIVER=dblib`, `ERP_HOST`,
   `ERP_PORT`, `ERP_DATABASE`, `ERP_USERNAME`, `ERP_PASSWORD`. If Greek comes out garbled, `ERP_ENCODING=Windows-1253`.
3. **Look around:** `php artisan erp:discover` lists table structure; `php artisan erp:peek TABLE --columns=A,B`
   shows a few rows (pick columns without personal data).
4. **Query:** copy [erp.example.yaml](erp.example.yaml) to `storage/app/erp.yaml` and write your own.
   `sudo chgrp www-data storage/app/erp.yaml && sudo chmod 640 storage/app/erp.yaml`
5. **Test:** `php artisan erp:test` (or `erp:test 2027-01-15`), then `php artisan config:cache` as the web user.

The screen asks the ERP again at most once a minute.
