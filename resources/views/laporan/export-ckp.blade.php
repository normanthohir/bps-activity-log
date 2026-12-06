{{-- resources/views/laporan/export-ckp.blade.php --}}
<x-app-layout>
    <div class="max-w-3xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <div class="mb-6">
            <h1 class="text-xl font-semibold text-gray-900">Export CKP Pegawai</h1>
            <p class="text-sm text-gray-500 mt-1">Ekspor CKP-T dan CKP-R berdasarkan laporan harian selesai serta data penugasan yang terkait.</p>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-gray-100">
                <div class="text-xs font-semibold uppercase tracking-wide text-[#1F3864]">Identitas pegawai yang login</div>
                <p class="mt-2 text-base font-semibold text-gray-900">{{ auth()->user()->name }}</p>
                <p class="mt-1 text-sm text-gray-600">NIP: {{ auth()->user()->nip ?: '-' }}</p>
                @if (method_exists(auth()->user(), 'jabatan'))
                    <p class="mt-0.5 text-sm text-gray-600">Jabatan: {{ auth()->user()->jabatan?->nama_jabatan ?: '-' }}</p>
                @endif
            </div>

            <div class="p-5 sm:p-6">
                @if ($errors->any())
                    <div role="alert" class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        <p class="font-semibold mb-1">Export belum berhasil</p>
                        <ul class="list-disc pl-5 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="GET" action="{{ route('laporan.ckp.download') }}">
                    <label for="periode" class="block text-sm font-medium text-gray-700 mb-1.5">
                        Bulan CKP <span class="text-red-500">*</span>
                    </label>
                    <input id="periode" name="periode" type="month" value="{{ $periode }}"
                           required min="2000-01" max="2100-12"
                           class="block w-full sm:w-80 rounded-lg border-gray-300 text-sm focus:ring-[#1F3864]/20 focus:border-[#1F3864] @error('periode') border-red-500 @enderror">
                    <p class="mt-2 text-xs text-gray-500">Gunakan Lihat Ringkasan setelah mengganti bulan untuk melihat jumlah laporan yang siap diekspor.</p>

                    <div class="mt-5 grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="rounded-lg bg-slate-50 border border-gray-200 px-4 py-3">
                            <p class="text-xs text-gray-600">Laporan selesai</p>
                            <p class="text-2xl font-semibold text-[#1F3864]">{{ number_format($jumlahLaporan, 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-lg bg-slate-50 border border-gray-200 px-4 py-3">
                            <p class="text-xs text-gray-600">Laporan terkait tugas</p>
                            <p class="text-2xl font-semibold text-[#1F3864]">{{ number_format($laporanDenganTugas, 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-lg bg-slate-50 border border-gray-200 px-4 py-3">
                            <p class="text-xs text-gray-600">Tugas berbeda</p>
                            <p class="text-2xl font-semibold text-[#1F3864]">{{ number_format($tugasUnik, 0, ',', '.') }}</p>
                        </div>
                    </div>

                    <div class="mt-6 flex flex-wrap gap-3 justify-end border-t border-gray-100 pt-5">
                        <button type="submit" formaction="{{ route('laporan.ckp.form') }}"
                                class="inline-flex items-center justify-center rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            Lihat Ringkasan
                        </button>
                        <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1F3864] px-5 py-2.5 text-sm font-medium text-white hover:bg-[#16294a]">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v3h16v-3" />
                            </svg>
                            Export Excel (.xlsx)
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
            <p class="font-semibold">Perhitungan CKP sementara</p>
            <p class="mt-1">Karena model LaporanHarian dan Tugas belum memiliki target/realisasi CKP resmi, setiap laporan selesai dihitung 1 kegiatan (target 1, realisasi 1). Nilai persentase adalah perhitungan teknis, bukan penilaian CKP resmi. Kolom kualitas, tim dan angka kredit tetap kosong.</p>
        </div>
        <p class="mt-4 text-xs leading-5 text-gray-500">
            Hanya laporan milik akun ini dengan status <strong>selesai</strong> pada bulan terpilih yang diambil.
            Setiap laporan menjadi satu baris, termasuk bila mengacu ke tugas yang sama.
            Judul tugas akan ditampilkan bersama uraian, sedangkan output, deskripsi tugas, tenggat, bagian dan metadata lainnya tersimpan sebagai catatan Excel pada sel uraian kegiatan.
        </p>
    </div>
</x-app-layout>
