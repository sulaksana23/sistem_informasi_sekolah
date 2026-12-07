<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kebijakan kunci nilai: setelah N hari sejak tanggal asesmen, guru tidak
 * dapat lagi mengubah nilai. NULL (default) berarti tidak pernah dikunci,
 * sehingga perilaku lama tetap sama sampai sekolah memutuskan sebaliknya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->unsignedSmallInteger('grade_lock_after_days')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('grade_lock_after_days');
        });
    }
};
