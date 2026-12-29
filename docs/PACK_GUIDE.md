# Company pack

A folder (or a zip of it) with what is specific to your company. It stays out of git.
Start from `packs/_skeleton`; `packs/demo` is a filled-in fictional example.

| File | Holds |
| --- | --- |
| `pack.yaml` | company name and contacts, languages, timezone, logo and colours, `retention:` |
| `sites.yaml` | the places with a gate: `key` (never changes) and `name` |
| `departments.yaml` | departments people belong to |
| `people.csv` | first accounts: `name,email,role,departments,job_title,password` |

Roles: `guard`, `viewer`, `auditor`, `admin`. Retention keys: `visit_months` (default 12),
`notification_days` (90).

Install: `php artisan pack:install /path/to/pack`, or upload a zip in Admin → Settings.
Check without installing: `php artisan pack:install /path/to/pack --validate-only`.
