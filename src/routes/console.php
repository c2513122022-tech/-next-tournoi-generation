<?php

use App\Models\Tournament;
use App\Models\User;
use App\Services\Notifications;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => app(Notifications::class)->reminders())->everyMinute();

Artisan::command('tournois:admin {email}', function () {
    $account = User::where('email', $this->argument('email'))->firstOrFail();
    if (Tournament::where('user_id', $account->id)->exists()) {
        $this->error('Ce compte organise déjà un tournoi. Utilisez un compte dédié.');

        return 1;
    }
    $account->role = 'super_admin';
    $account->save();
    $this->info('Accès de supervision attribué.');
});
