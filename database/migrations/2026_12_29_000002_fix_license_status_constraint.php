<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === "pgsql") {
            DB::statement("ALTER TABLE licenses DROP CONSTRAINT IF EXISTS licenses_status_check");
            DB::statement("ALTER TABLE licenses ADD CONSTRAINT licenses_status_check CHECK (status IN ('active', 'suspended', 'expired', 'revoked'))");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === "pgsql") {
            DB::table("licenses")->where("status", "revoked")->update(["status" => "suspended"]);
            DB::statement("ALTER TABLE licenses DROP CONSTRAINT IF EXISTS licenses_status_check");
            DB::statement("ALTER TABLE licenses ADD CONSTRAINT licenses_status_check CHECK (status IN ('active', 'suspended', 'expired'))");
        }
    }
};
