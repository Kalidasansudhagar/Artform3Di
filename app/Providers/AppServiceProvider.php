<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One shipping calculator per request, so the active rules are loaded once.
        $this->app->scoped(\App\Support\Shipping\ShippingService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ResetPassword::toMailUsing(fn ($user, string $token) => (new MailMessage)
            ->subject('Reset your Artform 3Di password')
            ->greeting('Hi '.Str::before($user->name, ' ').',')
            ->line('We received a request to reset the password for your Artform 3Di account.')
            ->action('Choose a new password', route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->line('This link expires in '.config('auth.passwords.users.expire', 60).' minutes. If you did not ask for it, you can ignore this email.'));

        Gate::define('access-admin', fn ($user) => (bool) $user->is_admin);
    }
}
