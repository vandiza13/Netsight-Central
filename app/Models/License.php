<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Schema;

class License extends Model
{
    protected $fillable = [
        'product_id',
        'plan_id',
        'customer_name',
        'license_key',
        'plan',
        'target_domain',
        'target_ip',
        'max_routers',
        'entitlements',
        'status',
        'installation_id',
        'first_activated_at',
        'converted_at',
        'last_ping_ip',
        'last_ping_at',
        'expires_at',
    ];

    protected $hidden = [
        'license_key',
    ];

    protected $casts = [
        'max_routers' => 'integer',
        'entitlements' => 'array',
        'first_activated_at' => 'datetime',
        'converted_at' => 'datetime',
        'last_ping_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (License $license) {
            if (! Schema::hasTable('products')) {
                return;
            }

            if (! $license->product_id) {
                $license->product_id = Product::where('code', 'netsight')->value('id');
            }

            if ($license->product_id && ! $license->plan_id) {
                $license->plan_id = Plan::where('product_id', $license->product_id)
                    ->where('code', $license->plan ?: 'paid')
                    ->value('id');
            }
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function planRecord(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    public function activations(): HasMany
    {
        return $this->hasMany(LicenseActivation::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(LicenseAuditLog::class)->latest();
    }

    public function trialRequest(): HasOne
    {
        return $this->hasOne(TrialRequest::class);
    }

    public function getProductCodeAttribute(): string
    {
        return $this->product?->code ?: 'netsight';
    }

    public function getProductNameAttribute(): string
    {
        return $this->product?->name ?: 'Netsight';
    }

    public function getPlanCodeAttribute(): string
    {
        return $this->planRecord?->code ?: ($this->plan ?: 'paid');
    }

    public function getEffectiveEntitlementsAttribute(): array
    {
        $entitlements = array_merge(
            $this->planRecord?->entitlements ?? [],
            $this->entitlements ?? []
        );

        if ($this->product_code === 'netsight') {
            $entitlements['max_routers'] = (int) $this->max_routers;
        }

        return $entitlements;
    }

    public function getMaskedLicenseKeyAttribute(): string
    {
        $key = (string) $this->license_key;
        $prefix = strtoupper((string) ($this->product?->key_prefix ?: strtok($key, '-') ?: 'VD'));
        $suffix = substr($key, -4);

        return $suffix === '' ? $prefix.'-••••' : $prefix.'-••••-'.$suffix;
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function getExpiresSoonAttribute(): bool
    {
        return $this->status === 'active'
            && $this->expires_at !== null
            && $this->expires_at->isFuture()
            && $this->expires_at->lte(now()->addDays(7));
    }

    public function getNeedsAttentionAttribute(): bool
    {
        return $this->is_problem
            || $this->expires_soon
            || $this->trial_state === 'not_activated'
            || $this->trial_state === 'expired';
    }

    public function getAttentionLabelAttribute(): ?string
    {
        return match (true) {
            $this->status === 'revoked' => 'Dicabut',
            $this->status === 'suspended' => 'Suspend',
            $this->trial_state === 'expired' => 'Trial habis',
            $this->is_problem => 'Habis',
            $this->expires_soon => 'Berakhir ≤7 hari',
            $this->trial_state === 'not_activated' => 'Belum aktif',
            default => null,
        };
    }

    public function getIsProblemAttribute(): bool
    {
        return in_array($this->status, ['suspended', 'revoked'], true)
            || ($this->plan !== 'trial' && ($this->status === 'expired' || $this->is_expired));
    }

    public function getTrialStateAttribute(): string
    {
        if ($this->converted_at !== null) {
            return 'converted';
        }

        if ($this->plan !== 'trial') {
            return 'paid';
        }

        if ($this->first_activated_at === null) {
            return 'not_activated';
        }

        if ($this->status === 'expired' || $this->is_expired) {
            return 'expired';
        }

        return 'active';
    }

    public function getTrialStateLabelAttribute(): string
    {
        return match ($this->trial_state) {
            'active' => 'Trial aktif',
            'not_activated' => 'Trial belum aktif',
            'expired' => 'Trial habis',
            'converted' => 'Paid',
            default => 'Paid',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->status === 'revoked') {
            return 'Dicabut';
        }

        if ($this->status === 'suspended') {
            return 'Suspend';
        }

        if ($this->trial_state === 'expired' || $this->status === 'expired' || $this->is_expired) {
            return $this->plan === 'trial' ? 'Trial habis' : 'Habis';
        }

        return $this->trial_state_label;
    }
}
