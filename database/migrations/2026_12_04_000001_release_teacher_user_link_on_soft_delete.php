<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tautan guru ke akun login (`teachers.user_id`) ikut dilepas saat baris
 * di-soft delete, sama seperti NIS/NISN/NIP. Tanpa ini, guru yang pernah
 * dihapus "menahan" akunnya selamanya: menautkan ulang akun yang sama ke
 * record guru baru ditolak unique index (school_id, user_id).
 *
 * Penanda `unique_owner` sudah ada dari migrasi sebelumnya (0 = baris hidup,
 * id baris = terhapus), jadi cukup mengganti index-nya.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Index baru dibuat LEBIH DULU: index lama menopang foreign key
        // school_id, jadi MariaDB menolak melepasnya kalau belum ada index
        // lain yang diawali kolom school_id.
        Schema::table('teachers', function (Blueprint $table) {
            $table->unique(['school_id', 'user_id', 'unique_owner'], 'teachers_user_unique');
        });

        $this->dropIndexIfExists('teachers', ['teachers_school_id_user_id_unique']);
    }

    public function down(): void
    {
        Schema::table('teachers', function (Blueprint $table) {
            $table->unique(['school_id', 'user_id'], 'teachers_school_id_user_id_unique');
        });

        $this->dropIndexIfExists('teachers', ['teachers_user_unique']);
    }

    /** @param list<string> $candidates */
    private function dropIndexIfExists(string $table, array $candidates): void
    {
        foreach ($candidates as $index) {
            if ($this->hasIndex($table, $index)) {
                Schema::table($table, function (Blueprint $blueprint) use ($index) {
                    $blueprint->dropUnique($index);
                });
            }
        }
    }

    /** Cek index lewat Schema builder supaya portabel (MySQL/MariaDB & SQLite). */
    private function hasIndex(string $table, string $index): bool
    {
        return collect(Schema::getIndexes($table))->contains(fn (array $row) => ($row['name'] ?? null) === $index);
    }
};
