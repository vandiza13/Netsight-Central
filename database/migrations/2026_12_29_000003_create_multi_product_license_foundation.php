<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('code', 64)->unique();
            $table->string('name');
            $table->string('description')->nullable();
            $table->string('status', 32)->default('catalog')->index();
            $table->string('integration_status', 32)->default('catalog')->index();
            $table->string('key_prefix', 16)->default('VD');
            $table->boolean('trial_enabled')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('code', 64);
            $table->string('name');
            $table->string('kind', 32)->default('paid')->index();
            $table->unsignedInteger('trial_days')->nullable();
            $table->unsignedInteger('duration_days')->nullable();
            $table->unsignedInteger('max_installations')->default(1);
            $table->json('entitlements')->nullable();
            $table->string('status', 32)->default('catalog')->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['product_id', 'code']);
        });

        Schema::table('licenses', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->foreignId('plan_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
            $table->json('entitlements')->nullable()->after('max_routers');
            $table->index(['product_id', 'status']);
            $table->index(['product_id', 'plan']);
        });

        Schema::table('trial_requests', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->after('id')->constrained()->nullOnDelete();
        });

        Schema::create('license_activations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('license_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('installation_id');
            $table->string('domain')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('status', 32)->default('active')->index();
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
            $table->unique(['license_id', 'installation_id']);
            $table->index(['product_id', 'installation_id']);
        });

        Schema::create('license_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('license_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor', 64)->default('system');
            $table->string('action', 96)->index();
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });

        $now = now();
        $products = [
            ['code' => 'netsight', 'name' => 'Netsight', 'description' => 'Monitoring jaringan dan ACS', 'status' => 'active', 'integration_status' => 'integrated', 'key_prefix' => 'NS', 'trial_enabled' => true, 'sort_order' => 10],
            ['code' => 'velonix', 'name' => 'Velonix', 'description' => 'Billing RT/RW Net dan micro ISP', 'status' => 'catalog', 'integration_status' => 'catalog', 'key_prefix' => 'VX', 'trial_enabled' => false, 'sort_order' => 20],
            ['code' => 'mikhmon', 'name' => 'Mikhmon SaaS', 'description' => 'Voucher dan hotspot MikroTik', 'status' => 'catalog', 'integration_status' => 'catalog', 'key_prefix' => 'MK', 'trial_enabled' => false, 'sort_order' => 30],
            ['code' => 'gasjoki', 'name' => 'Gasjoki', 'description' => 'Boosting dan escrow', 'status' => 'catalog', 'integration_status' => 'catalog', 'key_prefix' => 'GJ', 'trial_enabled' => false, 'sort_order' => 40],
            ['code' => 'topup', 'name' => 'TopUp', 'description' => 'Top up digital', 'status' => 'catalog', 'integration_status' => 'catalog', 'key_prefix' => 'TU', 'trial_enabled' => false, 'sort_order' => 50],
            ['code' => 'administrasi-sekolah', 'name' => 'Administrasi Sekolah', 'description' => 'Aplikasi sekolah', 'status' => 'catalog', 'integration_status' => 'catalog', 'key_prefix' => 'AS', 'trial_enabled' => false, 'sort_order' => 60],
            ['code' => 'vandiza-vault', 'name' => 'Vandiza Vault', 'description' => 'Backup terenkripsi', 'status' => 'catalog', 'integration_status' => 'catalog', 'key_prefix' => 'VV', 'trial_enabled' => false, 'sort_order' => 70],
            ['code' => 'booking-lapangan', 'name' => 'Booking Lapangan', 'description' => 'Booking lapangan olahraga', 'status' => 'catalog', 'integration_status' => 'catalog', 'key_prefix' => 'BL', 'trial_enabled' => false, 'sort_order' => 80],
        ];

        foreach ($products as $product) {
            DB::table('products')->updateOrInsert(
                ['code' => $product['code']],
                [...$product, 'created_at' => $now, 'updated_at' => $now]
            );
        }

        $productIds = DB::table('products')->pluck('id', 'code');
        foreach ($products as $product) {
            $active = $product['code'] === 'netsight';
            foreach ([
                ['code' => 'trial', 'name' => 'Trial', 'kind' => 'trial', 'trial_days' => $active ? 30 : null, 'duration_days' => null, 'sort_order' => 10],
                ['code' => 'paid', 'name' => 'Paid', 'kind' => 'paid', 'trial_days' => null, 'duration_days' => null, 'sort_order' => 20],
            ] as $plan) {
                DB::table('plans')->updateOrInsert(
                    ['product_id' => $productIds[$product['code']], 'code' => $plan['code']],
                    [
                        ...$plan,
                        'product_id' => $productIds[$product['code']],
                        'max_installations' => 1,
                        'entitlements' => json_encode($active ? ['max_routers' => 5] : []),
                        'status' => $active ? 'active' : 'catalog',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }
        }

        $netsightId = $productIds['netsight'];
        $trialPlanId = DB::table('plans')->where('product_id', $netsightId)->where('code', 'trial')->value('id');
        $paidPlanId = DB::table('plans')->where('product_id', $netsightId)->where('code', 'paid')->value('id');

        DB::table('licenses')->whereNull('product_id')->update(['product_id' => $netsightId]);
        DB::table('licenses')->where('product_id', $netsightId)->whereNull('plan_id')->where('plan', 'trial')->update(['plan_id' => $trialPlanId]);
        DB::table('licenses')->where('product_id', $netsightId)->whereNull('plan_id')->update(['plan_id' => $paidPlanId]);
        DB::table('trial_requests')->whereNull('product_id')->update(['product_id' => $netsightId]);

        foreach (DB::table('licenses')->whereNotNull('installation_id')->get() as $license) {
            DB::table('license_activations')->updateOrInsert(
                ['license_id' => $license->id, 'installation_id' => $license->installation_id],
                [
                    'product_id' => $license->product_id,
                    'domain' => $license->target_domain,
                    'ip_address' => $license->last_ping_ip,
                    'status' => $license->status === 'revoked' ? 'revoked' : 'active',
                    'first_seen_at' => $license->first_activated_at,
                    'last_seen_at' => $license->last_ping_at,
                    'created_at' => $license->created_at ?? $now,
                    'updated_at' => $license->updated_at ?? $now,
                ]
            );
        }

        Schema::table('trial_requests', function (Blueprint $table) {
            $table->dropUnique(['business_name_normalized']);
            $table->dropUnique(['whatsapp']);
            $table->dropUnique(['email']);
        });
        Schema::table('trial_requests', function (Blueprint $table) {
            $table->unique(['product_id', 'business_name_normalized']);
            $table->unique(['product_id', 'whatsapp']);
            $table->unique(['product_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::table('trial_requests', function (Blueprint $table) {
            $table->dropUnique(['product_id', 'business_name_normalized']);
            $table->dropUnique(['product_id', 'whatsapp']);
            $table->dropUnique(['product_id', 'email']);
        });

        Schema::dropIfExists('license_audit_logs');
        Schema::dropIfExists('license_activations');

        Schema::table('trial_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_id');
            $table->unique('business_name_normalized');
            $table->unique('whatsapp');
            $table->unique('email');
        });

        Schema::table('licenses', function (Blueprint $table) {
            $table->dropIndex(['product_id', 'status']);
            $table->dropIndex(['product_id', 'plan']);
            $table->dropConstrainedForeignId('plan_id');
            $table->dropConstrainedForeignId('product_id');
            $table->dropColumn('entitlements');
        });

        Schema::dropIfExists('plans');
        Schema::dropIfExists('products');
    }
};
