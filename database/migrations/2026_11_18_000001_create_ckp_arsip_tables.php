<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('ckp_arsip', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->char('periode', 7); // YYYY-MM
            $table->string('nama_pegawai');
            $table->string('nip_pegawai', 18)->nullable();
            $table->string('nama_jabatan')->nullable();
            $table->string('nama_atasan')->nullable();
            $table->string('nip_atasan', 18)->nullable();
            $table->unsignedInteger('jumlah_kegiatan')->default(0);
            $table->string('nama_file');
            $table->string('path_file'); // relative path pada disk local (PRIVATE)
            $table->timestamps();
            $table->index(['user_id', 'periode']);
        });

        Schema::create('ckp_arsip_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ckp_arsip_id')->constrained('ckp_arsip')->cascadeOnDelete();
            // ID sumber disalin tanpa foreign key agar snapshot tetap ada bila laporan dihapus.
            $table->unsignedBigInteger('laporan_harian_id');
            $table->unsignedInteger('urutan');
            $table->enum('jenis', ['UTAMA', 'TAMBAHAN'])->default('UTAMA');
            $table->text('uraian_kegiatan');
            $table->string('satuan', 100);
            $table->decimal('target_kuantitas', 12, 2)->default(1);
            $table->decimal('realisasi_kuantitas', 12, 2)->default(1);
            $table->string('tim', 255)->nullable();
            $table->decimal('angka_kredit', 12, 3)->nullable();
            $table->decimal('kualitas', 5, 2)->nullable();
            $table->date('tanggal_kegiatan');
            $table->text('output_laporan')->nullable();
            $table->string('judul_tugas')->nullable();
            $table->timestamps();
            $table->unique(['ckp_arsip_id', 'laporan_harian_id'], 'ckp_arsip_item_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ckp_arsip_items');
        Schema::dropIfExists('ckp_arsip');
    }
};
