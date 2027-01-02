<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin.auth' => \App\Http\Middleware\SimpleAdminAuth::class,
        ]);
        // Percayai X-Forwarded-For hanya dari proxy privat atau loopback
        // (Caddy atau reverse proxy lokal di jaringan Docker atau host yang
        // sama, termasuk proxy TLS di depannya). Klien publik langsung tidak
        // dipercaya, jadi header palsu dari internet diabaikan dan IP asli
        // untuk rate limit login tetap terbaca dari rantai proxy privat.
        // Topologi lain dapat menimpa lewat env TRUSTED_PROXIES, pisah koma.
        $trustedProxies = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TRUSTED_PROXIES', ''))
        )));
        $middleware->trustProxies(at: $trustedProxies !== [] ? $trustedProxies : [
            '127.0.0.0/8',
            '10.0.0.0/8',
            '172.16.0.0/12',
            '192.168.0.0/16',
            '::1/128',
            'fc00::/7',
            'fe80::/10',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
