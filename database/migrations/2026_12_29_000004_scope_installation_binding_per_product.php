<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('licenses', function (Blueprint $table) {
            $table->dropUnique(['installation_id']);
            $table->unique(['product_id', 'installation_id'], 'licenses_product_installation_unique');
        });
    }

    public function down(): void
    {
        Schema::table('licenses', function (Blueprint $table) {
            $table->dropUnique('licenses_product_installation_unique');
            $table->unique('installation_id');
        });
    }
};
