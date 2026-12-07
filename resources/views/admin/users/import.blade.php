{{-- resources/views/admin/users/import.blade.php --}}
<x-app-layout>
    <div class="max-w-6xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        {{-- Navigasi dan judul mengikuti tampilan Tambah/Edit Akun --}}
        <div class="mb-6">
            <a href="{{ route('admin.users.index') }}"
               class="inline-flex items-center gap-2 text-sm font-medium text-gray-500 hover:text-[#1F3864] mb-3">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6" /></svg>
                Kembali ke Daftar Akun
            </a>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h1 class="text-xl font-semibold text-gray-900">Import Akun Pegawai</h1>
                    <p class="text-sm text-gray-500 mt-1">Tambahkan atau perbarui banyak akun sekaligus menggunakan file Excel.</p>
                </div>
                <a href="{{ route('admin.users.import.template') }}"
                   class="inline-flex justify-center items-center gap-2 rounded-lg border border-[#1F3864] px-4 py-2.5 text-sm font-medium text-[#1F3864] bg-white hover:bg-blue-50 transition-colors">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4M4 17v3h16v-3" /></svg>
                    Unduh Template Excel
                </a>
            </div>
        </div>

        {{-- Flash dan error dari validasi Laravel / ImportsMaster --}}
        @if (session('success'))
            <div class="mb-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 flex gap-3" role="status">
                <svg class="h-5 w-5 shrink-0 text-green-600 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" /></svg>
                <div>
                    <p class="text-sm font-semibold text-green-800">Import berhasil</p>
                    <p class="text-sm text-green-700 mt-0.5">{{ session('success') }}</p>
                </div>
            </div>
        @endif
        @if ($errors->any())
            <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3" role="alert">
                <div class="flex gap-3">
                    <svg class="h-5 w-5 shrink-0 text-red-600 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v6m0 4h.01" /></svg>
                    <div>
                        <p class="text-sm font-semibold text-red-800">Import belum berhasil</p>
                        <ul class="mt-1 space-y-1 list-disc list-inside text-sm text-red-700">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            {{-- Form utama --}}
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100">
                        <h2 class="text-sm font-semibold text-gray-900">Unggah File Excel</h2>
                        <p class="text-xs text-gray-500 mt-1">Gunakan template yang disediakan agar nama kolom sesuai dengan sistem.</p>
                    </div>

                    <form id="form-import-akun" action="{{ route('admin.users.import.store') }}"
                          method="POST" enctype="multipart/form-data" class="p-6">
                        @csrf
                        <label for="file" class="block text-sm font-medium text-gray-700 mb-2">
                            File data pegawai <span class="text-red-500">*</span>
                        </label>

                        <div id="area-upload"
                             class="relative rounded-xl border-2 border-dashed {{ $errors->has('file') ? 'border-red-300 bg-red-50/50' : 'border-gray-300 bg-gray-50' }} px-4 py-8 text-center transition-colors hover:border-[#1F3864] focus-within:border-[#1F3864] focus-within:ring-2 focus-within:ring-[#1F3864]/10">
                            <input id="file" name="file" type="file" required accept=".xlsx,.xls"
                                   class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                                   aria-describedby="keterangan-file" />
                            <div class="pointer-events-none">
                                <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-blue-50 text-[#1F3864]">
                                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0L8 8m4-4 4 4M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3" /></svg>
                                </div>
                                <p class="text-sm font-semibold text-gray-800">Klik untuk memilih atau tarik file Excel ke sini</p>
                                <p class="mt-1 text-xs text-gray-500" id="keterangan-file">Format .xlsx / .xls &bull; Maksimal 5 MB</p>
                            </div>
                        </div>
                        <p id="file-error" class="mt-2 text-xs text-red-600 hidden" role="alert"></p>

                        <div id="file-terpilih" class="hidden mt-4 items-center gap-3 rounded-lg border border-gray-200 bg-white p-3" aria-live="polite">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-green-50 text-green-700">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="5" y="3" width="14" height="18" rx="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 9h8m-8 4h8m-8 4h5" /></svg>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p id="file-nama" class="text-sm font-medium text-gray-900 truncate"></p>
                                <p id="file-ukuran" class="text-xs text-gray-500"></p>
                            </div>
                            <button id="hapus-file" type="button" class="relative z-10 rounded-md px-2 py-1 text-xs font-medium text-red-600 hover:bg-red-50" aria-label="Hapus pilihan file">Hapus</button>
                        </div>

                        <div class="rounded-lg border border-amber-200 bg-amber-50 p-3.5 mt-5">
                            <div class="flex gap-2.5">
                                <svg class="h-4 w-4 shrink-0 text-amber-700 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 11v5m0-8h.01" /></svg>
                                <p class="text-xs leading-relaxed text-amber-900"><strong>Perhatian:</strong> kolom <code class="font-mono">nip</code> dan <code class="font-mono">atasan_nip</code> harus berformat <strong>Text</strong> di Excel agar 18 digit tetap utuh. Akun yang sudah ada dapat diperbarui berdasarkan NIP/email. Isi <code class="font-mono">jabatan_id</code> berdasarkan daftar jabatan di panel kanan. Gunakan hanya file yang Anda percayai.</p>
                            </div>
                        </div>

                        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2 mt-6 pt-5 border-t border-gray-100">
                            <a href="{{ route('admin.users.index') }}"
                               class="inline-flex justify-center items-center rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">Batal</a>
                            <button id="tombol-import" type="submit"
                                    class="inline-flex justify-center items-center gap-2 rounded-lg bg-[#1F3864] px-5 py-2.5 text-sm font-medium text-white hover:bg-[#16294a] disabled:opacity-60 disabled:cursor-not-allowed">
                                <svg id="icon-import" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0L8 8m4-4 4 4M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3" /></svg>
                                <svg id="icon-loading" class="hidden animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                                <span id="teks-tombol">Import Data</span>
                            </button>
                        </div>
                    </form>
                </div>

                <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100">
                        <h2 class="text-sm font-semibold text-gray-900">Format Kolom Excel</h2>
                        <p class="text-xs text-gray-500 mt-1">Baris pertama harus berisi judul kolom berikut (huruf kecil, memakai garis bawah).</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                                <tr>
                                    <th scope="col" class="px-5 py-3 font-semibold">Kolom</th>
                                    <th scope="col" class="px-5 py-3 font-semibold">Keterangan</th>
                                    <th scope="col" class="px-5 py-3 font-semibold">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-gray-700">
                                <tr><td class="px-5 py-3 font-mono text-xs">name</td><td class="px-5 py-3">Nama lengkap pegawai</td><td class="px-5 py-3 text-xs font-medium text-red-600">Wajib</td></tr>
                                <tr><td class="px-5 py-3 font-mono text-xs">nip</td><td class="px-5 py-3">NIP 18 digit (format Text)</td><td class="px-5 py-3 text-xs font-medium text-red-600">Wajib</td></tr>
                                <tr><td class="px-5 py-3 font-mono text-xs">email</td><td class="px-5 py-3">Email pegawai</td><td class="px-5 py-3 text-xs font-medium text-red-600">Wajib</td></tr>
                                <tr><td class="px-5 py-3 font-mono text-xs">role</td><td class="px-5 py-3">staf / kepala_bagian / kepala_bps / admin</td><td class="px-5 py-3 text-xs font-medium text-red-600">Wajib</td></tr>
                                <tr><td class="px-5 py-3 font-mono text-xs font-semibold text-[#1F3864]">jabatan_id</td><td class="px-5 py-3">ID dari master jabatan; lihat daftar di sebelah kanan. Kosong untuk tidak mengubah jabatan akun lama.</td><td class="px-5 py-3 text-xs text-gray-500">Disarankan</td></tr>
                                <tr><td class="px-5 py-3 font-mono text-xs">kode_bagian</td><td class="px-5 py-3">Kode yang sudah ada di tabel bagian; kosong untuk Kepala BPS/Admin</td><td class="px-5 py-3 text-xs text-gray-500">Sesuai role</td></tr>
                                <tr><td class="px-5 py-3 font-mono text-xs">atasan_nip</td><td class="px-5 py-3">NIP atasan 18 digit (format Text)</td><td class="px-5 py-3 text-xs text-gray-500">Opsional</td></tr>
                                <tr><td class="px-5 py-3 font-mono text-xs">password</td><td class="px-5 py-3">Kosong = password default bagi akun baru; akun lama tidak berubah</td><td class="px-5 py-3 text-xs text-gray-500">Opsional</td></tr>
                                <tr><td class="px-5 py-3 font-mono text-xs">nama_jabatan</td><td class="px-5 py-3">Alternatif untuk file lama; harus sesuai master Jabatan, tidak boleh berbeda dengan jabatan_id</td><td class="px-5 py-3 text-xs text-gray-500">Opsional</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Panel petunjuk --}}
            <aside class="space-y-5">
                <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                    <div class="px-5 py-4 border-b border-gray-100">
                        <h2 class="text-sm font-semibold text-gray-900">Referensi Jabatan ID</h2>
                        <p class="text-xs text-gray-500 mt-1">Gunakan angka ID yang benar pada kolom <code class="font-mono">jabatan_id</code> Excel.</p>
                    </div>
                    @unless ($jabatanTersedia)
                        <p class="p-5 text-sm text-amber-800 bg-amber-50">Tabel Jabatan atau kolom users.jabatan_id belum tersedia. Jalankan migration yang dibutuhkan.</p>
                    @else
                        @if ($daftarJabatan->isEmpty())
                            <p class="p-5 text-sm text-gray-500">Master jabatan masih kosong. Isi jabatan terlebih dahulu.</p>
                        @else
                            <div class="max-h-64 overflow-auto">
                                <table class="w-full text-left text-sm">
                                    <thead class="sticky top-0 bg-gray-50 text-xs font-semibold text-gray-600">
                                        <tr><th class="px-5 py-3">ID</th><th class="px-5 py-3">Nama Jabatan</th></tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 text-gray-700">
                                        @foreach ($daftarJabatan as $jabatan)
                                            <tr>
                                                <td class="px-5 py-2.5 font-mono font-semibold text-[#1F3864]">{{ $jabatan->id }}</td>
                                                <td class="px-5 py-2.5">{{ $jabatan->nama_jabatan }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    @endunless
                </div>
                <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
                    <div class="px-5 py-4 border-b border-gray-100">
                        <h2 class="text-sm font-semibold text-gray-900">Cara Import</h2>
                    </div>
                    <ol class="p-5 space-y-5">
                        <li class="flex gap-3"><span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#1F3864]/10 text-[#1F3864] text-xs font-bold">1</span><div><p class="text-sm font-semibold text-gray-800">Unduh template</p><p class="text-xs text-gray-500 mt-1 leading-relaxed">Gunakan file Excel dengan header yang sudah disiapkan.</p></div></li>
                        <li class="flex gap-3"><span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#1F3864]/10 text-[#1F3864] text-xs font-bold">2</span><div><p class="text-sm font-semibold text-gray-800">Isi data pegawai</p><p class="text-xs text-gray-500 mt-1 leading-relaxed">Pastikan NIP 18 digit, jabatan_id mengacu master, role dan kode bagian sesuai.</p></div></li>
                        <li class="flex gap-3"><span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#1F3864]/10 text-[#1F3864] text-xs font-bold">3</span><div><p class="text-sm font-semibold text-gray-800">Pilih file Excel</p><p class="text-xs text-gray-500 mt-1 leading-relaxed">Unggah file .xlsx atau .xls berukuran maksimal 5 MB.</p></div></li>
                        <li class="flex gap-3"><span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#1F3864]/10 text-[#1F3864] text-xs font-bold">4</span><div><p class="text-sm font-semibold text-gray-800">Klik Import Data</p><p class="text-xs text-gray-500 mt-1 leading-relaxed">Periksa notifikasi hasil import. Bila gagal, koreksi baris yang ditunjukkan.</p></div></li>
                    </ol>
                </div>
                <div class="rounded-xl border border-blue-100 bg-blue-50 p-5">
                    <h3 class="text-sm font-semibold text-[#1F3864]">Informasi Penting</h3>
                    <p class="text-xs text-blue-900 leading-relaxed mt-2">Kepala BPS dan Admin tidak memiliki bagian. Staf dan Kepala Bagian wajib mengisi <code class="font-mono">kode_bagian</code>.</p>
                    <p class="text-xs text-blue-900 leading-relaxed mt-2">Untuk akun baru, password kosong akan dibuat sebagai <strong>password</strong>. Segera ganti password default setelah akun digunakan.</p>
                </div>
            </aside>
        </div>
    </div>

    {{-- JS hanya menambah UX. Submit tetap normal tanpa JavaScript/Alpine. --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const input = document.getElementById('file');
            const form = document.getElementById('form-import-akun');
            const area = document.getElementById('area-upload');
            const info = document.getElementById('file-terpilih');
            const nama = document.getElementById('file-nama');
            const ukuran = document.getElementById('file-ukuran');
            const hapus = document.getElementById('hapus-file');
            const error = document.getElementById('file-error');
            const tombol = document.getElementById('tombol-import');
            const teks = document.getElementById('teks-tombol');
            const icon = document.getElementById('icon-import');
            const loading = document.getElementById('icon-loading');
            const batas = 5 * 1024 * 1024;

            function refresh() {
                const file = input.files && input.files[0];
                error.classList.add('hidden');
                error.textContent = '';
                info.classList.toggle('hidden', !file);
                info.classList.toggle('flex', !!file);
                if (file) {
                    nama.textContent = file.name;
                    ukuran.textContent = (file.size / 1024 / 1024).toFixed(2) + ' MB';
                }
            }
            function invalid(message) {
                error.textContent = message;
                error.classList.remove('hidden');
            }
            input.addEventListener('change', refresh);
            hapus.addEventListener('click', function () { input.value = ''; refresh(); });
            ['dragenter', 'dragover'].forEach(function (eventName) {
                area.addEventListener(eventName, function (e) {
                    e.preventDefault();
                    area.classList.add('border-[#1F3864]', 'bg-blue-50');
                });
            });
            ['dragleave', 'drop'].forEach(function (eventName) {
                area.addEventListener(eventName, function (e) {
                    e.preventDefault();
                    area.classList.remove('border-[#1F3864]', 'bg-blue-50');
                });
            });
            area.addEventListener('drop', function (e) {
                const files = e.dataTransfer && e.dataTransfer.files;
                if (!files || !files.length) return;
                // DataTransfer dapat mengisi input file pada browser modern.
                try { input.files = files; } catch (_) { invalid('Browser tidak mendukung drag & drop. Klik area untuk memilih file.'); return; }
                refresh();
            });
            form.addEventListener('submit', function (e) {
                const file = input.files && input.files[0];
                if (!file) { e.preventDefault(); invalid('Silakan pilih file Excel terlebih dahulu.'); return; }
                if (!/\.(xlsx|xls)$/i.test(file.name)) { e.preventDefault(); invalid('File harus berformat .xlsx atau .xls.'); return; }
                if (file.size > batas) { e.preventDefault(); invalid('Ukuran file maksimal 5 MB.'); return; }
                tombol.disabled = true;
                teks.textContent = 'Mengimpor...';
                icon.classList.add('hidden');
                loading.classList.remove('hidden');
            });
        });
    </script>
</x-app-layout>
