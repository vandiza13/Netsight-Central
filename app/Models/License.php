<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class License extends Model
{
    protected $fillable = [
        'customer_name',
        'license_key',
        'plan',
        'target_domain',
        'target_ip',
        'max_routers',
        'status',
        'installation_id',
        'first_activated_at',
        'converted_at',
        'last_ping_ip',
        'last_ping_at',
        'expires_at',
    ];

    protected $casts = [
        'max_routers' => 'integer',
        'first_activated_at' => 'datetime',
        'converted_at' => 'datetime',
        'last_ping_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function trialRequest(): HasOne
    {
        return $this->hasOne(TrialRequest::class);
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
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
            'converted' => 'Konversi',
            default => 'Paid',
        };
    }
}
