<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LicenseAuditLog extends Model
{
    protected $fillable = [
        'product_id', 'license_id', 'actor', 'action', 'metadata', 'ip_address',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }

    public static function record(?License $license, string $action, array $metadata = [], string $actor = 'admin', ?string $ip = null): void
    {
        self::create([
            'product_id' => $license?->product_id,
            'license_id' => $license?->id,
            'actor' => $actor,
            'action' => $action,
            'metadata' => $metadata,
            'ip_address' => $ip,
        ]);
    }
}
