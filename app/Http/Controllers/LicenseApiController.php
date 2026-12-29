<?php

namespace App\Http\Controllers;

use App\Models\License;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LicenseApiController extends Controller
{
    public function validateLicense(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'license_key' => ['required', 'string', 'max:512'],
            'domain' => ['nullable', 'string', 'max:255'],
            'ip' => ['nullable', 'string', 'max:45'],
            'installation_id' => ['nullable', 'uuid'],
        ]);

        $licenseKey = trim($validated['license_key']);
        $installationId = $validated['installation_id'] ?? null;
        $clientIp = ($validated['ip'] ?? null) ?: $request->ip();

        $result = DB::transaction(function () use ($licenseKey, $installationId, $validated, $clientIp) {
            $license = License::where('license_key', $licenseKey)->lockForUpdate()->first();

            if (!$license || $license->status !== 'active') {
                return ['error' => 'License expired or suspended'];
            }

            if ($license->plan === 'trial') {
                if ($license->first_activated_at === null) {
                    if (!$installationId) {
                        return ['error' => 'Instalasi wajib untuk aktivasi trial.'];
                    }

                    if (License::where('installation_id', $installationId)->whereKeyNot($license->id)->exists()) {
                        return ['error' => 'Instalasi sudah terikat ke lisensi lain.'];
                    }

                    $now = now();
                    $license->installation_id = $installationId;
                    $license->first_activated_at = $now;
                    $license->expires_at = $now->copy()->addDays((int) config('netsight.trial_days', 30));
                } elseif (!$installationId || $license->installation_id !== $installationId) {
                    return ['error' => 'Trial terikat ke instalasi lain.'];
                }

                if ($license->is_expired) {
                    $license->status = 'expired';
                    $license->save();
                    return ['error' => 'Trial habis.'];
                }
            } else {
                if ($license->is_expired) {
                    return ['error' => 'License expired or suspended'];
                }

                // Paid lama tidak dikunci. Hasil konversi trial tetap terikat.
                if ($license->installation_id !== null
                    && (!$installationId || $license->installation_id !== $installationId)) {
                    return ['error' => 'Lisensi terikat ke instalasi lain.'];
                }
            }

            if (filled($license->target_domain)) {
                $inputDomain = self::normalizeDomain($validated['domain'] ?? '');
                $targetDomain = self::normalizeDomain($license->target_domain);
                if ($inputDomain === '' || $inputDomain !== $targetDomain) {
                    return ['error' => 'License domain mismatch'];
                }
            }

            if ($license->target_ip && $license->target_ip !== $clientIp) {
                return ['error' => 'License IP mismatch'];
            }

            $license->last_ping_ip = $clientIp;
            $license->last_ping_at = now();
            $license->save();

            return ['license' => $license];
        });

        if (isset($result['error'])) {
            return response()->json([
                'status' => 'invalid',
                'message' => $result['error'],
            ], 403)->header('Cache-Control', 'no-store');
        }

        /** @var License $license */
        $license = $result['license'];

        $payload = [
            'status' => 'valid',
            'plan' => $license->plan ?: 'paid',
            'max_routers' => (int) $license->max_routers,
            'expires_at' => $license->expires_at?->toIso8601String(),
            'first_activated_at' => $license->first_activated_at?->toIso8601String(),
            'installation_id' => $license->installation_id ?: $installationId,
            'license_key_hash' => hash('sha256', $licenseKey),
            'timestamp' => time(),
        ];

        $privateKey = self::privateKey();
        if ($privateKey !== null) {
            $legacyData = json_encode([
                'status' => $payload['status'],
                'max_routers' => $payload['max_routers'],
                'timestamp' => $payload['timestamp'],
            ], JSON_UNESCAPED_SLASHES);

            $signedData = json_encode($payload, JSON_UNESCAPED_SLASHES);
            if ($signedData !== false
                && openssl_sign($signedData, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
                // Client baru wajib memverifikasi seluruh payload di atas.
                $payload['signature_v2'] = base64_encode($signature);
            }

            if ($legacyData !== false
                && openssl_sign($legacyData, $legacySignature, $privateKey, OPENSSL_ALGO_SHA256)) {
                // Client lama memverifikasi subset ini.
                $payload['signature'] = base64_encode($legacySignature);
            }
        }

        return response()->json($payload, 200)->header('Cache-Control', 'no-store');
    }

    private static function normalizeDomain(string $domain): string
    {
        $domain = trim(strtolower($domain));
        return trim(strtolower((string) (parse_url($domain, PHP_URL_HOST) ?: $domain)));
    }

    private static function privateKey(): ?string
    {
        $inline = trim((string) config('netsight.private_key', ''));
        if ($inline !== '') {
            return str_replace('\\n', "\n", $inline);
        }

        $path = (string) config('netsight.private_key_path', storage_path('keys/private.key'));
        if ($path !== '' && is_file($path)) {
            $key = file_get_contents($path);
            return $key === false || trim($key) === '' ? null : $key;
        }

        return null;
    }
}
