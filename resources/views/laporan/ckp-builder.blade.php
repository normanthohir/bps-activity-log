{{-- resources/views/laporan/ckp-builder.blade.php --}}
<x-app-layout>
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-6 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-gray-900">CKP Builder</h1>
                <p class="mt-1 text-sm text-gray-500">Pilih laporan yang telah disetujui, sesuaikan rincian CKP, lalu
                    simpan sebagai arsip Excel.</p>
            </div>
            <div class="rounded-lg border border-gray-200 bg-white px-4 py-3 text-sm">
                <div class="font-semibold text-[#1F3864]">{{ $pegawai->name }}</div>
                <div class="text-xs text-gray-500">NIP {{ $pegawai->nip ?: '-' }}</div>
                <div class="text-xs text-gray-500">{{ $pegawai->jabatan?->nama_jabatan ?? '-' }}</div>
            </div>
        </div>

        @if (session('success'))
            <div role="status"
                class="mb-5 border border-green-200 bg-green-50 rounded-lg px-4 py-3 text-sm text-green-800">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="mb-5 border border-red-200 bg-red-50 rounded-lg px-4 py-3 text-sm text-red-700">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="mb-5 border border-red-200 bg-red-50 rounded-lg px-4 py-3 text-sm text-red-700">
                <p class="font-semibold mb-1">CKP belum berhasil disimpan</p>
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @unless ($pegawai->ttd_path)
            <div class="mb-5 border border-amber-200 bg-amber-50 rounded-lg px-4 py-3 text-sm text-amber-800">
                Anda belum mengunggah tanda tangan, jadi kolom tanda tangan di CKP akan kosong.
                <a href="{{ route('profile.edit') }}#ttd" class="font-medium underline">Unggah di halaman profil</a>
            </div>
        @endunless

        <section class="rounded-xl border border-gray-200 bg-white overflow-hidden mb-5">
            <div class="p-5 sm:p-6 border-b border-gray-100">
                <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                    <div>
                        <h2 class="text-sm font-semibold text-gray-900">1. Pilih periode laporan</h2>
                        <p class="mt-1 text-xs text-gray-500">Hanya laporan milik Anda dengan status Disetujui yang
                            ditampilkan.</p>
                    </div>
                    <form method="GET" action="{{ route('laporan.ckp.form') }}" class="flex items-end gap-2">
                        <div>
                            <label for="periode-filter" class="block text-xs font-medium text-gray-600 mb-1">Bulan
                                CKP</label>
                            <input id="periode-filter" type="month" name="periode" value="{{ $periode }}"
                                min="2000-01" max="2099-12" required
                                class="w-44 rounded-lg border-gray-300 text-sm focus:border-[#1F3864] focus:ring-[#1F3864]/20">
                        </div>
                        <button type="submit"
                            class="rounded-lg bg-[#1F3864] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#16294a]">Tampilkan</button>
                    </form>
                </div>
            </div>
            <div class="px-5 py-4 bg-slate-50 flex flex-wrap justify-between items-center gap-2 text-sm">
                <span class="text-gray-600">Laporan disetujui tersedia: <strong
                        class="text-[#1F3864]">{{ $laporan->count() }}</strong></span>
                <span class="text-gray-500">Arsip baru dibuat untuk setiap penyimpanan; arsip lama tidak ditimpa.</span>
            </div>
        </section>

        <form method="POST" action="{{ route('laporan.ckp.store') }}" id="ckpBuilderForm">
            @csrf
            <input type="hidden" name="periode" value="{{ $periode }}">
            <section class="rounded-xl border border-gray-200 bg-white overflow-hidden mb-5">
                <div class="p-5 sm:p-6 border-b border-gray-100 flex flex-wrap gap-3 items-center justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-gray-900">2. Pilih dan lengkapi kegiatan CKP</h2>
                        <p class="text-xs text-gray-500 mt-1">Satuan dan tim diisi per kegiatan. Target/realisasi awal
                            1, silakan ubah sesuai data yang sebenarnya.</p>
                    </div>
                    <div class="flex gap-4 items-center">
                        <label class="inline-flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                            <input id="selectAllCkp" type="checkbox"
                                class="rounded border-gray-300 text-[#1F3864] focus:ring-[#1F3864]/20">
                            Pilih semua
                        </label>
                        <span id="selectedCount"
                            class="rounded-lg bg-blue-50 px-3 py-1.5 text-xs font-semibold text-[#1F3864]">0
                            dipilih</span>
                    </div>
                </div>

                @forelse ($laporan as $index => $item)
                    @php
                        $defaultUraian = $item->tugas?->judul
                            ? $item->tugas->judul . ' — ' . $item->uraian
                            : $item->uraian;
                    @endphp
                    <div class="laporan-card border-b last:border-b-0 border-gray-100 p-5 sm:px-6 transition-colors"
                        data-card>
                        <div class="flex gap-3 items-start mb-4">
                            <input type="checkbox"
                                class="ckp-select mt-1 rounded border-gray-300 text-[#1F3864] focus:ring-[#1F3864]/20"
                                name="items[{{ $index }}][selected]" value="1"
                                @checked(old('items.' . $index . '.selected') == '1')>
                            <input type="hidden" name="items[{{ $index }}][laporan_id]"
                                value="{{ $item->id }}">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span
                                        class="font-semibold text-sm text-gray-900">{{ $item->tanggal->translatedFormat('d F Y') }}</span>
                                    <span
                                        class="rounded-full bg-green-50 border border-green-200 px-2 py-0.5 text-xs text-green-700">Disetujui</span>
                                    @if ($item->tugas)
                                        <span class="text-xs text-gray-500">Tugas: {{ $item->tugas->judul }}</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-sm text-gray-700">{{ $item->uraian }}</p>
                                @if ($item->output)
                                    <p class="mt-1 text-xs text-gray-500">Output: {{ $item->output }}</p>
                                @endif
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            <div class="sm:col-span-2 lg:col-span-4">
                                <label class="block text-xs font-medium text-gray-600 mb-1">Uraian kegiatan dalam CKP
                                    <span class="text-red-600">*</span></label>
                                <input name="items[{{ $index }}][uraian]" type="text" maxlength="1500"
                                    value="{{ old('items.' . $index . '.uraian', $defaultUraian) }}"
                                    class="w-full rounded-lg border-gray-300 text-sm focus:border-[#1F3864] focus:ring-[#1F3864]/20">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Jenis CKP <span
                                        class="text-red-600">*</span></label>
                                <select name="items[{{ $index }}][jenis]"
                                    class="w-full rounded-lg border-gray-300 text-sm focus:border-[#1F3864] focus:ring-[#1F3864]/20">
                                    <option value="UTAMA" @selected(old('items.' . $index . '.jenis', 'UTAMA') === 'UTAMA')>Utama</option>
                                    <option value="TAMBAHAN" @selected(old('items.' . $index . '.jenis') === 'TAMBAHAN')>Tambahan</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Satuan <span
                                        class="text-red-600">*</span></label>
                                <input name="items[{{ $index }}][satuan]" type="text" list="satuanCkp"
                                    maxlength="100" value="{{ old('items.' . $index . '.satuan', 'Kegiatan') }}"
                                    placeholder="Contoh: Dokumen"
                                    class="w-full rounded-lg border-gray-300 text-sm focus:border-[#1F3864] focus:ring-[#1F3864]/20">
                            </div>
                            <div class="sm:col-span-2 lg:col-span-2">
                                <label class="block text-xs font-medium text-gray-600 mb-1">Tim (opsional)</label>
                                <input name="items[{{ $index }}][tim]" type="text" maxlength="255"
                                    value="{{ old('items.' . $index . '.tim') }}"
                                    placeholder="Contoh: Tim Statistik Produksi"
                                    class="w-full rounded-lg border-gray-300 text-sm focus:border-[#1F3864] focus:ring-[#1F3864]/20">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Target <span
                                        class="text-red-600">*</span></label>
                                <input name="items[{{ $index }}][target]" type="number" step="0.01"
                                    min="0" max="9999999999"
                                    value="{{ old('items.' . $index . '.target', 1) }}"
                                    class="w-full rounded-lg border-gray-300 text-sm focus:border-[#1F3864] focus:ring-[#1F3864]/20">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Realisasi <span
                                        class="text-red-600">*</span></label>
                                <input name="items[{{ $index }}][realisasi]" type="number" step="0.01"
                                    min="0" max="9999999999"
                                    value="{{ old('items.' . $index . '.realisasi', 1) }}"
                                    class="w-full rounded-lg border-gray-300 text-sm focus:border-[#1F3864] focus:ring-[#1F3864]/20">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Angka Kredit
                                    (opsional)
                                </label>
                                <input name="items[{{ $index }}][angka_kredit]" type="number" step="0.001"
                                    min="0" value="{{ old('items.' . $index . '.angka_kredit') }}"
                                    class="w-full rounded-lg border-gray-300 text-sm focus:border-[#1F3864] focus:ring-[#1F3864]/20">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-600 mb-1">Tingkat Kualitas %
                                    (opsional)</label>
                                <input name="items[{{ $index }}][kualitas]" type="number" step="0.01"
                                    min="0" max="100" value="{{ old('items.' . $index . '.kualitas') }}"
                                    class="w-full rounded-lg border-gray-300 text-sm focus:border-[#1F3864] focus:ring-[#1F3864]/20">
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="px-6 py-12 text-center">
                        <p class="text-gray-700 text-sm font-semibold">Tidak ada laporan yang sudah disetujui pada
                            periode ini.</p>
                        <p class="text-gray-500 text-xs mt-2">Pastikan laporan harian telah disetujui, atau pilih bulan
                            lain.</p>
                    </div>
                @endforelse

                <datalist id="satuanCkp">
                    <option value="Kegiatan"></option>
                    <option value="Dokumen"></option>
                    <option value="Laporan"></option>
                    <option value="Publikasi"></option>
                    <option value="Data"></option>
                    <option value="Responden"></option>
                    <option value="Rumah Tangga"></option>
                    <option value="Perusahaan"></option>
                    <option value="Persen"></option>
                </datalist>
                <div
                    class="p-5 sm:p-6 bg-slate-50 border-t border-gray-100 flex flex-wrap justify-between items-center gap-3">
                    <div class="text-xs text-gray-600 max-w-xl">
                        File akan <strong>disimpan privat di server</strong> dan kegiatan dicatat sebagai snapshot di
                        database.
                        Jumlah baris Excel menyesuaikan otomatis berdasarkan kegiatan terpilih.
                    </div>


                    <x-submit-button type="submit" id="btnSimpanCkp" loading="loadingCkp" :disabled="$laporan->isEmpty()">
                        Simpan &amp; Arsipkan XLSX
                    </x-submit-button>

                </div>
            </section>
        </form>

        <section class="rounded-xl border border-gray-200 bg-white overflow-hidden" id="arsip">
            <div class="p-5 sm:p-6 border-b border-gray-100">
                <h2 class="text-sm font-semibold text-gray-900">3. Arsip CKP saya</h2>
                <p class="mt-1 text-xs text-gray-500">Arsip CKP dapat diunduh atau dihapus. Menghapus arsip tidak
                    menghapus laporan harian asli.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 border-b border-gray-200 text-xs uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="text-left px-5 py-3">Disimpan</th>
                            <th class="text-left px-5 py-3">Periode</th>
                            <th class="text-left px-5 py-3">File</th>
                            <th class="text-center px-5 py-3">Kegiatan</th>
                            <th class="text-right px-5 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($arsip as $item)
                            <tr>
                                <td class="px-5 py-3 whitespace-nowrap text-gray-500">
                                    {{ $item->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-5 py-3 text-gray-700">{{ $item->periode }}</td>
                                <td class="px-5 py-3 max-w-xs break-words text-gray-800">{{ $item->nama_file }}</td>
                                <td class="px-5 py-3 text-center">{{ $item->jumlah_kegiatan }}</td>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-2">
                                        <x-action-icon type="download" :href="route('laporan.ckp.download', $item)" label="Unduh XLSX" />

                                        <x-action-icon type="delete" :action="route('laporan.ckp.destroy', $item)" label="Hapus arsip CKP"
                                            confirm="Yakin ingin menghapus arsip CKP ini? File Excel dan rincian CKP akan dihapus permanen. Laporan harian asli tidak akan terhapus." />
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center px-5 py-10 text-gray-500">Belum ada arsip.
                                    Simpan CKP pertama Anda di atas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($arsip->hasPages())
                <div class="px-5 py-4 border-t border-gray-100">{{ $arsip->links() }}</div>
            @endif
        </section>
    </div>

    {{-- Modal peringatan: belum ada kegiatan dipilih --}}
    <div id="ckpAlertModal" class="fixed inset-0 z-50 hidden items-center justify-center px-4" role="dialog"
        aria-modal="true" aria-labelledby="ckpAlertTitle" aria-describedby="ckpAlertDesc">
        <div class="absolute inset-0 bg-gray-900/50 backdrop-blur-sm" data-modal-close></div>
        <div id="ckpAlertPanel"
            class="relative w-full max-w-sm rounded-xl bg-white p-6 shadow-xl text-center transform transition duration-150 ease-out scale-95 opacity-0">
            <div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-amber-100">
                <svg class="h-6 w-6 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                    stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                </svg>
            </div>
            <h3 id="ckpAlertTitle" class="text-base font-semibold text-gray-900">Belum ada kegiatan dipilih</h3>
            <p id="ckpAlertDesc" class="mt-2 text-sm text-gray-600">Pilih minimal satu laporan untuk dimasukkan ke
                CKP.
            </p>
            <button type="button" id="ckpAlertOk" data-modal-close
                class="mt-5 w-full rounded-lg bg-[#1F3864] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#16294a] focus:outline-none focus:ring-2 focus:ring-[#1F3864]/40">
                Oke
            </button>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const boxes = [...document.querySelectorAll('.ckp-select')];
            const all = document.getElementById('selectAllCkp');
            const count = document.getElementById('selectedCount');
            const form = document.getElementById('ckpBuilderForm');
            const submitBtn = document.getElementById('btnSimpanCkp');

            const modal = document.getElementById('ckpAlertModal');
            const panel = document.getElementById('ckpAlertPanel');
            const okBtn = document.getElementById('ckpAlertOk');

            function refresh() {
                const chosen = boxes.filter(box => box.checked).length;
                count.textContent = chosen + ' dipilih';
                all.checked = boxes.length > 0 && chosen === boxes.length;
                all.indeterminate = chosen > 0 && chosen < boxes.length;
                boxes.forEach(box => box.closest('[data-card]').classList.toggle('bg-blue-50/40', box.checked));
            }

            function openModal() {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                requestAnimationFrame(() => {
                    panel.classList.remove('scale-95', 'opacity-0');
                    panel.classList.add('scale-100', 'opacity-100');
                });
                okBtn.focus();
            }

            function closeModal() {
                panel.classList.add('scale-95', 'opacity-0');
                panel.classList.remove('scale-100', 'opacity-100');
                setTimeout(() => {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                    // kembalikan fokus ke area kegiatan agar user langsung mencentang
                    (boxes[0] || submitBtn)?.focus();
                    boxes[0]?.closest('[data-card]')?.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                }, 150);
            }

            modal.querySelectorAll('[data-modal-close]').forEach(el => el.addEventListener('click', closeModal));
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
            });

            boxes.forEach(box => box.addEventListener('change', refresh));
            all.addEventListener('change', () => {
                boxes.forEach(box => box.checked = all.checked);
                refresh();
            });

            // Validasi di fase CAPTURE: berjalan sebelum handler loading milik tombol/komponen,
            // jadi tombol tidak sempat masuk state loading.
            function guard(event) {
                if (boxes.some(box => box.checked)) return;
                event.preventDefault();
                event.stopImmediatePropagation();
                openModal();
            }

            submitBtn?.addEventListener('click', guard, true);
            form.addEventListener('submit', guard, true);

            refresh();
        });
    </script>
</x-app-layout>
