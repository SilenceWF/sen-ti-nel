# sen-ti-nel

A self-hosted gate log: which vehicles and visitors came in and left each company site, and when.
Guards record at the gate; security, auditors and management read. [Ελληνικά](README.el.md)

## What it does

- **Gate screen:** one plate box, the day's loading list from the ERP, arrived and left, walk-ins,
  company cars that drive out and come back.
- **On site now**, and a **log** with search, Excel and PDF export.
- Greek and Latin look-alike letters count as the same plate. A wrong entry is struck through, never rewritten.
- Microsoft Entra ID sign-in, roles checked on the server, a hash-chained audit trail without names or plates,
  retention periods, `/privacy` and `/me/data`. No external CDNs.

| Role | May |
| --- | --- |
| Guard | record at the gate of their site and read that site's log |
| Office | fill in carriers, plates and production, read every site, export |
| Reader | read every site and export |
| Auditor | the same, plus the audit log |
| Administrator | everything, plus users, sites and settings |

## Try it

PHP 8.3+, Composer and Node 22+.

```bash
composer install
npm ci && npm run build
cp .env.example .env
php artisan key:generate
# in .env for a local try: APP_ENV=local, ENABLE_LOCAL_AUTH=true
php artisan migrate
php artisan pack:install packs/demo
php artisan demo:orders
php artisan serve
```

Demo sign-ins (password `password`): `guard@`, `viewer@`, `auditor@`, `admin@helios-foods.example`.
**They are for trying only.** A SQLite database copied to a server takes them with it.

## Your company

Copy `packs/_skeleton`, fill it in and install it ([docs/PACK_GUIDE.md](docs/PACK_GUIDE.md)).
Connect the order list: [docs/ERP.md](docs/ERP.md). Server: [docs/HOSTING_UBUNTU.md](docs/HOSTING_UBUNTU.md). Personal data: [docs/PRIVACY.md](docs/PRIVACY.md).

The server's scheduler must run (`php artisan schedule:run` every minute) for retention and directory sync.

## License

Apache-2.0.
