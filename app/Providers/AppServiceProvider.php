<?php

namespace App\Providers;

use App\Models\User;
use App\Pulse\EagerUsers;
use App\Pulse\PulseDatabaseStorage;
use App\Services\Hardware\HardwareDetectionService;
use App\Services\Server\ServerConfigService;
use Dedoc\Scramble\Scramble;
use GuzzleHttp\Client;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Pulse\Contracts\ResolvesUsers;
use Laravel\Pulse\Contracts\Storage;
use Laravel\Pulse\Facades\Pulse;
use Opcodes\LogViewer\Facades\LogViewer;

class AppServiceProvider extends ServiceProvider {
    /**
     * Register any application services.
     */
    public function register(): void {
        if (config('services.plausible.token') && config('services.plausible.domain')) {
            $this->app->singleton('plausible.client', function () {
                return new Client([
                    'base_uri' => config('services.plausible.domain'),
                    'timeout' => 5, // Seconds
                    'http_errors' => false,
                ]);
            });
        }

        $this->app->singleton(ServerConfigService::class);
        $this->app->singleton(HardwareDetectionService::class);
        $this->app->singleton(Storage::class, PulseDatabaseStorage::class);
        $this->app->singleton(ResolvesUsers::class, EagerUsers::class);

        Scramble::ignoreDefaultRoutes();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void {
        Pulse::user(fn ($user) => [
            'name' => $user->display_name,
            'extra' => Gate::allows('admin') ? $user->email : ('@' . $user->name),
            'avatar' => $user->profile?->primaryAvatar ? asset("/storage/{$user->profile->primaryAvatar->path}") : null,
        ]);

        Gate::define('admin', function (?User $user) {
            return $user?->id === 1 || (config('app.env') === 'demo' && $user?->email === config('demo.auth_email'));
        });

        // Temporary
        Gate::define('editor', function (?User $user) {
            return $user?->id === 1 || (config('app.env') === 'demo' && $user?->email === config('demo.auth_email')) || $user->id;
        });

        LogViewer::auth(function ($request) {
            $user = $request->user();

            if (! $user) {
                return false;
            }

            if (app()->environment('demo')) {
                return $user->email === config('demo.auth_email');
            }

            return in_array($user->id, [
                1,
            ]);
        });

        ResetPassword::createUrlUsing(function (User $user, string $token) {
            $email = urlencode($user->getEmailForPasswordReset());

            return url("/reset-password/{$token}?email={$email}");
        });
    }
}
