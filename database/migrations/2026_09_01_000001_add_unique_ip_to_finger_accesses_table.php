<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Satu IP hanya boleh muncul sekali supaya import CSV & seeder aman.
     */
    public function up(): void
    {
        // Hapus duplikat lebih dulu, sisakan id terbaru per ip_address.
        $duplicateIps = DB::table('finger_accesses')
            ->select('ip_address')
            ->whereNotNull('ip_address')
            ->groupBy('ip_address')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('ip_address');

        foreach ($duplicateIps as $ip) {
            $keepId = DB::table('finger_accesses')
                ->where('ip_address', $ip)
                ->orderByDesc('id')
                ->value('id');

            DB::table('finger_accesses')
                ->where('ip_address', $ip)
                ->where('id', '<>', $keepId)
                ->delete();
        }

        Schema::table('finger_accesses', function (Blueprint $table) {
            $table->unique('ip_address');
        });
    }

    public function down(): void
    {
        Schema::table('finger_accesses', function (Blueprint $table) {
            $table->dropUnique(['ip_address']);
        });
    }
};
