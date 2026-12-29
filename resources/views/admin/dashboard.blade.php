```blade
{{-- resources/views/admin/dashboard.blade.php --}}
@php
    $jam = now()->hour;

    $salam = match (true) {
        $jam < 11 => 'Selamat pagi',
        $jam < 15 => 'Selamat siang',
        $jam < 18 => 'Selamat sore',
        default => 'Selamat malam',
    };

    $roleGaya = [
        'admin' => 'bg-red-50 text-red-700 ring-red-600/20',
        'kepala_bps' => 'bg-purple-50 text-purple-700 ring-purple-600/20',
        'kepala_bagian' => 'bg-blue-50 text-blue-700 ring-blue-600/20',
        'staf' => 'bg-gray-100 text-gray-600 ring-gray-500/20',
    ];

    $roleNama = [
        'admin' => 'Admin',
        'kepala_bps' => 'Kepala BPS',
        'kepala_bagian' => 'Ketua Tim',
        'staf' => 'Staf',
    ];

    $totalStaf = $totalStaf ?? null;
    $belumVerifikasi = $belumVerifikasi ?? null;

    $maks = max(1, (int) $bagianList->max('pegawai_count'));

    $bagianTanpaKepala = $bagianList
        ->filter(fn ($b) => ! $b->kepalaBagian)
        ->values();

    $adaMasalah = ($belumVerifikasi ?? 0) > 0
        || $bagianTanpaKepala->isNotEmpty();

    $statistik = [
        [
            'judul' => 'Total Akun',
            'nilai' => $totalUser,
            'keterangan' => 'Akun terdaftar',
            'route' => route('admin.users.index'),
            'warna' => 'blue',
            'ikon' => 'users',
        ],
        [
            'judul' => 'Bagian / Seksi',
            'nilai' => $totalBagian,
            'keterangan' => 'Unit organisasi',
            'route' => route('admin.bagian.index'),
            'warna' => 'emerald',
            'ikon' => 'building',
        ],
        [
            'judul' => 'Ketua Tim',
            'nilai' => $totalKepalaBagian,
            'keterangan' => 'Pemimpin tim',
            'route' => route('admin.users.index', ['role' => 'kepala_bagian']),
            'warna' => 'amber',
            'ikon' => 'user-check',
        ],
    ];

    if ($totalStaf !== null) {
        $statistik[] = [
            'judul' => 'Staf',
            'nilai' => $totalStaf,
            'keterangan' => 'Anggota tim',
            'route' => route('admin.users.index', ['role' => 'staf']),
            'warna' => 'violet',
            'ikon' => 'users-round',
        ];
    }
@endphp

<x-app-layout>
    <style>
        @keyframes dashboard-enter {
            from {
                opacity: 0;
                transform: translateY(14px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes dashboard-progress {
            from { width: 0; }
        }

        @keyframes dashboard-float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-7px); }
        }

        .dashboard-enter {
            animation: dashboard-enter .55s ease-out both;
        }

        .dashboard-delay-1 { animation-delay: .06s; }
        .dashboard-delay-2 { animation-delay: .12s; }
        .dashboard-delay-3 { animation-delay: .18s; }
        .dashboard-delay-4 { animation-delay: .24s; }

        .dashboard-card {
            transition:
                transform .22s ease,
                box-shadow .22s ease,
                border-color .22s ease;
        }

        .dashboard-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 28px -16px rgba(31, 56, 100, .32);
        }

        .dashboard-progress {
            animation: dashboard-progress .9s ease-out both;
        }

        .dashboard-float {
            animation: dashboard-float 5s ease-in-out infinite;
        }

        @media (prefers-reduced-motion: reduce) {
            .dashboard-enter,
            .dashboard-delay-1,
            .dashboard-delay-2,
            .dashboard-delay-3,
            .dashboard-delay-4,
            .dashboard-progress,
            .dashboard-float {
                animation: none !important;
            }

            .dashboard-card {
                transition: none !important;
            }
        }
    </style>

    <div class="mx-auto max-w-[1500px] space-y-5 px-4 py-5 sm:px-6 sm:py-7 lg:px-8">

        {{-- HEADER / HERO --}}
        <section class="dashboard-enter relative isolate overflow-hidden rounded-2xl bg-gradient-to-br from-[#142746] via-[#1F3864] to-[#31568E] px-5 py-6 shadow-lg shadow-[#1F3864]/10 sm:px-7 sm:py-7">
            {{-- Dekorasi --}}
            <div class="pointer-events-none absolute -right-12 -top-24 -z-10 h-64 w-64 rounded-full border-[35px] border-white/[0.045]"></div>
            <div class="pointer-events-none absolute -bottom-24 right-1/4 -z-10 h-48 w-48 rounded-full bg-blue-300/[0.07] blur-2xl"></div>
            <div class="pointer-events-none absolute right-[32%] top-0 -z-10 h-full w-px rotate-12 bg-white/[0.06]"></div>

            <div class="relative flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/[0.08] px-3 py-1.5 text-xs font-medium text-blue-100">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                        RAPI · BPS Kota Ambon
                    </div>

                    <p class="text-sm text-blue-100/80">
                        {{ now()->translatedFormat('l, d F Y') }}
                    </p>

                    <h1 class="mt-1.5 text-2xl font-bold tracking-tight text-white sm:text-3xl">
                        {{ $salam }}, {{ strtok(auth()->user()->name, ' ') }}!👋
                    </h1>

                    <p class="mt-2 max-w-xl text-sm leading-6 text-blue-100/75">
                        Pantau akun, struktur organisasi, dan kondisi sistem dalam satu dashboard.
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <a href="{{ route('admin.users.create') }}"
                        class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-[#1F3864] shadow-sm transition hover:-translate-y-0.5 hover:bg-blue-50 focus:outline-none focus:ring-2 focus:ring-white/70">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m7-7H5"/>
                        </svg>
                        Tambah akun
                    </a>

                    <a href="{{ route('admin.bagian.create') }}"
                        class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-white/20 bg-white/[0.09] px-4 py-2.5 text-sm font-medium text-white transition hover:bg-white/[0.17] focus:outline-none focus:ring-2 focus:ring-white/50">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l8-4v18m6 0V11l-6-4M9 9v.01M9 12v.01M9 15v.01M9 18v.01"/>
                        </svg>
                        Tambah bagian
                    </a>
                </div>
            </div>
        </section>

        {{-- STATISTIK --}}
        <section class="grid grid-cols-2 gap-3 sm:gap-4 {{ count($statistik) === 4 ? 'lg:grid-cols-4' : 'lg:grid-cols-3' }}">
            @foreach ($statistik as $index => $item)
                @php
                    $warnaStatistik = [
                        'blue' => [
                            'icon' => 'bg-blue-50 text-blue-700',
                            'number' => 'text-blue-950',
                            'line' => 'bg-blue-600',
                            'glow' => 'group-hover:bg-blue-100',
                            'border' => 'group-hover:border-blue-200',
                            'dot' => 'bg-blue-500',
                        ],
                        'emerald' => [
                            'icon' => 'bg-emerald-50 text-emerald-700',
                            'number' => 'text-emerald-950',
                            'line' => 'bg-emerald-500',
                            'glow' => 'group-hover:bg-emerald-100',
                            'border' => 'group-hover:border-emerald-200',
                            'dot' => 'bg-emerald-500',
                        ],
                        'amber' => [
                            'icon' => 'bg-amber-50 text-amber-700',
                            'number' => 'text-amber-950',
                            'line' => 'bg-amber-500',
                            'glow' => 'group-hover:bg-amber-100',
                            'border' => 'group-hover:border-amber-200',
                            'dot' => 'bg-amber-500',
                        ],
                        'violet' => [
                            'icon' => 'bg-violet-50 text-violet-700',
                            'number' => 'text-violet-950',
                            'line' => 'bg-violet-500',
                            'glow' => 'group-hover:bg-violet-100',
                            'border' => 'group-hover:border-violet-200',
                            'dot' => 'bg-violet-500',
                        ],
                    ][$item['warna']];
                @endphp

                <a href="{{ $item['route'] }}"
                    class="dashboard-enter dashboard-card group relative min-w-0 overflow-hidden rounded-2xl border border-gray-200/90 bg-white p-4 shadow-sm {{ 'dashboard-delay-' . min($index + 1, 4) }} {{ $warnaStatistik['border'] }} sm:p-5">

                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 sm:text-sm">
                                {{ $item['judul'] }}
                            </p>

                            <p class="mt-3 text-3xl font-bold tracking-tight {{ $warnaStatistik['number'] }} sm:text-4xl">
                                {{ number_format((int) $item['nilai'], 0, ',', '.') }}
                            </p>

                            <p class="mt-1.5 flex items-center gap-1.5 text-xs text-gray-500 sm:text-sm">
                                <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $warnaStatistik['dot'] }}"></span>
                                {{ $item['keterangan'] }}
                            </p>
                        </div>

                        <div class="relative flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl {{ $warnaStatistik['icon'] }} transition duration-300 group-hover:scale-105 sm:h-12 sm:w-12 sm:rounded-2xl">
                            @if ($item['ikon'] === 'building')
                                <svg class="h-5 w-5 sm:h-6 sm:w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l8-4v18m6 0V11l-6-4M9 9h.01M9 12h.01M9 15h.01M9 18h.01"/>
                                </svg>
                            @elseif ($item['ikon'] === 'user-check')
                                <svg class="h-5 w-5 sm:h-6 sm:w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM3.75 20.1a8.25 8.25 0 0 1 12.5-7.1M16 19l2 2 4-4"/>
                                </svg>
                            @elseif ($item['ikon'] === 'users-round')
                                <svg class="h-5 w-5 sm:h-6 sm:w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m6-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm10 10v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                                </svg>
                            @else
                                <svg class="h-5 w-5 sm:h-6 sm:w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m6-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm10 10v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                                </svg>
                            @endif
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-between border-t border-gray-100 pt-3">
                        <span class="text-xs font-medium text-gray-400 transition group-hover:text-gray-600">
                            Lihat detail
                        </span>

                        <svg class="h-4 w-4 text-gray-400 transition duration-200 group-hover:translate-x-1 group-hover:text-[#1F3864]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/>
                        </svg>
                    </div>

                    <div class="absolute bottom-0 left-0 h-[3px] w-0 {{ $warnaStatistik['line'] }} transition-all duration-300 group-hover:w-full"></div>
                </a>
            @endforeach
        </section>

        {{-- STATUS SISTEM --}}
        <section class="dashboard-enter dashboard-delay-2 overflow-hidden rounded-2xl border {{ $adaMasalah ? 'border-amber-200 bg-white' : 'border-emerald-200 bg-white' }}">
            <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-start sm:p-5">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $adaMasalah ? 'bg-amber-50 text-amber-600' : 'bg-emerald-50 text-emerald-600' }}">
                    @if ($adaMasalah)
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3m0 4h.01M10.3 3.86 1.82 18.5A1.75 1.75 0 0 0 3.34 21h17.32a1.75 1.75 0 0 0 1.52-2.5L13.7 3.86a1.97 1.97 0 0 0-3.4 0Z"/>
                        </svg>
                    @else
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6"/>
                        </svg>
                    @endif
                </div>

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm font-bold {{ $adaMasalah ? 'text-amber-950' : 'text-emerald-950' }}">
                            {{ $adaMasalah ? 'Perlu perhatian' : 'Semua sistem terpantau' }}
                        </h2>

                        <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide {{ $adaMasalah ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                            {{ $adaMasalah ? 'Tindak lanjut' : 'Kondisi baik' }}
                        </span>
                    </div>

                    @if ($adaMasalah)
                        <p class="mt-1 text-xs leading-5 text-gray-500">
                            Ada beberapa hal yang perlu diperiksa oleh administrator.
                        </p>

                        <div class="mt-3 space-y-2">
                            @if (($belumVerifikasi ?? 0) > 0)
                                <div class="flex flex-col gap-2 rounded-xl bg-amber-50/70 px-3 py-2.5 sm:flex-row sm:items-center sm:justify-between">
                                    <p class="text-sm text-gray-700">
                                        <span class="font-bold text-amber-800">{{ $belumVerifikasi }}</span>
                                        akun belum memverifikasi email.
                                    </p>

                                    <a href="{{ route('admin.users.index', ['status' => 'belum']) }}"
                                        class="inline-flex shrink-0 items-center gap-1 text-xs font-semibold text-amber-800 hover:underline">
                                        Periksa akun
                                        <span aria-hidden="true">→</span>
                                    </a>
                                </div>
                            @endif

                            @foreach ($bagianTanpaKepala as $b)
                                <div class="flex flex-col gap-2 rounded-xl bg-amber-50/70 px-3 py-2.5 sm:flex-row sm:items-center sm:justify-between">
                                    <p class="break-words text-sm text-gray-700">
                                        <span class="font-semibold">{{ $b->nama_bagian }}</span>
                                        belum memiliki ketua tim.
                                    </p>

                                    <a href="{{ route('admin.bagian.edit', $b) }}"
                                        class="inline-flex shrink-0 items-center gap-1 text-xs font-semibold text-amber-800 hover:underline">
                                        Atur sekarang
                                        <span aria-hidden="true">→</span>
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-1 text-sm leading-5 text-gray-500">
                            Tidak ada akun yang perlu diverifikasi atau bagian tanpa ketua tim berdasarkan data yang tersedia.
                        </p>
                    @endif
                </div>
            </div>
        </section>

        {{-- KONTEN BAWAH --}}
        <section class="grid grid-cols-1 items-start gap-5 xl:grid-cols-5">

            {{-- AKUN TERBARU --}}
            <div class="dashboard-enter dashboard-delay-3 min-w-0 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm xl:col-span-3">
                <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-4 py-4 sm:px-5">
                    <div class="flex min-w-0 items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-[#1F3864]">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m6-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm10 10v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                            </svg>
                        </div>

                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-gray-900 sm:text-base">Akun terbaru</h2>
                            <p class="mt-0.5 text-xs text-gray-500">10 akun yang terakhir dibuat</p>
                        </div>
                    </div>

                    <a href="{{ route('admin.users.index') }}"
                        class="inline-flex shrink-0 items-center gap-1 text-xs font-semibold text-[#1F3864] transition hover:gap-2 sm:text-sm">
                        Lihat semua
                        <span aria-hidden="true">→</span>
                    </a>
                </div>

                @if ($usersTerbaru->isEmpty())
                    <div class="px-4 py-12 text-center">
                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-gray-50 text-gray-400">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2m6-10a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z"/>
                            </svg>
                        </div>
                        <p class="mt-3 text-sm font-medium text-gray-700">Belum ada akun</p>
                        <p class="mt-1 text-xs text-gray-400">Akun yang baru dibuat akan muncul di sini.</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b border-gray-100 bg-gray-50/80 text-[10px] font-semibold uppercase tracking-wider text-gray-500">
                                    <th class="px-4 py-3 sm:px-5">Pegawai</th>
                                    <th class="px-3 py-3">Role</th>
                                    <th class="hidden px-3 py-3 lg:table-cell">Bagian</th>
                                    <th class="px-4 py-3 text-right sm:px-5">Status</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100">
                                @foreach ($usersTerbaru as $user)
                                    <tr class="group transition-colors duration-200 hover:bg-blue-50/40">
                                        <td class="max-w-[220px] px-4 py-3 sm:px-5">
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold text-gray-800">
                                                    {{ Str::limit($user->name, 30, '...') }}
                                                </p>
                                                <p class="mt-0.5 truncate text-xs text-gray-500">
                                                    {{ $user->email }}
                                                </p>

                                                <p class="mt-1 truncate text-[11px] text-gray-400 lg:hidden">
                                                    {{ $user->bagian?->nama_bagian ?? 'Belum ada bagian' }}
                                                </p>
                                            </div>
                                        </td>

                                        <td class="whitespace-nowrap px-3 py-3">
                                            <span class="inline-flex rounded-full px-2 py-1 text-[10px] font-semibold ring-1 ring-inset sm:text-xs {{ $roleGaya[$user->role] ?? $roleGaya['staf'] }}">
                                                {{ $roleNama[$user->role] ?? $user->role }}
                                            </span>
                                        </td>

                                        <td class="hidden max-w-[170px] px-3 py-3 lg:table-cell">
                                            <p class="truncate text-xs text-gray-600">
                                                {{ $user->bagian?->nama_bagian ?? '—' }}
                                            </p>
                                        </td>

                                        <td class="whitespace-nowrap px-4 py-3 text-right sm:px-5">
                                            @if ($user->hasVerifiedEmail())
                                                <span class="inline-flex items-center justify-end gap-1.5 text-[10px] font-medium text-emerald-700 sm:text-xs">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                                    <span class="hidden sm:inline">Terverifikasi</span>
                                                    <span class="sm:hidden">Aktif</span>
                                                </span>
                                            @else
                                                <span class="inline-flex items-center justify-end gap-1.5 text-[10px] font-medium text-amber-700 sm:text-xs">
                                                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                                    <span class="hidden sm:inline">Belum verifikasi</span>
                                                    <span class="sm:hidden">Belum</span>
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <div class="flex items-center justify-between border-t border-gray-100 bg-gray-50/50 px-4 py-3 sm:px-5">
                    <p class="text-[11px] text-gray-500">
                        Menampilkan akun terbaru
                    </p>

                    <a href="{{ route('admin.users.index') }}"
                        class="text-xs font-semibold text-[#1F3864] hover:underline">
                        Kelola akun
                    </a>
                </div>
            </div>

            {{-- PEGAWAI PER BAGIAN --}}
            <div class="dashboard-enter dashboard-delay-4 min-w-0 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm xl:col-span-2">
                <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-4 py-4 sm:px-5">
                    <div class="flex min-w-0 items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l8-4v18m6 0V11l-6-4M9 9h.01M9 12h.01M9 15h.01M9 18h.01"/>
                            </svg>
                        </div>

                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-gray-900 sm:text-base">Pegawai per bagian</h2>
                            <p class="mt-0.5 text-xs text-gray-500">Termasuk ketua tim</p>
                        </div>
                    </div>

                    <a href="{{ route('admin.bagian.index') }}"
                        class="inline-flex shrink-0 items-center gap-1 text-xs font-semibold text-[#1F3864] transition hover:gap-2 sm:text-sm">
                        Kelola
                        <span aria-hidden="true">→</span>
                    </a>
                </div>

                @if ($bagianList->isEmpty())
                    <div class="px-4 py-12 text-center">
                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-gray-50 text-gray-400">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l8-4v18"/>
                            </svg>
                        </div>
                        <p class="mt-3 text-sm font-medium text-gray-700">Belum ada bagian</p>
                        <p class="mt-1 text-xs text-gray-400">Tambahkan bagian untuk mulai mengelola pegawai.</p>
                    </div>
                @else
                    <ul class="divide-y divide-gray-100">
                        @foreach ($bagianList as $bagian)
                            @php
                                $persentase = min(
                                    100,
                                    round(($bagian->pegawai_count / $maks) * 100)
                                );
                            @endphp

                            <li class="group px-4 py-3.5 transition-colors duration-200 hover:bg-gray-50/80 sm:px-5">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <p class="break-words text-sm font-semibold leading-5 text-gray-800 transition-colors group-hover:text-[#1F3864]">
                                            {{ $bagian->nama_bagian }}
                                        </p>

                                        <p class="mt-1 truncate text-xs {{ $bagian->kepalaBagian ? 'text-gray-500' : 'font-medium text-amber-600' }}">
                                            {{ $bagian->kepalaBagian
                                                ? 'Ketua tim: ' . $bagian->kepalaBagian->name
                                                : 'Belum ada ketua tim' }}
                                        </p>
                                    </div>

                                    <div class="shrink-0 text-right">
                                        <p class="text-lg font-bold leading-5 text-gray-900">
                                            {{ $bagian->pegawai_count }}
                                        </p>
                                        <p class="mt-1 text-[10px] font-medium uppercase tracking-wider text-gray-400">
                                            {{ $bagian->kode_bagian }}
                                        </p>
                                    </div>
                                </div>

                                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-gray-100">
                                    <div
                                        class="dashboard-progress h-full rounded-full {{ $bagian->kepalaBagian ? 'bg-gradient-to-r from-[#1F3864] to-blue-400' : 'bg-gradient-to-r from-amber-400 to-orange-300' }}"
                                        style="width: {{ $persentase }}%">
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div class="border-t border-gray-100 bg-gray-50/50 px-4 py-3 sm:px-5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs text-gray-500">Total bagian</span>
                        <span class="rounded-full bg-white px-2.5 py-1 text-xs font-bold text-[#1F3864] ring-1 ring-gray-200">
                            {{ $totalBagian }} bagian
                        </span>
                    </div>
                </div>
            </div>
        </section>
    </div>
</x-app-layout>
```