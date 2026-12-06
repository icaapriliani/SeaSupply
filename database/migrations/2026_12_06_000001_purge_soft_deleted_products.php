<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Bersihkan produk lama yang sebelumnya hanya terkena soft-delete
     * agar terhapus permanen dari tabel products di database MySQL.
     */
    public function up(): void
    {
        DB::table('products')->whereNotNull('deleted_at')->delete();
    }

    public function down(): void
    {
        // Tidak ada rollback untuk pembersihan soft-deleted rows
    }
};
