<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'code', 'name', 'description', 'status', 'integration_status',
        'key_prefix', 'trial_enabled', 'sort_order',
    ];

    protected $casts = [
        'trial_enabled' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function plans(): HasMany
    {
        return $this->hasMany(Plan::class)->orderBy('sort_order');
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(License::class);
    }

    public function trialRequests(): HasMany
    {
        return $this->hasMany(TrialRequest::class);
    }

    public function getIntegrationLabelAttribute(): string
    {
        return $this->integration_status === 'integrated' ? 'Terintegrasi' : 'Katalog';
    }
}
