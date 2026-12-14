<?php

namespace App\Providers;

use App\Models\Analytic;
use App\Models\User;
use App\Services\AnalyticsTracker;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthAnalytics();
    }

    protected function configureAuthAnalytics(): void
    {
        Event::listen(Registered::class, function (Registered $event): void {
            $user = $event->user;
            if ($user instanceof User) {
                app(AnalyticsTracker::class)->track(Analytic::KEY_USER_REGISTERED, [
                    'user_id' => $user->id,
                    'metadata' => [
                        'email' => $user->email,
                    ],
                ]);
            }
        });

        Event::listen(Login::class, function (Login $event): void {
            $user = $event->user;
            if ($user instanceof User) {
                app(AnalyticsTracker::class)->track(Analytic::KEY_USER_LOGGED_IN, [
                    'user_id' => $user->id,
                    'metadata' => [
                        'guard' => $event->guard,
                        'remember' => $event->remember,
                    ],
                ]);
            }
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
