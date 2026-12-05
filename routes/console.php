<?php

use App\Support\FacilityMaintenanceWorkflow;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('maintenance:generate-facility', function (FacilityMaintenanceWorkflow $workflow) {
    $workflow->generateDue();
})->purpose('Generate due facility maintenance assignments');

Schedule::command('maintenance:generate-facility')->daily()->timezone(config('app.display_timezone'));
