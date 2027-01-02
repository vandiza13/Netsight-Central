<?php

namespace App\Http\Controllers;

use App\Jobs\SendTrialLicenseEmail;
use App\Models\License;
use App\Models\LicenseAuditLog;
use App\Models\Plan;
use App\Models\Product;
use App\Models\TrialRequest;
use App\Services\LicenseGenerator;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class TrialRequestController extends Controller
{
    public function store(Request $request, ?string $productCode = null): JsonResponse
    {
        // Tipe diperiksa sebelum cast apa pun: array/angka/bool dari JSON
        // tidak boleh berubah jadi string "Array" atau memicu error 500.
        $typeErrors = [];
        foreach (['business_name', 'whatsapp', 'email', 'website', 'product_code', 'installation_id', 'machine_fingerprint'] as $field) {
            if ($request->exists($field) && $request->input($field) !== null && ! is_string($request->input($field))) {
                $typeErrors[$field] = ['Format data tidak valid.'];
            }
        }
        if ($typeErrors !== []) {
            return response()->json([
                'message' => 'Data belum valid.',
                'errors' => $typeErrors,
            ], 422)->header('Cache-Control', 'no-store');
        }

        if (filled($request->input('website'))) {
            return response()->json(['message' => 'Trial siap.'], 201)
                ->header('Cache-Control', 'no-store');
        }

        $requestedProduct = strtolower(trim($productCode ?: ($request->input('product_code') ?: (string) config('central.default_product', 'netsight'))));
        $product = Product::with('plans')->where('code', $requestedProduct)->first();
        if (! $product || ! $product->trial_enabled || $product->integration_status !== 'integrated') {
            return response()->json(['message' => 'Trial produk ini belum tersedia.'], 422)
                ->header('Cache-Control', 'no-store');
        }
        $trialPlan = $product->plans->firstWhere('code', 'trial');

        $businessName = trim($request->input('business_name') ?? '');
        $email = Str::lower(trim($request->input('email') ?? ''));
        $whatsapp = self::normalizeWhatsapp($request->input('whatsapp') ?? '');
        $installationId = Str::lower(trim($request->input('installation_id') ?? '')) ?: null;
        $machineFingerprint = Str::lower(trim($request->input('machine_fingerprint') ?? '')) ?: null;

        $validator = Validator::make([
            'business_name' => $businessName,
            'whatsapp' => $whatsapp,
            'email' => $email,
            'installation_id' => $installationId,
            'machine_fingerprint' => $machineFingerprint,
        ], [
            'business_name' => ['required', 'string', 'min:2', 'max:255'],
            'whatsapp' => ['required', 'regex:/^628\d{7,13}$/'],
            'email' => ['required', 'email', 'max:255'],
            // Trial hanya dari dashboard instalasi yang sudah terpasang.
            // Landing diarahkan install dulu, bukan membuat kunci lepas.
            'installation_id' => ['required', 'uuid'],
            'machine_fingerprint' => ['required', 'regex:/^[a-f0-9]{64}$/'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Data belum valid.',
                'errors' => $validator->errors(),
            ], 422)->header('Cache-Control', 'no-store');
        }

        // Tiga lapis: IP+email lama, IP global (rotasi email/WA tidak lolos),
        // dan per WhatsApp (rotasi IP tidak lolos).
        $rateLimits = [
            'trial-request:'.$product->code.':'.hash('sha256', $request->ip().'|'.$email)
                => max(1, (int) config('netsight.trial_rate_limit', 5)),
            'trial-request-ip:'.hash('sha256', (string) $request->ip())
                => max(1, (int) config('netsight.trial_ip_rate_limit', 20)),
            'trial-request-whatsapp:'.$product->code.':'.hash('sha256', $whatsapp)
                => max(1, (int) config('netsight.trial_whatsapp_rate_limit', 5)),
        ];
        $retryAfter = 0;
        foreach ($rateLimits as $rateKey => $maxAttempts) {
            if (RateLimiter::tooManyAttempts($rateKey, $maxAttempts)) {
                $retryAfter = max($retryAfter, RateLimiter::availableIn($rateKey));
            }
        }
        if ($retryAfter > 0) {
            return response()->json(['message' => 'Terlalu banyak percobaan. Coba lagi nanti.'], 429)
                ->header('Retry-After', (string) $retryAfter)
                ->header('Cache-Control', 'no-store');
        }
        foreach (array_keys($rateLimits) as $rateKey) {
            RateLimiter::hit($rateKey, 3600);
        }

        $businessNormalized = self::normalizeBusinessName($businessName);
        if ($businessNormalized === '') {
            return response()->json(['message' => 'Data belum valid.'], 422)
                ->header('Cache-Control', 'no-store');
        }
        $existing = $this->findExistingTrial($product, $email, $whatsapp, $businessNormalized, $installationId, $machineFingerprint);

        if ($existing) {
            // Retry sesudah respons hilang mengembalikan kunci yang sama hanya
            // bila identitas dan kedua binding persis sama. Trial tidak dibuat
            // ulang dan masa aktif tidak direset.
            if ($this->canRecover($existing, $email, $whatsapp, $businessNormalized, $installationId, $machineFingerprint)) {
                return $this->recoveredResponse($request, $product, $existing);
            }

            return $this->duplicateResponse();
        }

        $emailConfigured = filled(config('services.resend.key'));
        $emailStatus = $emailConfigured ? 'queued' : 'not_configured';

        try {
            [$license, $trialRequest] = DB::transaction(function () use (
                $businessName,
                $businessNormalized,
                $whatsapp,
                $email,
                $emailStatus,
                $request,
                $product,
                $trialPlan,
                $installationId,
                $machineFingerprint
            ) {
                $license = License::create([
                    'product_id' => $product->id,
                    'plan_id' => $trialPlan?->id,
                    'customer_name' => $businessName,
                    'license_key' => LicenseGenerator::generate($product->key_prefix),
                    'plan' => 'trial',
                    'target_domain' => null,
                    'target_ip' => null,
                    'max_routers' => (int) config('netsight.trial_max_routers', 5),
                    'status' => 'active',
                    'expires_at' => null,
                    'installation_id' => $installationId,
                ]);

                $trialRequest = TrialRequest::create([
                    'product_id' => $product->id,
                    'license_id' => $license->id,
                    'business_name' => $businessName,
                    'business_name_normalized' => $businessNormalized,
                    'whatsapp' => $whatsapp,
                    'email' => $email,
                    'email_status' => $emailStatus,
                    'ip_address' => $request->ip(),
                    'installation_id' => $installationId,
                    'machine_fingerprint' => $machineFingerprint,
                ]);

                LicenseAuditLog::record($license, 'trial.requested', [
                    'product_code' => $product->code,
                    'plan_code' => 'trial',
                    'installation_id' => $installationId,
                ], 'public', $request->ip());

                return [$license, $trialRequest];
            });
        } catch (QueryException $e) {
            if (self::isUniqueViolation($e)) {
                // Retry konkuren: pemenang transaksi lain mungkin baru commit.
                // Kembalikan kunci yang sama hanya bila identitas+binding sama.
                $winner = $this->findExistingTrial($product, $email, $whatsapp, $businessNormalized, $installationId, $machineFingerprint);
                if ($winner && $this->canRecover($winner, $email, $whatsapp, $businessNormalized, $installationId, $machineFingerprint)) {
                    return $this->recoveredResponse($request, $product, $winner);
                }

                return $this->duplicateResponse();
            }
            throw $e;
        }

        $installCommand = sprintf(
            (string) config('netsight.install_command'),
            $license->license_key
        );

        if ($emailConfigured) {
            SendTrialLicenseEmail::dispatch(
                $trialRequest->id,
                $email,
                $license->license_key,
                $installCommand
            )->afterCommit();
        }

        return $this->trialResponse($product, $license, $emailStatus, false, $trialPlan);
    }

    private function findExistingTrial(Product $product, string $email, string $whatsapp, string $businessNormalized, string $installationId, string $machineFingerprint): ?TrialRequest
    {
        return TrialRequest::query()
            ->with('license')
            ->where('product_id', $product->id)
            ->where(function ($query) use ($email, $whatsapp, $businessNormalized, $installationId, $machineFingerprint) {
                $query->where('email', $email)
                    ->orWhere('whatsapp', $whatsapp)
                    ->orWhere('business_name_normalized', $businessNormalized)
                    ->orWhereRaw('LOWER(CAST(installation_id AS TEXT)) = ?', [$installationId])
                    ->orWhereRaw('LOWER(CAST(machine_fingerprint AS TEXT)) = ?', [$machineFingerprint]);
            })
            ->first();
    }

    private function canRecover(TrialRequest $existing, string $email, string $whatsapp, string $businessNormalized, string $installationId, string $machineFingerprint): bool
    {
        $license = $existing->license;

        return $existing->email === $email
            && $existing->whatsapp === $whatsapp
            && $existing->business_name_normalized === $businessNormalized
            && Str::lower((string) $existing->installation_id) === $installationId
            && Str::lower((string) $existing->machine_fingerprint) === $machineFingerprint
            && $license
            && $license->plan === 'trial'
            && $license->status === 'active'
            && ($license->expires_at === null || $license->expires_at->isFuture())
            && ! self::staleUnactivatedTrial($license, $existing);
    }

    private function recoveredResponse(Request $request, Product $product, TrialRequest $existing): JsonResponse
    {
        LicenseAuditLog::record($existing->license, 'trial.recovered', [
            'product_code' => $product->code,
            'plan_code' => 'trial',
            'installation_id' => Str::lower((string) $existing->installation_id),
        ], 'public', $request->ip());

        return $this->trialResponse($product, $existing->license, $existing->email_status, true);
    }

    public static function staleUnactivatedTrial(License $license, ?TrialRequest $trialRequest = null): bool
    {
        if ($license->plan !== 'trial' || $license->first_activated_at !== null) {
            return false;
        }

        $createdAt = collect([$license->created_at, $trialRequest?->created_at])
            ->filter()
            ->min();

        // Tepat 30 hari masih boleh; lewat dari itu kunci belum aktivasi mati.
        return $createdAt !== null && $createdAt->lt(now()->subDays(30));
    }

    public static function normalizeWhatsapp(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    public static function normalizeBusinessName(string $value): string
    {
        $normalized = Str::lower(Str::ascii(trim($value)));
        $normalized = preg_replace('/[^a-z0-9]+/', ' ', $normalized) ?? '';
        $normalized = trim(preg_replace('/\s+/', ' ', $normalized) ?? '');
        $normalized = preg_replace('/^(pt|cv|ud)\s+/', '', $normalized) ?? $normalized;

        return $normalized;
    }

    private function trialResponse(Product $product, License $license, string $emailStatus, bool $recovered, ?Plan $trialPlan = null): JsonResponse
    {
        $trialPlan ??= $product->plans->firstWhere('code', 'trial');

        return response()->json([
            'message' => 'Trial siap.',
            'product_code' => $product->code,
            'license_key' => $license->license_key,
            'expires_after_activation_days' => (int) ($trialPlan?->trial_days ?: config('netsight.trial_days', 30)),
            'install_command' => sprintf((string) config('netsight.install_command'), $license->license_key),
            'email_status' => $emailStatus,
            'recovered' => $recovered,
        ], 201)->header('Cache-Control', 'no-store');
    }

    private function duplicateResponse(): JsonResponse
    {
        return response()->json(['message' => 'Trial sudah pernah dibuat.'], 409)
            ->header('Cache-Control', 'no-store');
    }

    private static function isUniqueViolation(QueryException $e): bool
    {
        return in_array((string) $e->getCode(), ['23000', '23505'], true)
            || str_contains(Str::lower($e->getMessage()), 'unique');
    }
}
