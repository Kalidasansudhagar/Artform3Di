<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * While the site is being tested, the browser asks for a username and password before any page.
 * On when SITE_LOCK_USER and SITE_LOCK_PASSWORD are set in .env; remove them to open the site.
 * Razorpay's webhook and the /up health check stay open (they cannot type a password).
 */
class SiteLock
{
    private const OPEN_PATHS = ['razorpay/webhook', 'up'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = (string) config('artform.site_lock.user');
        $password = (string) config('artform.site_lock.password');

        if ($user === '' || $password === '' || $request->is(...self::OPEN_PATHS)) {
            return $next($request);
        }

        if (hash_equals($user, (string) $request->getUser()) && hash_equals($password, (string) $request->getPassword())) {
            return $next($request);
        }

        return response('This website is being tested and is not open yet.', 401, [
            'WWW-Authenticate' => 'Basic realm="ARTFORM 3Di (testing)", charset="UTF-8"',
            'Content-Type' => 'text/plain; charset=UTF-8',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Cache-Control' => 'no-store',
        ]);
    }
}
