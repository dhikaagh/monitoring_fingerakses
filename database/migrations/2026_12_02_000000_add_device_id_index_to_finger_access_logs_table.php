<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Indeks ini dipakai subquery max(id) di finger:check.
     *
     * Tanpa indeks ini, max(id) per perangkat membaca seluruh riwayat.
     * Dengan indeks ini, biaya tetap satu pencarian indeks per perangkat.
     */
    public function up(): void
    {
        Schema::table('finger_access_logs', function (Blueprint $table) {
            $table->index(['finger_access_id', 'id'], 'finger_access_logs_device_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('finger_access_logs', function (Blueprint $table) {
            $table->dropIndex('finger_access_logs_device_id_index');
        });
    }
};
