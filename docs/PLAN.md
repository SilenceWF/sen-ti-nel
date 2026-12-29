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
