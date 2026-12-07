<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Jalankan hanya jika kolom belum dibuat oleh migration lain.
        if (! Schema::hasColumn('users', 'jabatan_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('jabatan_id')->nullable()->after('atasan_id');
            });
        }
    }

    public function down(): void
    {
        // Sengaja tidak menghapus jabatan_id karena kolom mungkin dimiliki
        // migration lain. Hapus secara manual hanya jika aman.
    }
};
