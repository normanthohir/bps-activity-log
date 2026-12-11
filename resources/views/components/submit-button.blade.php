
{{-- resources/views/components/submit-button.blade.php --}}

@props([
    'type' => 'submit',
    'loading' => 'loading',
    'variant' => 'solid',
])

@php
    $styles = match ($variant) {
        'outline' => 'bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 focus:ring-gray-300/40',
        'danger' => 'bg-red-600 hover:bg-red-700 text-white focus:ring-red-600/30',
        'success' => 'bg-green-600 hover:bg-green-700 text-white focus:ring-green-600/30',
        default => 'bg-[#1F3864] hover:bg-[#16294a] text-white focus:ring-[#1F3864]/30',
    };
@endphp

<button
    type="{{ $type }}"
    {{ $attributes->merge([
        'class' => "relative inline-flex items-center justify-center gap-2 rounded-lg px-5 py-2.5 text-sm font-semibold transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 $styles"
    ]) }}
    x-data="{ {{ $loading }}: false }"
    @if ($type === 'submit')
        @click="$nextTick(() => { if (!$el.form || !$el.form.checkValidity()) return; {{ $loading }} = true })"
    @endif
    :disabled="{{ $loading }} || $el.disabled"
>
    <span
        x-show="{{ $loading }}"
        x-cloak
        class="absolute inset-0 flex items-center justify-center"
    >
        <x-button-spinner />
    </span>

    <span :class="{ 'invisible': {{ $loading }} }">
        {{ $slot }}
    </span>
</button>
