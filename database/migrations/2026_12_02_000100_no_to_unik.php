<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Nomor TO tidak boleh dobel (1 TO = 1 SPK). No SPK & no polisi sudah unik sejak awal.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('taksasi_orders', function (Blueprint $table) {
            $table->unique('no_to');
        });
    }

    public function down(): void
    {
        Schema::table('taksasi_orders', function (Blueprint $table) {
            $table->dropUnique(['no_to']);
        });
    }
};
