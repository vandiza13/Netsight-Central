<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class TrialRequest extends Model
{
    protected $fillable = [
        'product_id',
        'license_id',
        'business_name',
        'business_name_normalized',
        'whatsapp',
        'email',
        'email_status',
        'ip_address',
        'installation_id',
        'machine_fingerprint',
    ];

    protected static function booted(): void
    {
        static::creating(function (TrialRequest $trialRequest) {
            if (! $trialRequest->product_id && Schema::hasTable('products')) {
                $trialRequest->product_id = $trialRequest->license?->product_id
                    ?: Product::where('code', 'netsight')->value('id');
            }
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }
}
