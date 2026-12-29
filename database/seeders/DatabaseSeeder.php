<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\Product;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            ['netsight', 'Netsight', 'Monitoring jaringan dan ACS', 'active', 'integrated', 'NS', true, 10],
            ['velonix', 'Velonix', 'Billing RT/RW Net dan micro ISP', 'catalog', 'catalog', 'VX', false, 20],
            ['mikhmon', 'Mikhmon SaaS', 'Voucher dan hotspot MikroTik', 'catalog', 'catalog', 'MK', false, 30],
            ['gasjoki', 'Gasjoki', 'Boosting dan escrow', 'catalog', 'catalog', 'GJ', false, 40],
            ['topup', 'TopUp', 'Top up digital', 'catalog', 'catalog', 'TU', false, 50],
            ['administrasi-sekolah', 'Administrasi Sekolah', 'Aplikasi sekolah', 'catalog', 'catalog', 'AS', false, 60],
            ['vandiza-vault', 'Vandiza Vault', 'Backup terenkripsi', 'catalog', 'catalog', 'VV', false, 70],
            ['booking-lapangan', 'Booking Lapangan', 'Booking lapangan olahraga', 'catalog', 'catalog', 'BL', false, 80],
        ];

        foreach ($catalog as [$code, $name, $description, $status, $integration, $prefix, $trialEnabled, $sort]) {
            $product = Product::updateOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'description' => $description,
                    'status' => $status,
                    'integration_status' => $integration,
                    'key_prefix' => $prefix,
                    'trial_enabled' => $trialEnabled,
                    'sort_order' => $sort,
                ]
            );

            foreach ([
                ['trial', 'Trial', 'trial', $code === 'netsight' ? 30 : null, 10],
                ['paid', 'Paid', 'paid', null, 20],
            ] as [$planCode, $planName, $kind, $trialDays, $planSort]) {
                Plan::updateOrCreate(
                    ['product_id' => $product->id, 'code' => $planCode],
                    [
                        'name' => $planName,
                        'kind' => $kind,
                        'trial_days' => $trialDays,
                        'duration_days' => null,
                        'max_installations' => 1,
                        'entitlements' => $code === 'netsight' ? ['max_routers' => 5] : [],
                        'status' => $code === 'netsight' ? 'active' : 'catalog',
                        'sort_order' => $planSort,
                    ]
                );
            }
        }
    }
}
