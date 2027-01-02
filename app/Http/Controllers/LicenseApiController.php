<?php

namespace App\Http\Controllers;

use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\LicenseAuditLog;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class LicenseApiController extends Controller
{
    public function validateLicense(Request $request, ?string $productCode = null): JsonResponse
    {
        // Aturan string menolak array/angka/bool sebelum cast apa pun.
        // Field ip lama tetap diterima demi kompatibilitas, tetapi diabaikan:
        // IP klien hanya dari koneksi, tidak pernah dari body.
        $validated = $request->validate([
            'license_key' => ['required', 'string', 'max:512'],
            'product_code' => ['nullable', 'string', 'max:64'],
            'domain' => ['nullable', 'string', 'max:255'],
            'ip' => ['nullable', 'string', 'max:45'],
            'installation_id' => ['nullable', 'string', 'uuid'],
            'machine_fingerprint' => ['nullable', 'string', 'regex:/^[a-f0-9]{64}$/i'],
        ]);

        $licenseKey = trim($validated['license_key']);
        $installationId = isset($validated['installation_id']) && $validated['installation_id'] !== null
            ? Str::lower(trim($validated['installation_id']))
            : null;
        $machineFingerprint = isset($validated['machine_fingerprint']) && $validated['machine_fingerprint'] !== null
            ? Str::lower(trim($validated['machine_fingerprint']))
            : null;
        $clientIp = $request->ip();
        $requestedProduct = strtolower(trim($productCode ?: (($validated['product_code'] ?? null) ?: (string) config('central.default_product', 'netsight'))));

        $rateLimits = [
            'validate-license-ip:'.hash('sha256', (string) $clientIp)
                => max(1, (int) config('netsight.validate_rate_limit', 120)),
            'validate-license-key:'.hash('sha256', $clientIp.'|'.hash('sha256', $licenseKey))
                => max(1, (int) config('netsight.validate_license_rate_limit', 60)),
        ];
        $retryAfter = 0;
        foreach ($rateLimits as $rateKey => $maxAttempts) {
            if (RateLimiter::tooManyAttempts($rateKey, $maxAttempts)) {
                $retryAfter = max($retryAfter, RateLimiter::availableIn($rateKey));
            }
        }
        if ($retryAfter > 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Terlalu banyak percobaan. Coba lagi nanti.',
            ], 429)
                ->header('Retry-After', (string) $retryAfter)
                ->header('Cache-Control', 'no-store');
        }
        foreach (array_keys($rateLimits) as $rateKey) {
            RateLimiter::hit($rateKey, 60);
        }

        $privateKey = self::privateKey();
        // Fail closed sebelum mutasi: kunci yang terbaca tetapi gagal sign
        // (mis. tipe kunci salah) tidak boleh mengonsumsi aktivasi trial.
        if ($privateKey === null
            || @openssl_pkey_get_private($privateKey) === false
            || ! @openssl_sign('netsight-license-signing-check', $probeSignature, $privateKey, OPENSSL_ALGO_SHA256)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Layanan lisensi bermasalah.',
            ], 500)->header('Cache-Control', 'no-store');
        }

        try {
            $result = DB::transaction(function () use ($licenseKey, $installationId, $machineFingerprint, $validated, $clientIp, $requestedProduct) {
                $license = License::with(['product', 'planRecord', 'trialRequest'])
                    ->where('license_key', $licenseKey)
                    ->lockForUpdate()
                    ->first();

                if (! $license || $license->status !== 'active' || $license->product?->integration_status !== 'integrated') {
                    return ['error' => 'License expired or suspended'];
                }

                if ($license->product_code !== $requestedProduct) {
                    return ['error' => 'Lisensi bukan untuk produk ini.'];
                }

                $storedFingerprint = $license->trialRequest?->machine_fingerprint;
                if ($storedFingerprint && $machineFingerprint
                    && ! hash_equals(Str::lower((string) $storedFingerprint), $machineFingerprint)) {
                    return ['error' => 'Lisensi terikat ke mesin lain.'];
                }

                if (TrialRequestController::staleUnactivatedTrial($license, $license->trialRequest)) {
                    $license->status = 'expired';
                    $license->save();

                    return ['error' => 'Trial belum aktivasi sudah kedaluwarsa.'];
                }

                $firstActivation = false;
                $installationBound = false;
                $bindInstallation = function () use ($license, $installationId, &$installationBound): ?array {
                    if (! $installationId) {
                        return ['error' => 'Instalasi wajib untuk lisensi ini.'];
                    }

                    // Binding yang sudah terisi (trial dashboard) tidak boleh
                    // ditimpa aktivasi pertama dari instalasi lain.
                    if ($license->installation_id !== null) {
                        return Str::lower((string) $license->installation_id) === $installationId
                            ? null
                            : ['error' => 'Lisensi terikat ke instalasi lain.'];
                    }

                    if (License::where('product_id', $license->product_id)
                        ->whereRaw('LOWER(CAST(installation_id AS TEXT)) = ?', [$installationId])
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
                    } elseif (! $installationId || Str::lower((string) $license->installation_id) !== $installationId) {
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
                        && (! $installationId || Str::lower((string) $license->installation_id) !== $installationId)) {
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
                        'installation_id' => $installationId,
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
        } catch (QueryException $e) {
            if (! self::isUniqueViolation($e)) {
                throw $e;
            }
            // Race binding yang sama: konflik unik adalah penolakan 403,
            // bukan error server 500.
            $result = ['error' => 'Instalasi sudah terikat ke lisensi lain.'];
        }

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
            'installation_id' => $license->installation_id ? Str::lower((string) $license->installation_id) : $installationId,
            'license_key_hash' => hash('sha256', $licenseKey),
            'timestamp' => time(),
        ] : [
            // Endpoint lama Netsight memverifikasi payload persis ini.
            'status' => 'valid',
            'plan' => $license->plan_code,
            'max_routers' => (int) $license->max_routers,
            'expires_at' => $license->expires_at?->toIso8601String(),
            'first_activated_at' => $license->first_activated_at?->toIso8601String(),
            'installation_id' => $license->installation_id ? Str::lower((string) $license->installation_id) : $installationId,
            'license_key_hash' => hash('sha256', $licenseKey),
            'timestamp' => time(),
        ];

        // Klien Netsight saat ini hanya memverifikasi signature_v2.
        // Signature lama yang sempit tidak diterbitkan lagi.
        $signedData = json_encode($payload, JSON_UNESCAPED_SLASHES);
        if ($signedData === false
            || ! @openssl_sign($signedData, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Layanan lisensi bermasalah.',
            ], 500)->header('Cache-Control', 'no-store');
        }
        $payload['signature_v2'] = base64_encode($signature);

        return response()->json($payload, 200)->header('Cache-Control', 'no-store');
    }

    private static function isUniqueViolation(QueryException $e): bool
    {
        return in_array((string) $e->getCode(), ['23000', '23505'], true)
            || str_contains(Str::lower($e->getMessage()), 'unique');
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
