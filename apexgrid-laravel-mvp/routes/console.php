<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

// Sinkronisasi kalender & pembalap otomatis setiap hari pukul 02:00 UTC
Schedule::command('f1:sync-season')->dailyAt('02:00')->withoutOverlapping();
