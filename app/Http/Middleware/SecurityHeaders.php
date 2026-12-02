<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds standard browser security headers to every response.
 *
 * A strict Content-Security-Policy is intentionally not set: the site relies on
 * Alpine.js (needs eval), Razorpay Checkout, Google Analytics and inline styles,
 * so a policy loose enough to work would add little protection.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = [
            // No embedding in other sites (clickjacking).
            'X-Frame-Options' => 'SAMEORIGIN',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(self "https://checkout.razorpay.com")',
            'Cross-Origin-Opener-Policy' => 'same-origin-allow-popups',
        ];
        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        // Pages behind a login (account, checkout, admin) must not be kept by the browser or proxies.
        if ($request->user() || $request->user('admin')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
