<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Guests hitting the admin area go to the admin login, not the customer one.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('admin', 'admin/*') ? route('admin.login') : route('login'));
        // Signed-in users opening the sign-in or register pages go to their account.
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()?->is_admin && $request->is('admin', 'admin/*') ? route('admin.dashboard') : route('account'));
        // Password-protects the whole site while it is being tested (SITE_LOCK_USER / SITE_LOCK_PASSWORD in .env).
        $middleware->prepend(\App\Http\Middleware\SiteLock::class);
        $middleware->web(append: [\App\Http\Middleware\SecurityHeaders::class, \App\Http\Middleware\ApplySiteSettings::class]);
        $middleware->validateCsrfTokens(except: ['razorpay/webhook']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
