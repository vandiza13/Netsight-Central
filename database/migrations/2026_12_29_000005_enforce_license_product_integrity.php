<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $netsightId = DB::table('products')->where('code', 'netsight')->value('id');
        $trialPlanId = DB::table('plans')->where('product_id', $netsightId)->where('code', 'trial')->value('id');
        $paidPlanId = DB::table('plans')->where('product_id', $netsightId)->where('code', 'paid')->value('id');

        DB::table('licenses')->whereNull('product_id')->update(['product_id' => $netsightId]);
        DB::table('licenses')->whereNull('plan_id')->where('plan', 'trial')->update(['plan_id' => $trialPlanId]);
        DB::table('licenses')->whereNull('plan_id')->update(['plan_id' => $paidPlanId]);
        DB::table('trial_requests')->whereNull('product_id')->update(['product_id' => $netsightId]);

        Schema::table('plans', function (Blueprint $table) {
            $table->unique(['id', 'product_id'], 'plans_id_product_unique');
        });

        Schema::table('licenses', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->dropForeign(['plan_id']);
        });

        Schema::table('licenses', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable(false)->change();
            $table->foreignId('plan_id')->nullable(false)->change();
            $table->foreign('product_id')->references('id')->on('products')->restrictOnDelete();
            $table->foreign(['plan_id', 'product_id'])
                ->references(['id', 'product_id'])
                ->on('plans')
                ->restrictOnDelete();
        });

        Schema::table('trial_requests', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
        });
        Schema::table('trial_requests', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable(false)->change();
            $table->foreign('product_id')->references('id')->on('products')->restrictOnDelete();
            $table->index('license_id');
        });

        Schema::table('license_audit_logs', function (Blueprint $table) {
            $table->index(['license_id', 'created_at']);
            $table->index(['product_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('license_audit_logs', function (Blueprint $table) {
            $table->dropIndex(['license_id', 'created_at']);
            $table->dropIndex(['product_id', 'created_at']);
        });

        Schema::table('trial_requests', function (Blueprint $table) {
            $table->dropIndex(['license_id']);
            $table->dropForeign(['product_id']);
        });
        Schema::table('trial_requests', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->change();
            $table->foreign('product_id')->references('id')->on('products')->nullOnDelete();
        });

        Schema::table('licenses', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->dropForeign(['plan_id', 'product_id']);
        });
        Schema::table('licenses', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->change();
            $table->foreignId('plan_id')->nullable()->change();
            $table->foreign('product_id')->references('id')->on('products')->nullOnDelete();
            $table->foreign('plan_id')->references('id')->on('plans')->nullOnDelete();
        });

        Schema::table('plans', function (Blueprint $table) {
            $table->dropUnique('plans_id_product_unique');
        });
    }
};
