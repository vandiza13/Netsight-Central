<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrialRequest extends Model
{
    protected $fillable = [
        'license_id',
        'business_name',
        'business_name_normalized',
        'whatsapp',
        'email',
        'email_status',
        'ip_address',
    ];

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }
}
