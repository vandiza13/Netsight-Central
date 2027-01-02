<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trial_requests', function (Blueprint $table) {
            $table->uuid('installation_id')->nullable();
            $table->char('machine_fingerprint', 64)->nullable();
            $table->unique(['product_id', 'installation_id'], 'trial_requests_product_installation_unique');
            $table->unique(['product_id', 'machine_fingerprint'], 'trial_requests_product_machine_unique');
        });
    }

    public function down(): void
    {
        Schema::table('trial_requests', function (Blueprint $table) {
            $table->dropUnique('trial_requests_product_installation_unique');
            $table->dropUnique('trial_requests_product_machine_unique');
            $table->dropColumn(['installation_id', 'machine_fingerprint']);
        });
    }
};
