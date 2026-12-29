# Plan and status

## Done
- Sign-in (local and Entra), roles, sites, company packs, audit trail, retention, `/privacy`, `/me/data`.
- Gate screen: plate search, arrived and left, walk-ins, company cars out and back, on site now.
- Log with filters, Excel and PDF.
- Read-only ERP feed, waiting for the real query (docs/ERP.md).

## Next
- The query and the column mapping, taken from the source of the old loading screen.
- The office functions of the old screen: reorder rows, copy unexecuted orders, add production rows, filters.
  Built after reading how the old screen does them.
- Visitors and company cars from the Hub (needs a signed read-only endpoint in mon-o-lith).
- Hosting guide for nginx and PHP-FPM.
- Which site an order belongs to, if the ERP knows.

## Continuing this work in another session

Develop on `claude/first-version`; ask before anything goes to `main`. No pull requests unless asked.

Agreed with the owner:
- The app fully replaces the old loading screen, with everything it has. No data migration.
- Orders come from the ERP through a read-only account. Plates and edits are stored in this app only.
- Guards sign in with their own accounts. Four sites, one gate each. Trucks, visitors and company cars.
- The old screen is a PHP page that returns finished HTML, so its source files are needed for the queries
  and office functions. Read them only: the old server is live, change nothing there, and keep its
  addresses, queries and passwords out of git and out of the chat.
- The owner likes short answers and copy-paste steps. Windows commands must work in PowerShell 5.1.
