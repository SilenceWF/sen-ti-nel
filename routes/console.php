<?php

use Illuminate\Support\Facades\Schedule;

// Today's orders, ready before anyone asks (does nothing until the ERP is connected).
Schedule::command('orders:refresh')->everyTwoMinutes()->withoutOverlapping(10);

// Retention periods (docs/PRIVACY.md).
Schedule::command('privacy:prune')->dailyAt('01:45')->withoutOverlapping();

// Nightly Microsoft 365 directory sync (does nothing until switched on in Admin → Settings).
Schedule::command('entra:sync')->dailyAt('02:15')->withoutOverlapping();
