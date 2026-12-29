<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('finger_accesses', function (Blueprint $table) {
            $table->unsignedInteger('port')->default(4370)->after('ip_address');
            $table->dropUnique(['ip_address']);
            $table->unique(['ip_address', 'port']);
        });
    }

    public function down(): void
    {
        Schema::table('finger_accesses', function (Blueprint $table) {
            $table->dropUnique(['ip_address', 'port']);
            $table->dropColumn('port');
            $table->unique('ip_address');
        });
    }
};
