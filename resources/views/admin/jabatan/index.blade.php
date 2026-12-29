{{-- resources/views/admin/jabatan/index.blade.php --}}
@php
    $adaFilter = collect(['search', 'status'])->contains(fn($k) => request()->filled($k));

    $ikon = [
        'jabatan' =>
            'M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 00.75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 00-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0112 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 01-.673-.38m0 0A2.18 2.18 0 013 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 013.413-.387m7.5 0V5.25A2.25 2.25 0 0013.5 3h-3a2.25 2.25 0 00-2.25 2.25v.894m7.5 0a48.667 48.667 0 00-7.5 0M12 12.75h.008v.008H12v-.008z',
        'pegawai' =>
            'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z',
        'terpakai' => 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'peringatan' => 'M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z',
    ];

    $isPaginator = $jabatan instanceof \Illuminate\Pagination\AbstractPaginator;
    $koleksiAsli = $isPaginator ? $jabatan->getCollection() : collect($jabatan);

    $kartu = [
        [
            'label' => 'Total jabatan',
            'nilai' => $ringkasan['total'] ?? ($isPaginator ? $jabatan->total() : $koleksiAsli->count()),
            'warna' => 'blue',
            'ikon' => $ikon['jabatan'],
            'url' => route('admin.jabatan.index'),
        ],
        [
            'label' => 'Pegawai berjabatan',
            'nilai' => $ringkasan['pegawai'] ?? $koleksiAsli->sum('pegawai_count'),
            'warna' => 'green',
            'ikon' => $ikon['pegawai'],
            'url' => route('admin.jabatan.index', ['status' => 'digunakan']),
        ],
        [
            'label' => 'Jabatan digunakan',
            'nilai' => $ringkasan['digunakan'] ?? $koleksiAsli->where('pegawai_count', '>', 0)->count(),
            'warna' => 'indigo',
            'ikon' => $ikon['terpakai'],
            'url' => route('admin.jabatan.index', ['status' => 'digunakan']),
        ],
        [
            'label' => 'Belum digunakan',
            'nilai' => $ringkasan['belum_digunakan'] ?? $koleksiAsli->where('pegawai_count', 0)->count(),
            'warna' => 'amber',
            'ikon' => $ikon['peringatan'],
            'soroti' => true,
            'url' => route('admin.jabatan.index', ['status' => 'belum']),
        ],
    ];

    $filter = [
        [
            'name' => 'status',
            'semua' => 'Semua status',
            'opsi' => [
                'digunakan' => 'Digunakan',
                'belum' => 'Belum digunakan',
            ],
        ],
    ];

    // Tetap berfungsi walau controller belum memfilter query search/status
    $daftarJabatan = $koleksiAsli;
    if (!$isPaginator) {
        if (request()->filled('search')) {
            $kataKunci = mb_strtolower(trim((string) request('search')));
            $daftarJabatan = $daftarJabatan->filter(
                fn($item) => str_contains(mb_strtolower($item->nama_jabatan), $kataKunci),
            );
        }
        if (request('status') === 'digunakan') {
            $daftarJabatan = $daftarJabatan->filter(fn($item) => $item->pegawai_count > 0);
        } elseif (request('status') === 'belum') {
            $daftarJabatan = $daftarJabatan->filter(fn($item) => (int) $item->pegawai_count === 0);
        }
    }
    $daftarJabatan = $daftarJabatan->values();

    $jumlahTampil = $isPaginator ? $jabatan->total() : $daftarJabatan->count();
    $nomorAwal = $isPaginator ? $jabatan->firstItem() ?? 1 : 1;
@endphp

<x-app-layout>
    <div class="mx-auto max-w-5xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">

        @include('admin.partials.header-halaman', [
            'judul' => 'Kelola Jabatan',
            'deskripsi' => 'Daftar jabatan dan jumlah pegawai pada tiap jabatan.',
            'tombol' => 'Tambah Jabatan',
            'href' => route('admin.jabatan.create'),
        ])

        @if ($errors->any())
            <div role="alert"
                class="animate-in mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @include('admin.partials.kartu-ringkasan', ['kartu' => $kartu])

        @include('admin.partials.bar-filter', [
            'aksi' => route('admin.jabatan.index'),
            'cari' => 'Cari nama jabatan...',
            'filter' => $filter,
            'adaFilter' => $adaFilter,
        ])

        <div class="animate-in rounded-2xl border border-gray-200 bg-white" style="animation-delay: .28s">
            @if ($daftarJabatan->isEmpty())
                <div class="px-4 py-16 text-center">
                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-gray-50 text-gray-300">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $ikon['jabatan'] }}" />
                        </svg>
                    </span>
                    <p class="mt-3 text-sm font-medium text-gray-900">
                        {{ $adaFilter ? 'Tidak ada jabatan yang cocok' : 'Belum ada jabatan' }}
                    </p>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ $adaFilter ? 'Coba ubah kata kunci atau filter yang dipakai.' : 'Tambahkan jabatan pertama untuk mulai mengatur jabatan pegawai.' }}
                    </p>
                    @if ($adaFilter)
                        <a href="{{ route('admin.jabatan.index') }}"
                            class="mt-4 inline-block text-sm font-medium text-[#1F3864] hover:underline">
                            Reset filter
                        </a>
                    @else
                        <a href="{{ route('admin.jabatan.create') }}"
                            class="mt-4 inline-flex items-center gap-1.5 rounded-lg bg-[#1F3864] px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-[#16294a]">
                            + Tambah Jabatan
                        </a>
                    @endif
                </div>
            @else
                {{-- Jumlah hasil + judul kolom (kolom hanya di layar md ke atas) --}}
                <div
                    class="flex items-center justify-between border-b border-gray-100 bg-gray-50/70 px-4 py-2 text-xs text-gray-500">
                    <span><span class="font-semibold tabular-nums text-gray-700">{{ $jumlahTampil }}</span>
                        jabatan</span>
                    <span
                        class="hidden items-center gap-4 text-[11px] font-semibold uppercase tracking-wide text-gray-400 md:flex">
                        <span class="w-32 text-center">Pegawai</span>
                        <span class="w-36">Status</span>
                        <span class="w-10">Aksi</span>
                    </span>
                </div>

                <ul class="divide-y divide-gray-100">
                    @foreach ($daftarJabatan as $i => $item)
                        <li class="animate-in group flex flex-wrap items-center gap-x-4 gap-y-2.5 px-4 py-3.5 transition-colors hover:bg-blue-50/40 md:flex-nowrap motion-reduce:transition-none"
                            style="animation-delay: {{ 0.32 + min($i, 10) * 0.035 }}s">

                            {{-- Nama Jabatan --}}
                            <div class="order-1 flex min-w-0 flex-1 items-center gap-3 md:order-none">
                                <span
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#DCE6F1] text-[#1F3864] transition-transform duration-200 group-hover:scale-105 motion-reduce:transition-none">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                        stroke-width="1.7">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="{{ $ikon['jabatan'] }}" />
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-gray-900">
                                        {{ $item->nama_jabatan }}
                                    </p>
                                    <p class="truncate font-mono text-[11px] text-gray-400">
                                        #{{ $nomorAwal + $i }}
                                    </p>
                                </div>
                            </div>

                            {{-- Badge: satu baris di mobile, kolom di layar md ke atas --}}
                            <div class="order-3 flex w-full flex-wrap items-center gap-2 md:order-none md:contents">
                                <span
                                    class="inline-flex w-fit items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium tabular-nums text-gray-700 ring-1 ring-inset ring-gray-500/20 md:w-32 md:justify-center">
                                    <svg class="h-3.5 w-3.5 text-gray-400" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="{{ $ikon['pegawai'] }}" />
                                    </svg>
                                    {{ $item->pegawai_count }} pegawai
                                </span>

                                @if ($item->pegawai_count > 0)
                                    <span
                                        class="inline-flex w-fit items-center gap-1.5 rounded-full bg-green-50 px-2 py-0.5 text-[11px] font-medium text-green-700 md:w-36">
                                        <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>Digunakan
                                    </span>
                                @else
                                    <span
                                        class="inline-flex w-fit items-center gap-1.5 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700 md:w-36">
                                        <span class="relative flex h-1.5 w-1.5">
                                            <span
                                                class="absolute inline-flex h-full w-full animate-ping rounded-full bg-amber-400 opacity-75 motion-reduce:animate-none"></span>
                                            <span
                                                class="relative inline-flex h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                        </span>
                                        Belum digunakan
                                    </span>
                                @endif
                            </div>

                            {{-- Aksi --}}

                            {{-- Aksi Responsif --}}
                            <div class="order-2 ml-auto flex shrink-0 items-center justify-end md:order-none">

                                {{-- DESKTOP / LAPTOP: Ikon aksi tampil langsung --}}
                                <div class="hidden items-center gap-1.5 md:flex">

                                    {{-- Edit Jabatan --}}
                                    <x-action-icon type="edit" :href="route('admin.jabatan.edit', $item)" :label="'Edit jabatan ' . $item->nama_jabatan" />

                                    {{-- Hapus Jabatan --}}
                                    <x-action-icon type="delete" :action="route('admin.jabatan.destroy', $item)" :label="'Hapus jabatan ' . $item->nama_jabatan" :confirm="'Hapus jabatan ' .
                                        $item->nama_jabatan .
                                        '? Tindakan ini tidak bisa dibatalkan.'"
                                        :disabled="$item->pegawai_count > 0" />

                                </div>

                                {{-- MOBILE: Aksi dimasukkan ke dropdown --}}
                                <div class="md:hidden">
                                    <x-dropdown-action>
                                        <div class="min-w-44 py-1">

                                            {{-- Edit Jabatan --}}
                                            <a href="{{ route('admin.jabatan.edit', $item) }}"
                                                class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm text-gray-700 transition-colors hover:bg-blue-50 hover:text-[#1F3864]">
                                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none"
                                                    stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                                    stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M12 20h9" />
                                                    <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z" />
                                                </svg>

                                                <span>Edit jabatan</span>
                                            </a>

                                            {{-- Hapus Jabatan --}}
                                            @if ($item->pegawai_count > 0)
                                                <div title="Jabatan masih digunakan oleh pegawai" aria-disabled="true"
                                                    class="flex w-full cursor-not-allowed items-center gap-3 px-4 py-2.5 text-sm text-gray-400">
                                                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none"
                                                        stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                                                        stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M3 6h18" />
                                                        <path d="M8 6V4h8v2" />
                                                        <path d="m19 6-1 14H6L5 6" />
                                                        <path d="M10 11v5M14 11v5" />
                                                    </svg>

                                                    <span>Hapus jabatan</span>
                                                </div>
                                            @else
                                                <form method="POST"
                                                    action="{{ route('admin.jabatan.destroy', $item) }}">
                                                    @csrf
                                                    @method('DELETE')

                                                    <button type="submit"
                                                        data-confirm="Hapus jabatan {{ $item->nama_jabatan }}? Tindakan ini tidak bisa dibatalkan."
                                                        class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm text-red-600 transition-colors hover:bg-red-50">
                                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none"
                                                            stroke="currentColor" stroke-width="1.8"
                                                            stroke-linecap="round" stroke-linejoin="round"
                                                            aria-hidden="true">
                                                            <path d="M3 6h18" />
                                                            <path d="M8 6V4h8v2" />
                                                            <path d="m19 6-1 14H6L5 6" />
                                                            <path d="M10 11v5M14 11v5" />
                                                        </svg>

                                                        <span>Hapus jabatan</span>
                                                    </button>
                                                </form>
                                            @endif

                                        </div>
                                    </x-dropdown-action>
                                </div>

                            </div>

                        </li>
                    @endforeach
                </ul>

                @if ($isPaginator && $jabatan->hasPages())
                    <div class="border-t border-gray-100 px-4 py-3">{{ $jabatan->links() }}</div>
                @endif
            @endif
        </div>
    </div>
</x-app-layout>
