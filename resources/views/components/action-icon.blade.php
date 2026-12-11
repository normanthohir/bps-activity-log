@props([
    'type' => 'edit',
    'href' => null,
    'action' => null,
    'confirm' => null,
    'label' => null,
    'disabled' => false,
])

@php
    $label =
        $label ??
        match ($type) {
            'edit' => 'Edit',
            'delete' => 'Hapus',
            'view' => 'Lihat detail',
            'download' => 'Unduh',
            default => 'Aksi',
        };

    $warna = match ($type) {
        'edit'
            => 'border-blue-100 bg-blue-50 text-blue-600 hover:border-blue-200 hover:bg-blue-100 hover:text-blue-700 focus-visible:ring-blue-500/30',
        'delete'
            => 'border-red-100 bg-red-50 text-red-500 hover:border-red-200 hover:bg-red-100 hover:text-red-700 focus-visible:ring-red-500/30',
        'download'
            => 'border-emerald-100 bg-emerald-50 text-emerald-600 hover:border-emerald-200 hover:bg-emerald-100 hover:text-emerald-700 focus-visible:ring-emerald-500/30',
        default
            => 'border-gray-200 bg-gray-50 text-gray-600 hover:border-gray-300 hover:bg-gray-100 hover:text-gray-800 focus-visible:ring-gray-500/30',
    };

    $ikon = match ($type) {
        'edit' => 'M12 20h9 M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z',
        'delete' => 'M3 6h18 M8 6V4h8v2 M19 6l-1 14H6L5 6 M10 11v5 M14 11v5',
        'view' => 'M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z',
        'download' => 'M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4 M7 10l5 5 5-5 M12 15V3',
        default => 'M12 5v14 M5 12h14',
    };
@endphp

@if ($type === 'delete')
    @if ($disabled)
        <span title="{{ $label }} tidak tersedia" aria-label="{{ $label }} tidak tersedia"
            aria-disabled="true"
            class="inline-flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-xl border border-gray-100 bg-gray-50 text-gray-300">
            <svg class="h-[17px] w-[17px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="{{ $ikon }}" />
            </svg>
        </span>
    @else
        <form method="POST" action="{{ $action }}" class="inline-flex">
            @csrf
            @method('DELETE')

            <button type="submit" @if ($confirm) data-confirm="{{ $confirm }}" @endif
                title="{{ $label }}" aria-label="{{ $label }}"
                class="group inline-flex h-9 w-9 items-center justify-center rounded-xl border transition-all duration-200 focus:outline-none focus-visible:ring-2 active:scale-95 motion-reduce:transition-none {{ $warna }}">
                <svg class="h-[17px] w-[17px] transition-transform duration-200 group-hover:scale-110 motion-reduce:transition-none"
                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                    stroke-linejoin="round" aria-hidden="true">
                    <path d="{{ $ikon }}" />
                </svg>
            </button>
        </form>
    @endif
@else
    <a href="{{ $href ?? '#' }}" @if (!$href) aria-disabled="true" @endif
        @if ($type === 'download') download @endif
        title="{{ $label }}" aria-label="{{ $label }}"
        class="group inline-flex h-9 w-9 items-center justify-center rounded-xl border transition-all duration-200 focus:outline-none focus-visible:ring-2 active:scale-95 motion-reduce:transition-none {{ $warna }} {{ !$href ? 'pointer-events-none opacity-50' : '' }}">
        <svg class="h-[17px] w-[17px] transition-transform duration-200 group-hover:scale-110 motion-reduce:transition-none"
            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
            stroke-linejoin="round" aria-hidden="true">
            <path d="{{ $ikon }}" />
        </svg>
    </a>
@endif