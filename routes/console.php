<?php

use App\Jobs\Maintenance\ScheduledPurgeStaleData;
use App\Jobs\Metadata\ScheduledGenerateStoryboards;
use App\Jobs\ScheduledIndexFiles;
use Illuminate\Support\Facades\Schedule;

Schedule::job(new ScheduledIndexFiles)->twiceDaily()->withoutOverlapping()->environments(['staging', 'production']);
Schedule::job(new ScheduledGenerateStoryboards)->dailyAt(3)->withoutOverlapping();
Schedule::job(new ScheduledPurgeStaleData)->monthly()->withoutOverlapping();

Schedule::command('auth:clear-resets')->everyFifteenMinutes();
Schedule::command('sanctum:prune-expired --hours=2')->daily();

if (config('pulse.mode') === 'scheduled') {
    Schedule::command('pulse:work --stop-when-empty')->everyMinute()->withoutOverlapping();
    Schedule::command('pulse:check --once')->everyMinute();
}

if (app()->environment('demo')) {
    Schedule::command('demo:reset')->everyFifteenMinutes()->withoutOverlapping();
}

if (config('queue.default') === 'redis') {
    Schedule::command('horizon:snapshot')->everyFiveMinutes();
}
