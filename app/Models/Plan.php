<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $fillable = [
        'product_id', 'code', 'name', 'kind', 'trial_days', 'duration_days',
        'max_installations', 'entitlements', 'status', 'sort_order',
    ];

    protected $casts = [
        'trial_days' => 'integer',
        'duration_days' => 'integer',
        'max_installations' => 'integer',
        'entitlements' => 'array',
        'sort_order' => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(License::class);
    }
}
