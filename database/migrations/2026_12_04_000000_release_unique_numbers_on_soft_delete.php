<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Nomor unik (NIS, NISN, NIP) kini dilepas saat baris di-soft delete:
 * unique index memakai kolom `unique_owner` yang bernilai 0 untuk baris hidup
 * dan berisi id baris untuk baris terhapus. Baris terhapus tidak lagi
 * "menahan" nomor sehingga nomor yang sama bisa dipakai siswa/guru baru,
 * sementara dua baris hidup dengan nomor sama tetap ditolak database.
 *
 * Ditulis idempoten karena migrasi ini pernah gagal di tengah jalan saat
 * kolom sudah terpasang sebagian.
 */
return new class extends Migration
{
    private const TABLES = ['students', 'teachers'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            if (! Schema::hasColumn($table, 'unique_owner')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->unsignedBigInteger('unique_owner')->default(0);
                });
            }

            // Baris yang sudah terhapus diberi penanda unik supaya tidak
            // bertabrakan dengan baris hidup maupun sesama baris terhapus.
            DB::table($table)->whereNotNull('deleted_at')->update(['unique_owner' => DB::raw('id')]);
        }

        $this->dropIndexIfExists('students', ['students_number_unique']);
        $this->dropIndexIfExists('students', ['students_nisn_unique']);
        $this->dropIndexIfExists('teachers', ['teachers_employee_number_unique']);

        // Index baru dibuat LEBIH DULU: index lama menopang foreign key
        // school_id, jadi MariaDB menolak melepasnya kalau belum ada index
        // lain yang diawali kolom school_id.
        Schema::table('students', function (Blueprint $table) {
            $table->unique(['school_id', 'student_number', 'unique_owner'], 'students_number_unique');
            $table->unique(['school_id', 'nisn', 'unique_owner'], 'students_nisn_unique');
        });

        Schema::table('teachers', function (Blueprint $table) {
            $table->unique(['school_id', 'employee_number', 'unique_owner'], 'teachers_employee_number_unique');
        });

        $this->dropIndexIfExists('students', ['students_school_id_student_number_unique', 'students_school_id_nisn_unique']);
        $this->dropIndexIfExists('teachers', ['teachers_school_id_employee_number_unique']);
    }

    public function down(): void
    {
        $this->dropIndexIfExists('students', ['students_number_unique', 'students_nisn_unique']);
        $this->dropIndexIfExists('teachers', ['teachers_employee_number_unique']);

        Schema::table('students', function (Blueprint $table) {
            $table->unique(['school_id', 'student_number'], 'students_school_id_student_number_unique');
            $table->unique(['school_id', 'nisn'], 'students_school_id_nisn_unique');
        });

        Schema::table('teachers', function (Blueprint $table) {
            $table->unique(['school_id', 'employee_number'], 'teachers_school_id_employee_number_unique');
        });

        foreach (self::TABLES as $table) {
            if (Schema::hasColumn($table, 'unique_owner')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->dropColumn('unique_owner');
                });
            }
        }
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
