<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment('Rawat kos dengan lebih mudah.');
})->purpose('Display an inspiring quote');

Schedule::command('dw:refresh')->daily();
