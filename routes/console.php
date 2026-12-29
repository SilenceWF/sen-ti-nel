<?php

use Illuminate\Support\Facades\Schedule;

// Retention periods (docs/PRIVACY.md).
Schedule::command('privacy:prune')->dailyAt('01:45')->withoutOverlapping();

// Nightly Microsoft 365 directory sync (does nothing until switched on in Admin → Settings).
Schedule::command('entra:sync')->dailyAt('02:15')->withoutOverlapping();
