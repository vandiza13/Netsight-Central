<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SimpleAdminAuth
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $adminUser = (string) config('app.admin_username', env('ADMIN_USERNAME', ''));
        $adminPass = (string) config('app.admin_password', env('ADMIN_PASSWORD', ''));

        if ($adminUser === '' || $adminPass === '' || ! hash_equals($adminUser, (string) $request->getUser()) || ! hash_equals($adminPass, (string) $request->getPassword())) {
            return response('Unauthorized.', 401, [
                'WWW-Authenticate' => 'Basic realm="Central Vandiza", charset="UTF-8"'
            ]);
        }

        return $next($request);
    }
}
