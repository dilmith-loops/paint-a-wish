<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restricts /admin to the IP addresses or CIDR ranges listed in ADMIN_ALLOWED_IPS.
 * When the list is empty, access is unrestricted.
 */
class RestrictAdminIp
{
    public function handle(Request $request, Closure $next): Response
    {
        $allowed = config('wishes.admin_allowed_ips', []);
        if (empty($allowed)) {
            return $next($request);
        }

        $ip = $request->ip();
        if ($ip === null || ! IpUtils::checkIp($ip, $allowed)) {
            abort(403, 'Forbidden.');
        }

        return $next($request);
    }
}
