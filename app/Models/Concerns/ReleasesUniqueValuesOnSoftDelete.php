<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

/**
 * Melepas nilai unik (NIS, NISN, NIP) saat baris di-soft delete, sehingga
 * nomor itu bisa dipakai lagi oleh siswa/guru baru, tanpa menghapus riwayat
 * (baris tetap ada dengan `deleted_at` terisi).
 *
 * Caranya: kolom `unique_owner` bernilai 0 selama baris hidup, lalu diisi
 * id baris saat dihapus. Unique index (school_id, nomor, unique_owner) tetap
 * menolak dua baris hidup bernomor sama di level database, sementara baris
 * terhapus tidak lagi bertabrakan satu sama lain.
 *
 * Penulisan dilakukan lewat query langsung: `SoftDeletes` menghapus dengan
 * `UPDATE deleted_at` saja, sehingga atribut yang diubah di event `deleting`
 * tidak akan ikut tersimpan oleh model.
 */
trait ReleasesUniqueValuesOnSoftDelete
{
    public static function bootReleasesUniqueValuesOnSoftDelete(): void
    {
        static::deleting(function (Model $model): void {
            $usesSoftDeletes = in_array(SoftDeletes::class, class_uses_recursive($model), true);

            if (! $usesSoftDeletes || ! method_exists($model, 'isForceDeleting') || $model->isForceDeleting()) {
                return;
            }

            DB::table($model->getTable())
                ->where($model->getKeyName(), $model->getKey())
                ->update(['unique_owner' => $model->getKey()]);
        });

        static::restoring(function (Model $model): void {
            // restore() memakai save(), jadi atribut ini ikut tersimpan.
            $model->setAttribute('unique_owner', 0);
        });
    }
}
