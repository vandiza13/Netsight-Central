<?php

namespace App\Http\Controllers;

use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\LicenseAuditLog;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LicenseApiController extends Controller
{
    public function validateLicense(Request $request, ?string $productCode = null): JsonResponse
    {
        $validated = $request->validate([
            'license_key' => ['required', 'string', 'max:512'],
            'product_code' => ['nullable', 'string', 'max:64'],
            'domain' => ['nullable', 'string', 'max:255'],
            'ip' => ['nullable', 'string', 'max:45'],
            'installation_id' => ['nullable', 'uuid'],
        ]);

        $licenseKey = trim($validated['license_key']);
        $installationId = $validated['installation_id'] ?? null;
        $clientIp = ($validated['ip'] ?? null) ?: $request->ip();
        $requestedProduct = strtolower(trim((string) ($productCode ?: ($validated['product_code'] ?? config('central.default_product', 'netsight')))));
        $privateKey = self::privateKey();
        if ($privateKey === null || openssl_pkey_get_private($privateKey) === false) {
            return response()->json([
                'status' => 'error',
                'message' => 'Layanan lisensi bermasalah.',
            ], 500)->header('Cache-Control', 'no-store');
        }

        $result = DB::transaction(function () use ($licenseKey, $installationId, $validated, $clientIp, $requestedProduct) {
            $license = License::with(['product', 'planRecord'])
                ->where('license_key', $licenseKey)
                ->lockForUpdate()
                ->first();

            if (! $license || $license->status !== 'active' || $license->product?->integration_status !== 'integrated') {
                return ['error' => 'License expired or suspended'];
            }

            if ($license->product_code !== $requestedProduct) {
                return ['error' => 'Lisensi bukan untuk produk ini.'];
            }

            $firstActivation = false;
            $installationBound = false;
            $bindInstallation = function () use ($license, $installationId, &$installationBound): ?array {
                if (! $installationId) {
                    return ['error' => 'Instalasi wajib untuk lisensi ini.'];
                }

                if (License::where('product_id', $license->product_id)
                    ->where('installation_id', $installationId)
                    ->whereKeyNot($license->id)
                    ->exists()) {
                    return ['error' => 'Instalasi sudah terikat ke lisensi lain.'];
                }

                $license->installation_id = $installationId;
                $installationBound = true;

                return null;
            };

            if ($license->plan === 'trial') {
                if ($license->first_activated_at === null) {
                    if ($error = $bindInstallation()) {
                        return $error;
                    }

                    $now = now();
                    $trialDays = (int) ($license->planRecord?->trial_days ?: config('netsight.trial_days', 30));
                    $license->first_activated_at = $now;
                    $license->expires_at = $now->copy()->addDays($trialDays);
                    $firstActivation = true;
                } elseif ($license->installation_id === null) {
                    if ($license->is_expired) {
                        $license->status = 'expired';
                        $license->save();

                        return ['error' => 'Trial habis.'];
                    }
                    if ($error = $bindInstallation()) {
                        return $error;
                    }
                } elseif (! $installationId || $license->installation_id !== $installationId) {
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

                // Paid lama tidak dikunci. Hasil konversi trial tetap terikat,
                // termasuk sesudah admin melepas instalasi lama.
                if ($license->converted_at !== null && $license->installation_id === null) {
                    if ($error = $bindInstallation()) {
                        return $error;
                    }
                } elseif ($license->installation_id !== null
                    && (! $installationId || $license->installation_id !== $installationId)) {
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

            if ($installationId) {
                $activation = LicenseActivation::firstOrNew([
                    'license_id' => $license->id,
                    'installation_id' => $installationId,
                ]);
                $activation->fill([
                    'product_id' => $license->product_id,
                    'domain' => $validated['domain'] ?? $license->target_domain,
                    'ip_address' => $clientIp,
                    'status' => 'active',
                    'first_seen_at' => $activation->first_seen_at ?: ($license->first_activated_at ?: now()),
                    'last_seen_at' => now(),
                ])->save();
            }

            if ($firstActivation) {
                LicenseAuditLog::record($license, 'license.activated', [
                    'product_code' => $license->product_code,
                    'plan_code' => $license->plan_code,
                ], 'api', $clientIp);
            } elseif ($installationBound) {
                LicenseAuditLog::record($license, 'license.installation_bound', [
                    'product_code' => $license->product_code,
                    'plan_code' => $license->plan_code,
                    'installation_id' => $installationId,
                ], 'api', $clientIp);
            }

            return ['license' => $license->fresh(['product', 'planRecord'])];
        });

        if (isset($result['error'])) {
            return response()->json([
                'status' => 'invalid',
                'message' => $result['error'],
            ], 403)->header('Cache-Control', 'no-store');
        }

        /** @var License $license */
        $license = $result['license'];

        $explicitProduct = $productCode !== null || filled($validated['product_code'] ?? null);
        $payload = $explicitProduct ? [
            'status' => 'valid',
            'product' => $license->product_code,
            'product_code' => $license->product_code,
            'plan' => $license->plan_code,
            'plan_code' => $license->plan_code,
            'entitlements' => $license->effective_entitlements,
            'max_routers' => (int) $license->max_routers,
            'expires_at' => $license->expires_at?->toIso8601String(),
            'first_activated_at' => $license->first_activated_at?->toIso8601String(),
            'installation_id' => $license->installation_id ?: $installationId,
            'license_key_hash' => hash('sha256', $licenseKey),
            'timestamp' => time(),
        ] : [
            // Endpoint lama Netsight memverifikasi payload persis ini.
            'status' => 'valid',
            'plan' => $license->plan_code,
            'max_routers' => (int) $license->max_routers,
            'expires_at' => $license->expires_at?->toIso8601String(),
            'first_activated_at' => $license->first_activated_at?->toIso8601String(),
            'installation_id' => $license->installation_id ?: $installationId,
            'license_key_hash' => hash('sha256', $licenseKey),
            'timestamp' => time(),
        ];

        if ($privateKey !== null) {
            $signedData = json_encode($payload, JSON_UNESCAPED_SLASHES);
            if ($signedData !== false
                && openssl_sign($signedData, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
                $payload['signature_v2'] = base64_encode($signature);
            }

            if ($license->product_code === 'netsight') {
                $legacyData = json_encode([
                    'status' => $payload['status'],
                    'max_routers' => $payload['max_routers'],
                    'timestamp' => $payload['timestamp'],
                ], JSON_UNESCAPED_SLASHES);

                if ($legacyData !== false
                    && openssl_sign($legacyData, $legacySignature, $privateKey, OPENSSL_ALGO_SHA256)) {
                    $payload['signature'] = base64_encode($legacySignature);
                }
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
        $inline = trim((string) (config('central.private_key') ?: config('netsight.private_key', '')));
        if ($inline !== '') {
            return str_replace('\\n', "\n", $inline);
        }

        $path = (string) (config('central.private_key_path') ?: config('netsight.private_key_path', storage_path('keys/private.key')));
        if ($path !== '' && is_file($path)) {
            $key = file_get_contents($path);

            return $key === false || trim($key) === '' ? null : $key;
        }

        return null;
    }
}
