<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('monitor:prune')->dailyAt('03:00')->withoutOverlapping();
