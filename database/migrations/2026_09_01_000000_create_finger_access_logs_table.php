<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Riwayat transisi status perangkat (dipakai untuk kolom uptime).
     */
    public function up(): void
    {
        Schema::create('finger_access_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('finger_access_id')->constrained('finger_accesses')->cascadeOnDelete();
            $table->string('status');
            $table->timestamp('checked_at');

            $table->index(['finger_access_id', 'checked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finger_access_logs');
    }
};
