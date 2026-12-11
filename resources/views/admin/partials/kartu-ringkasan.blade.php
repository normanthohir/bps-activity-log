
{{-- resources/views/admin/partials/kartu-ringkasan.blade.php --}}

@php
    $palet = [
        'blue' => [
            'bar' => 'from-blue-600 to-cyan-400',
            'icon' => 'bg-blue-50 text-blue-600 ring-blue-100',
            'glow' => 'bg-blue-500/5',
            'number' => 'text-slate-900',
        ],
        'indigo' => [
            'bar' => 'from-indigo-600 to-violet-400',
            'icon' => 'bg-indigo-50 text-indigo-600 ring-indigo-100',
            'glow' => 'bg-indigo-500/5',
            'number' => 'text-slate-900',
        ],
        'green' => [
            'bar' => 'from-emerald-600 to-teal-400',
            'icon' => 'bg-emerald-50 text-emerald-600 ring-emerald-100',
            'glow' => 'bg-emerald-500/5',
            'number' => 'text-slate-900',
        ],
        'amber' => [
            'bar' => 'from-amber-500 to-orange-400',
            'icon' => 'bg-amber-50 text-amber-600 ring-amber-100',
            'glow' => 'bg-amber-500/5',
            'number' => 'text-amber-600',
        ],
    ];

    $jumlahKartu = count($kartu ?? []);

    $kolom = match (true) {
        $jumlahKartu === 3 => 'grid-cols-1 sm:grid-cols-3',
        $jumlahKartu === 4 => 'grid-cols-2 lg:grid-cols-4',
        default => 'grid-cols-2 sm:grid-cols-2 lg:grid-cols-4',
    };
@endphp

@if ($jumlahKartu > 0)
    <div class="summary-grid mb-4 grid {{ $kolom }} gap-3 sm:gap-3.5">

        @foreach ($kartu as $i => $k)
            @php
                $warna = $palet[$k['warna'] ?? 'blue'] ?? $palet['blue'];
                $tautan = !empty($k['url']);
                $tag = $tautan ? 'a' : 'div';

                $sorot = !empty($k['soroti'])
                    && is_numeric($k['nilai'] ?? null)
                    && (float) $k['nilai'] > 0;
            @endphp

            <{{ $tag }}
                @if ($tautan)
                    href="{{ $k['url'] }}"
                    aria-label="{{ $k['label'] }}: {{ $k['nilai'] }}"
                @endif

                class="summary-card group relative flex min-w-0 flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white p-3.5 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-slate-300 hover:shadow-lg sm:p-4"
                style="--delay: {{ $i * 80 }}ms"
            >
                {{-- Garis warna atas --}}
                <div class="absolute inset-x-0 top-0 h-[3px] bg-gradient-to-r {{ $warna['bar'] }}"></div>

                {{-- Dekorasi sudut --}}
                <div class="pointer-events-none absolute -right-8 -top-8 h-24 w-24 rounded-full {{ $warna['glow'] }} blur-2xl transition-transform duration-500 group-hover:scale-150"></div>

                {{-- Label dan ikon --}}
                <div class="relative flex items-center justify-between gap-2.5">
                    <p class="min-w-0 truncate text-[11px] font-bold uppercase tracking-[0.11em] text-slate-500 sm:text-xs">
                        {{ $k['label'] }}
                    </p>

                    <span class="summary-icon relative flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ring-1 ring-inset transition-all duration-300 group-hover:scale-110 group-hover:rotate-3 sm:h-11 sm:w-11 {{ $warna['icon'] }}">
                        @if ($sorot)
                            <span class="absolute inset-0 rounded-xl bg-amber-300/30 summary-pulse"></span>
                        @endif

                        <svg
                            class="relative h-[22px] w-[22px] sm:h-6 sm:w-6"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.8"
                            aria-hidden="true"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="{{ $k['ikon'] ?? '' }}"
                            />
                        </svg>
                    </span>
                </div>

                {{-- Angka dan indikator tautan --}}
                <div class="relative mt-3 flex items-center justify-between gap-2 sm:mt-3.5">
                    <p class="min-w-0 break-words text-[30px] font-extrabold leading-none tracking-tight tabular-nums sm:text-[34px] {{ $sorot ? 'text-amber-600' : 'text-slate-900' }}">
                        {{ $k['nilai'] ?? 0 }}
                    </p>

                    @if ($tautan)
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-slate-50 text-slate-400 transition-all duration-300 group-hover:translate-x-1 group-hover:bg-blue-50 group-hover:text-blue-600">
                            <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                            </svg>
                        </span>
                    @endif
                </div>

                {{-- Keterangan --}}
                @if (!empty($k['ket']))
                    <p class="relative mt-1.5 truncate text-[11px] text-slate-400">
                        {{ $k['ket'] }}
                    </p>
                @endif

                {{-- Indikator visual --}}
                <div class="relative mt-3 h-1 overflow-hidden rounded-full bg-slate-100">
                    <div class="summary-progress h-full w-[40%] rounded-full bg-gradient-to-r {{ $warna['bar'] }}"></div>
                </div>

                @if ($sorot)
                    <div class="relative mt-2 flex items-center gap-1.5">
                        <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-amber-500 summary-dot"></span>
                        <span class="text-[10px] font-semibold text-amber-600">Perlu perhatian</span>
                    </div>
                @endif

            </{{ $tag }}>
        @endforeach
    </div>

    <style>
        .summary-card {
            animation: summary-enter .45s ease-out both;
            animation-delay: var(--delay, 0ms);
        }

        .summary-progress {
            animation: summary-progress-in .8s ease-out both;
            animation-delay: calc(var(--delay, 0ms) + 150ms);
            transition: width .35s ease;
        }

        .summary-card:hover .summary-progress {
            width: 68%;
        }

        .summary-card:hover .summary-icon {
            box-shadow: 0 5px 16px -7px currentColor;
        }

        .summary-pulse {
            animation: summary-pulse 2.5s ease-in-out infinite;
        }

        .summary-dot {
            animation: summary-dot 1.8s ease-in-out infinite;
        }

        @keyframes summary-enter {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes summary-progress-in {
            from { transform: scaleX(.25); }
            to { transform: scaleX(1); }
        }

        @keyframes summary-pulse {
            0%, 100% { opacity: .2; transform: scale(.85); }
            50% { opacity: .7; transform: scale(1); }
        }

        @keyframes summary-dot {
            0%, 100% { opacity: 1; }
            50% { opacity: .4; }
        }

        @media (prefers-reduced-motion: reduce) {
            .summary-card,
            .summary-progress,
            .summary-pulse,
            .summary-dot {
                animation: none !important;
                transition: none !important;
            }
        }
    </style>
@endif
