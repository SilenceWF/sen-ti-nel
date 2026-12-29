<!DOCTYPE html>
<html><head><meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 8px; }
    h1 { font-size: 14px; margin: 0 0 4px; }
    table { width: 100%; border-collapse: collapse; margin-top: 8px; }
    th, td { border: 1px solid #999; padding: 3px; text-align: left; vertical-align: top; }
    th { background: #eee; }
</style></head>
<body>
    <h1>{{ setting('company.legal_name', setting('company.name')) }} · {{ __('gate.log.title') }}</h1>
    <div>{{ local_date($filters['from']) }} – {{ local_date($filters['to']) }} · {{ local_dt(now()) }}</div>
    <table>
        <thead><tr>@foreach ($headers as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
        <tbody>@foreach ($rows as $row)<tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@endforeach</tbody>
    </table>
</body></html>
