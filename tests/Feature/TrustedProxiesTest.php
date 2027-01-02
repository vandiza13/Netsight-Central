<?php

namespace Tests\Feature;

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Tests\TestCase;

class TrustedProxiesTest extends TestCase
{
    public function test_trusted_proxies_only_private_and_loopback(): void
    {
        $middleware = new TrustProxies;

        $resolve = function (string $remoteAddr) use ($middleware): ?string {
            $request = Request::create('/__test-ip', 'GET', [], [], [], [
                'REMOTE_ADDR' => $remoteAddr,
                'HTTP_X_FORWARDED_FOR' => '203.0.113.9',
                'HTTP_X_FORWARDED_PROTO' => 'https',
            ]);
            $ip = null;
            $middleware->handle($request, function (Request $req) use (&$ip) {
                $ip = $req->ip();

                return response('ok');
            });

            return $ip;
        };

        // Klien publik langsung: X-Forwarded-For palsu diabaikan, rate limit
        // trial dan validasi tidak bisa dipalsukan lewat header.
        $this->assertSame('198.51.100.20', $resolve('198.51.100.20'));

        // Reverse proxy lokal di host yang sama (127.0.0.1:8090 di belakang
        // proxy Lab dan Cloudflare): IP asli pengunjung diteruskan.
        $this->assertSame('203.0.113.9', $resolve('127.0.0.1'));
    }
}
