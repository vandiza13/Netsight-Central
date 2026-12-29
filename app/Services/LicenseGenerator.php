<?php

namespace App\Services;

use App\Models\License;
use Illuminate\Support\Str;

class LicenseGenerator
{
    /**
     * Generate a unique license key in the format: NS-2026-XXXX-XXXX-XXXX-XXXX
     */
    public static function generate(): string
    {
        do {
            $parts = array_map(fn () => strtoupper(Str::random(4)), range(1, 4));
            $key = 'NS-2026-' . implode('-', $parts);
        } while (License::where('license_key', $key)->exists());

        return $key;
    }
}
