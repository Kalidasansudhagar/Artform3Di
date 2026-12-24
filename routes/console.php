<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * php artisan razorpay:check
 * Checks the Razorpay keys in .env: are they set, can this server reach Razorpay
 * securely, and does Razorpay accept the keys. Never prints the secrets.
 */
Artisan::command('razorpay:check', function () {
    $keyId = (string) config('services.razorpay.key_id');
    $secret = (string) config('services.razorpay.key_secret');
    $webhook = (string) config('services.razorpay.webhook_secret');

    $this->line('Key ID:          '.($keyId ? substr($keyId, 0, 9).'…  ('.(str_starts_with($keyId, 'rzp_live_') ? 'LIVE' : 'TEST').' mode)' : 'missing'));
    $this->line('Key secret:      '.($secret ? 'set' : 'missing'));
    $this->line('Webhook secret:  '.($webhook ? 'set' : 'missing (payments still work; webhooks are rejected)'));

    if (! $keyId || ! $secret) {
        $this->error('Add RAZORPAY_KEY_ID and RAZORPAY_KEY_SECRET to .env, then run: php artisan optimize');

        return 1;
    }

    try {
        $response = Http::withBasicAuth($keyId, $secret)->acceptJson()->timeout(20)->get('https://api.razorpay.com/v1/orders', ['count' => 1]);
    } catch (Throwable $e) {
        $this->error('Could not reach Razorpay: '.$e->getMessage());
        if (str_contains($e->getMessage(), 'SSL certificate')) {
            $this->line('This PHP has no certificate list. Set curl.cainfo and openssl.cafile in php.ini to a cacert.pem file.');
        }

        return 1;
    }

    if ($response->status() === 401) {
        $this->error('Connected, but Razorpay rejected the keys (wrong Key ID / secret, or an IP whitelist that does not include this server).');

        return 1;
    }
    if (! $response->successful()) {
        $this->error('Razorpay answered with status '.$response->status().': '.$response->json('error.description', ''));

        return 1;
    }

    $this->info('OK — connected to Razorpay and the keys work.');

    return 0;
})->purpose('Check the Razorpay keys and connection');
