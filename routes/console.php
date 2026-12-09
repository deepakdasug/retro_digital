<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


// Regenerate at least daily so newly published pages are always present. The
// sitemap is also flushed automatically whenever content is saved or deleted.
Schedule::command('sitemap:generate')->daily();
