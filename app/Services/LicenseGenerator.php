<?php

namespace App\Services;

use App\Models\License;
use Illuminate\Support\Str;

class LicenseGenerator
{
    public static function generate(string $prefix = 'NS'): string
    {
        $prefix = strtoupper(preg_replace('/[^A-Z0-9]/', '', $prefix) ?: 'VD');

        do {
            $parts = array_map(fn () => strtoupper(Str::random(4)), range(1, 4));
            $key = $prefix.'-'.now()->format('Y').'-'.implode('-', $parts);
        } while (License::where('license_key', $key)->exists());

        return $key;
    }
}
