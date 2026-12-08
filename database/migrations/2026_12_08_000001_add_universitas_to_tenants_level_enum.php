<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE `tenants` MODIFY `level` ENUM('SD','SMP','SMA','SMK','Universitas') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE `tenants` MODIFY `level` ENUM('SD','SMP','SMA','SMK') NOT NULL");
    }
};
