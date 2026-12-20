<?php

use App\Jobs\ForceDeleteDeletedMedia;
use Illuminate\Support\Facades\Schedule;

Schedule::job(new ForceDeleteDeletedMedia)
    ->daily()
    ->onOneServer()
    ->withoutOverlapping();
