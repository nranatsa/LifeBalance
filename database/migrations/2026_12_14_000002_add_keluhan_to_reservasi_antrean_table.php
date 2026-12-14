<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Keluhan yang ditulis pasien saat membuat reservasi, dibaca terapis sebelum sesi. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservasi_antrean', function (Blueprint $table) {
            $table->text('keluhan')->nullable()->after('status_antrean');
        });
    }

    public function down(): void
    {
        Schema::table('reservasi_antrean', function (Blueprint $table) {
            $table->dropColumn('keluhan');
        });
    }
};
