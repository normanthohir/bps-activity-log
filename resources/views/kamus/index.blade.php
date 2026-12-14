<x-app-layout>
    <div class="max-w-6xl mx-auto px-4 py-8 space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">Kamus Kerja</h1>
                <p class="text-sm text-slate-500">
                    @if ($bolehKelola)
                        Referensi judul pekerjaan yang bisa dipilih saat memberi tugas. Nama wajib; Input, Proses,
                        Output opsional.
                    @else
                        Referensi judul pekerjaan yang digunakan dalam pemberian tugas. Halaman ini hanya untuk
                        dilihat.
                    @endif
                </p>
            </div>
        </div>

        {{-- Form tambah & import: hanya untuk Admin dan Ketua Tim (mode ketua) --}}
        @if ($bolehKelola)
            <div class="grid lg:grid-cols-2 gap-4">
                <form method="POST" action="{{ route('kamus.store') }}" x-data="{ loading: false }"
                    x-on:submit="loading = true" class="bg-white rounded-xl p-5 border space-y-3">
                    @csrf
                    <h2 class="font-semibold text-blue-900">Tambah Kamus Kerja</h2>
                    <div><label class="block text-sm font-medium mb-1">Nama pekerjaan *</label><input name="nama"
                            required maxlength="255" value="{{ old('nama') }}"
                            class="w-full rounded-lg border-slate-300"
                            placeholder="Contoh: Validasi data hasil survei"></div>
                    @if (!auth()->user()->isAdmin())
                        <div><label class="block text-sm font-medium mb-1">Tim pemilik *</label><select
                                name="bagian_id" required class="w-full rounded-lg border-slate-300">
                                <option value="">Pilih tim</option>
                                @foreach ($timPilihan as $t)
                                    <option value="{{ $t->id }}" @selected(old('bagian_id') == $t->id)>
                                        {{ $t->kode_bagian }} — {{ $t->nama_bagian }}</option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <div class="rounded-lg bg-blue-50 px-3 py-2 text-xs text-blue-900">Entri Admin adalah Kamus
                            Kerja kantor, dapat dipakai seluruh tim.</div>
                    @endif
                    <div><label class="block text-sm mb-1">Input (opsional)</label>
                        <textarea name="input" rows="2" class="w-full rounded-lg border-slate-300">{{ old('input') }}</textarea>
                    </div>
                    <div><label class="block text-sm mb-1">Proses (opsional)</label>
                        <textarea name="proses" rows="2" class="w-full rounded-lg border-slate-300">{{ old('proses') }}</textarea>
                    </div>
                    <div><label class="block text-sm mb-1">Output (opsional)</label>
                        <textarea name="output" rows="2" class="w-full rounded-lg border-slate-300">{{ old('output') }}</textarea>
                    </div>

                    <x-submit-button type="submit" onclick="submit()">
                        Tambah Kamus
                    </x-submit-button>
                </form>

                <form method="POST" enctype="multipart/form-data" action="{{ route('kamus.import-excel') }}"
                    class="bg-white rounded-xl p-5 border space-y-3" x-data="{ loading: false }"
                    x-on:submit="loading = true">
                    @csrf
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-semibold text-blue-900">Import Excel – Kamus Kerja</h2><a
                            class="px-3 py-2 border border-blue-800 text-blue-800 rounded-lg text-sm"
                            href="{{ route('kamus.template-excel') }}">↓ Unduh Template Excel</a>
                    </div>
                    <p class="text-xs text-slate-500">Pada sheet “Kamus Kerja”, hanya nama yang wajib. Input, Proses,
                        Output boleh kosong. File maks. 5 MB.</p>
                    @if (!auth()->user()->isAdmin())
                        <div><label class="block text-sm font-medium mb-1">Tim pemilik hasil impor *</label><select
                                name="bagian_id" required class="w-full rounded-lg border-slate-300">
                                <option value="">Pilih tim</option>
                                @foreach ($timPilihan as $t)
                                    <option value="{{ $t->id }}" @selected(old('bagian_id') == $t->id)>
                                        {{ $t->kode_bagian }} — {{ $t->nama_bagian }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <input type="file" name="file_excel" accept=".xlsx" required class="block text-sm w-full">

                    <x-submit-button type="submit" onclick="submit()">
                        Import Excel
                    </x-submit-button>
                    <p class="text-xs text-slate-500">Impor tambah-data saja. Bila ada duplikat/kesalahan, seluruh
                        file ditolak.</p>
                </form>
            </div>
        @endif

        {{-- Daftar Kamus Kerja --}}
        @if ($kamus->count())
            <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">

                {{-- Header Desktop --}}
                <div
                    class="hidden grid-cols-12 gap-4 border-b border-gray-200 bg-gray-50 px-5 py-3 text-xs font-semibold uppercase tracking-wide text-gray-500 sm:grid">
                    <div class="col-span-5">Nama Pekerjaan</div>
                    <div class="col-span-3">Lingkup</div>
                    <div class="col-span-3">Tahapan</div>
                    <div class="col-span-1 text-right">{{ $bolehKelola ? 'Aksi' : '' }}</div>
                </div>

                <div class="divide-y divide-gray-100">
                    @foreach ($kamus as $k)
                        @php
                            $bolehMengelola =
                                $bolehKelola &&
                                (auth()->user()->isAdmin() ||
                                    ($k->bagian_id &&
                                        auth()->user()->memimpinTim($k->bagian_id) &&
                                        (int) $k->dibuat_oleh === (int) auth()->id()));

                            $tahapan = collect([
                                'Input' => $k->input,
                                'Proses' => $k->proses,
                                'Output' => $k->output,
                            ])->filter(fn($nilai) => (bool) $nilai);
                        @endphp

                        <div class="px-4 py-3 transition-colors hover:bg-gray-50 sm:px-5">
                            {{-- Desktop --}}
                            <div class="hidden grid-cols-12 items-center gap-4 sm:grid">

                                <div class="col-span-5 min-w-0">
                                    <p class="break-words text-sm font-medium leading-5 text-gray-800">
                                        {{ $k->nama }}
                                    </p>
                                </div>

                                <div class="col-span-3 min-w-0">
                                    <p class="break-words text-sm text-gray-600">
                                        {{ $k->bagian ? $k->bagian->kode_bagian . ' — ' . $k->bagian->nama_bagian : 'Kantor' }}
                                    </p>
                                </div>

                                <div class="col-span-3">
                                    <div class="flex flex-wrap gap-1.5">
                                        @forelse ($tahapan as $namaTahapan => $nilai)
                                            <span
                                                class="inline-flex rounded-md bg-blue-50 px-2 py-1 text-xs font-medium text-[#1F3864]">
                                                {{ $namaTahapan }}
                                            </span>
                                        @empty
                                            <span class="text-xs text-gray-400">Hanya nama</span>
                                        @endforelse
                                    </div>
                                </div>

                                <div class="col-span-1 flex justify-end">
                                    @if ($bolehMengelola)
                                        <div class="flex items-center gap-1">
                                            <x-action-icon type="edit" :href="route('kamus.edit', $k)" :label="'Edit pekerjaan ' . $k->nama" />

                                            <x-action-icon type="delete" :action="route('kamus.destroy', $k)" :label="'Hapus pekerjaan ' . $k->nama"
                                                :confirm="'Hapus pekerjaan ' .
                                                    $k->nama .
                                                    '? Tindakan ini tidak bisa dibatalkan.'" />
                                        </div>
                                    @elseif ($bolehKelola)
                                        <span class="text-xs text-gray-300">—</span>
                                    @endif
                                </div>
                            </div>

                            {{-- Mobile --}}
                            <div class="sm:hidden">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <p class="break-words text-sm font-semibold leading-5 text-gray-800">
                                            {{ $k->nama }}
                                        </p>

                                        <p class="mt-1 break-words text-xs leading-4 text-gray-500">
                                            {{ $k->bagian ? $k->bagian->kode_bagian . ' — ' . $k->bagian->nama_bagian : 'Kantor' }}
                                        </p>
                                    </div>

                                    @if ($bolehMengelola)
                                        <div class="shrink-0">
                                            <x-dropdown-action>
                                                <div class="min-w-44 py-1">
                                                    <a href="{{ route('kamus.edit', $k) }}"
                                                        class="flex items-center gap-2.5 px-3.5 py-2.5 text-sm text-gray-700 hover:bg-blue-50 hover:text-[#1F3864]">
                                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4"
                                                            fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                            stroke-width="1.8">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                d="m16.862 4.487 2.651 2.651M8 16l3.5-.5L19.5 7.5a1.875 1.875 0 0 0-2.651-2.651l-8 8L8 16Z" />
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                d="M19 13v5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h5" />
                                                        </svg>
                                                        Edit pekerjaan
                                                    </a>

                                                    <form method="POST" action="{{ route('kamus.destroy', $k) }}">
                                                        @csrf
                                                        @method('DELETE')

                                                        <button type="submit"
                                                            data-confirm="Hapus pekerjaan {{ $k->nama }}? Tindakan ini tidak bisa dibatalkan."
                                                            class="flex w-full items-center gap-2.5 px-3.5 py-2.5 text-left text-sm text-red-600 hover:bg-red-50">
                                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4"
                                                                fill="none" viewBox="0 0 24 24"
                                                                stroke="currentColor" stroke-width="1.8">
                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    d="M6 7h12M9 7V4h6v3m-8 0 1 13h8l1-13M10 11v5m4-5v5" />
                                                            </svg>
                                                            Hapus pekerjaan
                                                        </button>
                                                    </form>
                                                </div>
                                            </x-dropdown-action>
                                        </div>
                                    @endif
                                </div>

                                <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
                                    @forelse ($tahapan as $namaTahapan => $nilai)
                                        <span
                                            class="inline-flex rounded-md bg-blue-50 px-2 py-1 text-xs font-medium text-[#1F3864]">
                                            {{ $namaTahapan }}
                                        </span>
                                    @empty
                                        <span class="text-xs text-gray-400">Hanya nama</span>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Pagination --}}
            @if ($kamus->hasPages())
                <div class="mt-4">
                    {{ $kamus->withQueryString()->links() }}
                </div>
            @endif
        @else
            <div class="rounded-xl border border-gray-200 bg-white px-4 py-10 text-center">
                <p class="text-sm font-semibold text-gray-800">
                    {{ request()->filled('cari') ? 'Pekerjaan tidak ditemukan' : 'Belum ada entri Kamus Kerja' }}
                </p>

                <p class="mt-1 text-sm text-gray-500">
                    {{ request()->filled('cari') ? 'Coba gunakan kata kunci lain.' : 'Daftar pekerjaan akan muncul di sini.' }}
                </p>

                @if (request()->filled('cari'))
                    <a href="{{ url()->current() }}"
                        class="mt-3 inline-flex rounded-lg bg-[#1F3864] px-3 py-2 text-sm font-medium text-white hover:bg-[#16294a]">
                        Reset pencarian
                    </a>
                @endif
            </div>
        @endif
    </div>
</x-app-layout>