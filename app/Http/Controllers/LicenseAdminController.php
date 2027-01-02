<?php

namespace App\Http\Controllers;

use App\Models\License;
use App\Models\LicenseAuditLog;
use App\Models\Plan;
use App\Models\Product;
use App\Services\LicenseGenerator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class LicenseAdminController extends Controller
{
    public function index(Request $request)
    {
        License::where('status', 'active')
            ->where('expires_at', '<', now())
            ->update(['status' => 'expired']);

        $products = Product::with('plans')->orderByRaw("case when integration_status = 'integrated' then 0 else 1 end")->orderBy('sort_order')->get();
        $product = (string) $request->query('product', 'all');
        if ($product !== 'all' && ! $products->contains('code', $product)) {
            $product = 'all';
        }

        $allLicenses = License::with([
                'product', 'planRecord', 'trialRequest',
                'activations' => fn ($query) => $query->latest('last_seen_at'),
                'auditLogs' => fn ($query) => $query->latest()->limit(8),
            ])
            ->withCount('activations')
            ->orderBy('created_at', 'desc')
            ->get();
        $scopedLicenses = $product === 'all'
            ? $allLicenses
            : $allLicenses->filter(fn (License $license) => $license->product_code === $product)->values();

        $search = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('filter', 'all');
        $allowedFilters = ['all', 'attention', 'trial', 'paid', 'expired', 'revoked', 'expiring_soon', 'trial_active', 'trial_not_activated', 'trial_expired', 'last_check_problem', 'problem'];
        if (! in_array($filter, $allowedFilters, true)) {
            $filter = 'all';
        }

        $licenses = $scopedLicenses
            ->filter(function (License $license) use ($filter) {
                return match ($filter) {
                    'attention' => $license->needs_attention,
                    'expiring_soon' => $license->expires_soon,
                    'trial_active' => $license->trial_state === 'active',
                    'trial_not_activated' => $license->trial_state === 'not_activated',
                    'trial' => $license->plan === 'trial' && $license->converted_at === null,
                    'expired' => $license->status === 'expired' || $license->is_expired,
                    'revoked' => $license->status === 'revoked',
                    'trial_expired' => $license->trial_state === 'expired',
                    'last_check_problem' => $license->last_check_problem,
                    'paid' => $license->plan !== 'trial' || $license->converted_at !== null,
                    'problem' => $license->is_problem,
                    default => true,
                };
            })
            ->filter(function (License $license) use ($search) {
                if ($search === '') {
                    return true;
                }

                $haystack = mb_strtolower(implode(' ', array_filter([
                    $license->customer_name,
                    $license->product_name,
                    $license->product_code,
                    $license->target_domain,
                    $license->target_ip,
                    $license->installation_id,
                    $license->masked_license_key,
                    $license->trialRequest?->business_name,
                    $license->trialRequest?->email,
                    $license->trialRequest?->whatsapp,
                ])));

                return str_contains($haystack, mb_strtolower($search));
            })
            ->sortBy(fn (License $license) => [
                $license->needs_attention ? 0 : 1,
                $license->expires_at?->timestamp ?? PHP_INT_MAX,
                -$license->created_at->timestamp,
            ])
            ->values();

        $stats = [
            'total' => $scopedLicenses->count(),
            'all_total' => $allLicenses->count(),
            'trial_active' => $scopedLicenses->where('trial_state', 'active')->count(),
            'trial_not_activated' => $scopedLicenses->where('trial_state', 'not_activated')->count(),
            'trial_expired' => $scopedLicenses->where('trial_state', 'expired')->count(),
            'paid' => $scopedLicenses->filter(fn (License $license) => $license->plan !== 'trial' || $license->converted_at !== null)->count(),
            'problem' => $scopedLicenses->where('is_problem', true)->count(),
            'attention' => $scopedLicenses->where('needs_attention', true)->count(),
            'expiring_soon' => $scopedLicenses->where('expires_soon', true)->count(),
            'last_check_problem' => $scopedLicenses->where('last_check_problem', true)->count(),
            'converted' => $scopedLicenses->where('trial_state', 'converted')->count(),
        ];

        $productStats = $products->mapWithKeys(function (Product $item) use ($allLicenses) {
            $items = $allLicenses->filter(fn (License $license) => $license->product_code === $item->code);

            return [$item->code => [
                'total' => $items->count(),
                'trial_active' => $items->where('trial_state', 'active')->count(),
                'paid' => $items->filter(fn (License $license) => $license->plan !== 'trial' || $license->converted_at !== null)->count(),
                'problem' => $items->where('is_problem', true)->count(),
            ]];
        })->all();

        return view('admin.dashboard', compact(
            'licenses', 'stats', 'search', 'filter', 'products', 'product', 'productStats'
        ));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_code' => 'nullable|string|max:64|exists:products,code',
            'plan_code' => 'nullable|string|max:64',
            'customer_name' => 'required|string|max:255',
            'target_domain' => 'nullable|string|max:255',
            'target_ip' => 'nullable|string|max:45',
            'max_routers' => 'nullable|integer|min:1',
            'expires_at' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();
        $product = Product::where('code', $validated['product_code'] ?? config('central.default_product', 'netsight'))->firstOrFail();
        $plan = Plan::where('product_id', $product->id)
            ->where('code', $validated['plan_code'] ?? 'paid')
            ->first();

        if (! $plan) {
            return redirect()->back()->withErrors(['plan_code' => 'Plan tidak ada untuk produk ini.'])->withInput();
        }

        $expiresAt = filled($validated['expires_at'] ?? null)
            ? Carbon::parse($validated['expires_at'])
            : ($plan->duration_days ? now()->addDays($plan->duration_days) : null);

        try {
            $license = License::create([
                'product_id' => $product->id,
                'plan_id' => $plan->id,
                'customer_name' => $validated['customer_name'],
                'license_key' => LicenseGenerator::generate($product->key_prefix),
                'plan' => $plan->code,
                'target_domain' => $validated['target_domain'] ?? null,
                'target_ip' => $validated['target_ip'] ?? null,
                'max_routers' => $validated['max_routers'] ?? ($plan->entitlements['max_routers'] ?? 5),
                'entitlements' => $plan->entitlements ?? [],
                'status' => 'active',
                'expires_at' => $plan->kind === 'trial' ? null : $expiresAt,
            ]);
            LicenseAuditLog::record($license, 'license.created', [
                'product_code' => $product->code,
                'plan_code' => $plan->code,
            ], 'admin', $request->ip());
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Database Error: '.$e->getMessage()])->withInput();
        }

        return redirect()->route('admin.licenses.show', $license->id)
            ->with('success', "Lisensi {$product->name} untuk {$license->customer_name} dibuat.")
            ->with('created_license_id', $license->id)
            ->with('created_license_key', $license->license_key);
    }

    public function toggleStatus($id)
    {
        $license = License::findOrFail($id);

        if ($license->status === 'revoked') {
            return response()->json(['success' => false, 'message' => 'Lisensi sudah dicabut.'], 422);
        }

        if ($license->status === 'active') {
            $license->status = 'suspended';
        } else {
            if ($license->expires_at?->isPast()) {
                $license->expires_at = now()->addDays(30);
            }
            $license->status = 'active';
        }

        $license->save();
        LicenseAuditLog::record($license, 'license.status_changed', ['status' => $license->status]);

        return response()->json([
            'success' => true,
            'status' => $license->status,
            'expires_at' => $license->expires_at?->format('Y-m-d H:i:s'),
            'formatted_expires_at' => $license->expires_at?->format('M d, Y') ?? ($license->plan === 'trial' && ! $license->first_activated_at ? 'Belum aktif' : 'Lifetime'),
            'message' => "License status updated to {$license->status}!",
        ]);
    }

    public function extendValidity($id)
    {
        $license = License::findOrFail($id);

        if ($license->expires_at === null) {
            return response()->json([
                'success' => false,
                'message' => $license->plan === 'trial' ? 'Trial belum aktif.' : 'Lisensi lifetime.',
            ], 422);
        }

        $currentExpiry = $license->expires_at;
        $license->expires_at = $currentExpiry->isPast() ? now()->addDays(30) : $currentExpiry->copy()->addDays(30);

        if ($license->status === 'expired') {
            $license->status = 'active';
        }

        $license->save();
        LicenseAuditLog::record($license, 'license.extended', [
            'expires_at' => $license->expires_at->toIso8601String(),
        ]);

        return response()->json([
            'success' => true,
            'expires_at' => $license->expires_at->format('Y-m-d H:i:s'),
            'formatted_expires_at' => $license->expires_at->format('M d, Y'),
            'status' => $license->status,
            'message' => "Validity extended by 30 days for {$license->customer_name}!",
        ]);
    }

    public function update(Request $request, $id)
    {
        $license = License::with('product')->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'customer_name' => 'required|string|max:255',
            'target_domain' => 'nullable|string|max:255',
            'target_ip' => 'nullable|string|max:45',
            'max_routers' => 'nullable|integer|min:1',
            'expires_at' => 'nullable|date',
            'status' => 'required|in:active,suspended,expired,revoked',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        if ($license->status === 'revoked' && $request->input('status') !== 'revoked') {
            return redirect()->back()->withErrors(['status' => 'Lisensi dicabut tidak bisa diaktifkan lagi.'])->withInput();
        }

        $validated = $validator->validated();
        $newExpiry = filled($validated['expires_at'] ?? null) ? Carbon::parse($validated['expires_at']) : null;
        if ($newExpiry === null && $license->plan === 'trial' && $license->first_activated_at !== null) {
            $newExpiry = $license->expires_at;
        }

        $updateData = [
            'customer_name' => $validated['customer_name'],
            'target_domain' => $validated['target_domain'] ?? null,
            'target_ip' => $validated['target_ip'] ?? null,
            'max_routers' => $validated['max_routers'] ?? $license->max_routers,
            'expires_at' => $newExpiry,
            'status' => $validated['status'],
        ];

        if ($updateData['status'] === 'active' && $newExpiry?->isPast()) {
            $updateData['status'] = 'expired';
        }

        $wasRevoked = $license->status === 'revoked';
        $license->update($updateData);
        if (! $wasRevoked && $license->status === 'revoked') {
            $license->activations()->update(['status' => 'revoked']);
            LicenseAuditLog::record($license, 'license.revoked', [
                'product_code' => $license->product_code,
            ], 'admin', $request->ip());
        }
        LicenseAuditLog::record($license, 'license.updated', [
            'product_code' => $license->product_code,
            'status' => $license->status,
        ], 'admin', $request->ip());

        return redirect()->route('admin.licenses.show', $license->id)
            ->with('success', "Lisensi {$license->customer_name} disimpan.");
    }

    public function revoke(Request $request, $id)
    {
        $license = License::with('product')->findOrFail($id);
        $license->update(['status' => 'revoked']);
        $license->activations()->update(['status' => 'revoked']);
        LicenseAuditLog::record($license, 'license.revoked', [
            'product_code' => $license->product_code,
        ], 'admin', $request->ip());

        return redirect()->route('admin.licenses.show', $license->id)
            ->with('success', 'Lisensi dicabut.');
    }

    public function convertToPaid(Request $request, $id)
    {
        $license = License::with('product')->findOrFail($id);

        if ($license->plan !== 'trial') {
            return redirect()->back()->withErrors(['error' => 'Lisensi bukan trial.']);
        }

        if ($license->status === 'revoked') {
            return redirect()->back()->withErrors(['error' => 'Trial dicabut tidak bisa jadi paid.']);
        }

        $paidPlan = Plan::where('product_id', $license->product_id)->where('code', 'paid')->first();
        $license->update([
            'plan_id' => $paidPlan?->id,
            'plan' => 'paid',
            'status' => 'active',
            'expires_at' => $paidPlan?->duration_days ? now()->addDays($paidPlan->duration_days) : null,
            'converted_at' => now(),
        ]);
        LicenseAuditLog::record($license, 'license.converted_to_paid', [
            'product_code' => $license->product_code,
        ], 'admin', $request->ip());

        return redirect()->route('admin.licenses.show', $license->id)
            ->with('success', 'Trial jadi Paid.');
    }

    public function destroy(Request $request, $id)
    {
        $license = License::with('product')->findOrFail($id);
        $name = $license->customer_name;
        $productCode = $license->product_code;
        LicenseAuditLog::record($license, 'license.deleted', [
            'product_code' => $productCode,
            'customer_name' => $name,
        ], 'admin', $request->ip());
        $license->delete();

        return redirect()->route('admin.licenses.index', ['product' => $productCode])
            ->with('success', "Lisensi {$name} dihapus.");
    }

    public function show($id)
    {
        $license = License::with([
            'product', 'planRecord', 'trialRequest',
            'activations' => fn ($query) => $query->latest('last_seen_at'),
            'auditLogs' => fn ($query) => $query->latest(),
        ])->withCount('activations')->findOrFail($id);
        $products = Product::with('plans')
            ->orderByRaw("case when integration_status = 'integrated' then 0 else 1 end")
            ->orderBy('sort_order')->get();
        $createdLicenseKey = (int) session('created_license_id') === $license->id
            ? session('created_license_key')
            : null;

        return view('admin.license-detail', compact('license', 'products', 'createdLicenseKey'));
    }

    public function releaseInstallation(Request $request, $id)
    {
        $license = License::with(['product', 'trialRequest'])->findOrFail($id);

        if (! $license->installation_id) {
            return redirect()->route('admin.licenses.show', $license->id)
                ->withErrors(['error' => 'Belum ada instalasi terikat.']);
        }

        $installationId = $license->installation_id;
        $license->activations()
            ->where('installation_id', $installationId)
            ->where('status', 'active')
            ->update(['status' => 'released']);
        $license->update(['installation_id' => null]);
        // Pindah mesin yang disetujui admin juga melepas fingerprint lama,
        // supaya validasi mesin baru tidak tertahan binding trial awal.
        $fingerprintReleased = (bool) $license->trialRequest?->machine_fingerprint;
        $license->trialRequest?->update(['machine_fingerprint' => null]);
        LicenseAuditLog::record($license, 'license.installation_released', [
            'product_code' => $license->product_code,
            'installation_id' => $installationId,
            'machine_fingerprint_released' => $fingerprintReleased,
        ], 'admin', $request->ip());

        return redirect()->route('admin.licenses.show', $license->id)
            ->with('success', 'Instalasi dilepas. Lisensi tetap aktif.');
    }

    public function customers(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $licenses = License::with(['product', 'planRecord', 'trialRequest', 'activations'])
            ->latest()->get();
        $customers = $licenses
            ->groupBy(fn (License $license) => mb_strtolower(trim($license->customer_name)))
            ->map(function ($items) {
                $first = $items->first();

                return [
                    'name' => $first->customer_name,
                    'contact' => $items->map->contact->filter()->first(),
                    'licenses' => $items->sortByDesc('created_at')->values(),
                    'products' => $items->map->product_name->unique()->values(),
                    'attention' => $items->where('needs_attention', true)->count(),
                    'last_check_at' => $items->map->last_check_at->filter()->max(),
                ];
            })
            ->filter(function ($customer) use ($search) {
                if ($search === '') {
                    return true;
                }
                $haystack = mb_strtolower(implode(' ', array_filter([
                    $customer['name'], $customer['contact'],
                    $customer['products']->implode(' '),
                    $customer['licenses']->map->masked_license_key->implode(' '),
                ])));

                return str_contains($haystack, mb_strtolower($search));
            })
            ->sortBy(fn ($customer) => [$customer['attention'] > 0 ? 0 : 1, mb_strtolower($customer['name'])])
            ->values();
        $products = Product::with('plans')
            ->orderByRaw("case when integration_status = 'integrated' then 0 else 1 end")
            ->orderBy('sort_order')->get();

        return view('admin.customers', compact('customers', 'search', 'products'));
    }

    public function products()
    {
        $products = Product::with(['plans', 'licenses'])
            ->orderByRaw("case when integration_status = 'integrated' then 0 else 1 end")
            ->orderBy('sort_order')->get();

        return view('admin.products', compact('products'));
    }

    public function activity(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $product = (string) $request->query('product', 'all');
        $action = (string) $request->query('action', 'all');
        $products = Product::orderByRaw("case when integration_status = 'integrated' then 0 else 1 end")
            ->orderBy('sort_order')->get();
        if ($product !== 'all' && ! $products->contains('code', $product)) {
            $product = 'all';
        }
        $actions = LicenseAuditLog::query()->distinct()->orderBy('action')->pluck('action');
        if ($action !== 'all' && ! $actions->contains($action)) {
            $action = 'all';
        }

        $logs = LicenseAuditLog::with(['product', 'license.trialRequest'])
            ->when($product !== 'all', fn ($query) => $query->whereHas('product', fn ($q) => $q->where('code', $product)))
            ->when($action !== 'all', fn ($query) => $query->where('action', $action))
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $search).'%';
                $query->where(function ($q) use ($like) {
                    $q->whereHas('license', function ($licenseQuery) use ($like) {
                        $licenseQuery->where('customer_name', 'like', $like)
                            ->orWhere('target_domain', 'like', $like)
                            ->orWhereHas('trialRequest', function ($trialQuery) use ($like) {
                                $trialQuery->where('email', 'like', $like)
                                    ->orWhere('whatsapp', 'like', $like)
                                    ->orWhere('business_name', 'like', $like);
                            });
                    })
                        ->orWhereHas('product', fn ($productQuery) => $productQuery->where('name', 'like', $like))
                        ->orWhere('action', 'like', $like)
                        ->orWhereRaw('cast(metadata as text) like ?', [$like]);
                });
            })
            ->latest()->limit(300)->get();

        return view('admin.activity', compact('logs', 'products', 'product', 'actions', 'action', 'search'));
    }
}
