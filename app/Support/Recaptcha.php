<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Google reCAPTCHA v3 (invisible): the browser gets a token when the form is sent,
 * and the server asks Google how likely the visitor is a person (score 0.0 – 1.0).
 * Off until RECAPTCHA_SITE_KEY and RECAPTCHA_SECRET_KEY are set in .env.
 */
class Recaptcha
{
    public static function enabled(): bool
    {
        return self::siteKey() !== '' && (string) config('services.recaptcha.secret_key') !== '';
    }

    public static function siteKey(): string
    {
        return (string) config('services.recaptcha.site_key');
    }

    /** True when Google says this token is a person doing $action with a good enough score. */
    public static function passes(?string $token, string $action, ?string $ip = null): bool
    {
        if (! self::enabled()) {
            return true;
        }
        if (! $token) {
            return false;
        }

        try {
            $result = Http::asForm()->timeout(8)->post('https://www.google.com/recaptcha/api/siteverify', array_filter([
                'secret' => config('services.recaptcha.secret_key'),
                'response' => $token,
                'remoteip' => $ip,
            ]))->throw()->json();
        } catch (Throwable $e) {
            // Google unreachable: don't lose real enquiries (the honeypot and rate limit still apply).
            Log::warning('reCAPTCHA check could not reach Google: '.$e->getMessage());

            return true;
        }

        $passed = ($result['success'] ?? false) === true
            && ($result['action'] ?? null) === $action
            && (float) ($result['score'] ?? 0) >= (float) config('services.recaptcha.min_score', 0.5);

        if (! $passed) {
            Log::info('reCAPTCHA blocked a form', ['action' => $action, 'score' => $result['score'] ?? null, 'errors' => $result['error-codes'] ?? null]);
        }

        return $passed;
    }
}
