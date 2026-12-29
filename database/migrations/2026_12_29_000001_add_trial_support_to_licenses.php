<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('licenses', function (Blueprint $table) {
            $table->string('plan', 32)->default('paid')->index();
            $table->uuid('installation_id')->nullable()->unique();
            $table->timestamp('first_activated_at')->nullable();
            $table->timestamp('converted_at')->nullable();
        });

        Schema::table('licenses', function (Blueprint $table) {
            $table->string('target_domain')->nullable()->change();
            $table->string('status', 32)->default('active')->change();
            $table->timestamp('expires_at')->nullable()->change();
        });

        Schema::create('trial_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('license_id')->nullable()->constrained()->nullOnDelete();
            $table->string('business_name');
            $table->string('business_name_normalized')->unique();
            $table->string('whatsapp', 32)->unique();
            $table->string('email')->unique();
            $table->string('email_status', 32)->default('not_configured');
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trial_requests');

        DB::table('licenses')->whereNull('target_domain')->update(['target_domain' => '']);
        DB::table('licenses')->whereNull('expires_at')->update(['expires_at' => now()->addYears(100)]);
        DB::table('licenses')->where('status', 'revoked')->update(['status' => 'suspended']);

        Schema::table('licenses', function (Blueprint $table) {
            $table->dropUnique(['installation_id']);
            $table->dropColumn(['plan', 'installation_id', 'first_activated_at', 'converted_at']);
        });

        Schema::table('licenses', function (Blueprint $table) {
            $table->string('target_domain')->nullable(false)->change();
            $table->enum('status', ['active', 'suspended', 'expired'])->default('active')->change();
            $table->timestamp('expires_at')->nullable(false)->change();
        });
    }
};
