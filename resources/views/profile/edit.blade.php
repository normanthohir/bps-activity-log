{{-- resources/views/profile/edit.blade.php --}}
@php
    $prefix = match ($user->role) {
        'kepala_bagian' => 'kabag.',
        'kepala_bps' => 'kepala-bps.',
        'admin' => 'admin.',
        default => '', // staf
    };

    $namaRole = match ($user->role) {
        'kepala_bagian' => 'Ketua Tim',
        'kepala_bps' => 'Kepala BPS Kota',
        'admin' => 'Admin',
        default => 'Staf',
    };

    $roleGaya = match ($user->role) {
        'kepala_bagian' => 'bg-green-400/20 text-green-100 ring-green-300/40',
        'kepala_bps' => 'bg-purple-400/20 text-purple-100 ring-purple-300/40',
        'admin' => 'bg-amber-400/20 text-amber-100 ring-amber-300/40',
        default => 'bg-sky-400/20 text-sky-100 ring-sky-300/40',
    };

    $user->loadMissing(['bagian', 'atasan']);

    // Khusus kepala tim: jumlah anggota timnya (relasi bawahan dari Model User)
    $jumlahAnggota = $user->role === 'kepala_bagian' ? $user->bawahan()->count() : null;

    $emailOk = $user->hasVerifiedEmail();

    $info = [
        ['label' => 'NIP', 'nilai' => $user->nip ?: '-', 'warna' => 'bg-blue-50 text-blue-600',
         'ikon' => 'M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5zm6-10.125a1.875 1.875 0 11-3.75 0 1.875 1.875 0 013.75 0zm1.294 6.336a6.721 6.721 0 01-3.17.789 6.721 6.721 0 01-3.168-.789 3.376 3.376 0 016.338 0z'],
        ['label' => 'Bagian', 'nilai' => $user->bagian?->nama_bagian ?? ($user->role === 'kepala_bps' ? 'Seluruh bagian' : '-'), 'warna' => 'bg-emerald-50 text-emerald-600',
         'ikon' => 'M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21'],
        ['label' => 'Atasan langsung', 'nilai' => $user->atasan?->name ?? '-', 'warna' => 'bg-amber-50 text-amber-600',
         'ikon' => 'M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z'],
    ];
    if (! is_null($jumlahAnggota)) {
        $info[] = ['label' => 'Anggota tim', 'nilai' => $jumlahAnggota . ' orang', 'warna' => 'bg-violet-50 text-violet-600',
         'ikon' => 'M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z'];
    }
    $info[] = ['label' => 'Terdaftar sejak', 'nilai' => $user->created_at->translatedFormat('d F Y'), 'warna' => 'bg-rose-50 text-rose-600',
         'ikon' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5'];
@endphp

<x-app-layout>
    <style>
        @keyframes rapi-masuk { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: none; } }
        @keyframes rapi-melayang { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-8px); } }
        @keyframes rapi-denyut { 0%, 100% { box-shadow: 0 0 0 0 rgb(245 158 11 / .45); } 50% { box-shadow: 0 0 0 6px rgb(245 158 11 / 0); } }
        .rapi-masuk { opacity: 0; animation: rapi-masuk .5s cubic-bezier(.2, .7, .2, 1) forwards; animation-delay: calc(var(--i, 0) * 70ms); }
        .rapi-melayang { animation: rapi-melayang 7s ease-in-out infinite; }
        .rapi-denyut { animation: rapi-denyut 2s ease-in-out infinite; }
        @media (prefers-reduced-motion: reduce) {
            .rapi-masuk, .rapi-melayang, .rapi-denyut { animation: none; opacity: 1; transform: none; }
        }
    </style>

    <div class="max-w-6xl mx-auto py-5 px-4 sm:px-6 lg:px-8">

        {{-- Judul halaman --}}
        <div class="rapi-masuk flex flex-wrap items-end justify-between gap-2 mb-4" style="--i:0">
            <div>
                <h1 class="text-xl sm:text-2xl font-semibold text-gray-900">Profil saya</h1>
                <p class="text-sm text-gray-500">Kelola informasi akun dan keamanan Anda.</p>
            </div>
            <span class="hidden sm:inline-flex items-center gap-1.5 text-xs text-gray-500 bg-white border border-gray-200 rounded-full px-3 py-1">
                <span class="w-1.5 h-1.5 rounded-full {{ $emailOk ? 'bg-green-500' : 'bg-amber-500 rapi-denyut' }}"></span>
                {{ $emailOk ? 'Akun aktif dan terverifikasi' : 'Email belum diverifikasi' }}
            </span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-5 gap-4 items-start">

            {{-- Kolom kiri: identitas (data dari database, tidak bisa diubah di sini) --}}
            <aside class="lg:col-span-2 lg:sticky lg:top-4 space-y-4">
                <div class="rapi-masuk bg-white rounded-xl border border-gray-200 overflow-hidden" style="--i:1">
                    <div class="relative overflow-hidden bg-gradient-to-br from-[#16294d] via-[#1F3864] to-[#2d5191] px-5 pt-5 pb-6">
                        <div class="rapi-melayang absolute -right-8 -top-10 w-36 h-36 rounded-full bg-white/5"></div>
                        <div class="rapi-melayang absolute right-16 -bottom-12 w-24 h-24 rounded-full bg-sky-300/10" style="animation-delay:-3s"></div>

                        <div class="relative flex items-center gap-4">
                            <span class="w-16 h-16 shrink-0 rounded-full bg-white/15 ring-2 ring-white/40 text-white text-2xl font-semibold flex items-center justify-center backdrop-blur-sm">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </span>
                            <div class="min-w-0">
                                <p class="text-lg font-semibold text-white truncate">{{ $user->name }}</p>
                                <p class="text-xs text-white/70 truncate mb-1.5">{{ $user->email }}</p>
                                <span class="inline-flex items-center text-xs font-medium px-2.5 py-0.5 rounded-full ring-1 ring-inset {{ $roleGaya }}">
                                    {{ $namaRole }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <dl class="divide-y divide-gray-100">
                        @foreach ($info as $row)
                            <div class="flex items-center gap-3 px-5 py-2.5 hover:bg-sky-50/50 transition-colors">
                                <span class="w-8 h-8 shrink-0 rounded-lg {{ $row['warna'] }} flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $row['ikon'] }}" />
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <dt class="text-xs text-gray-500">{{ $row['label'] }}</dt>
                                    <dd class="text-sm font-medium text-gray-900 truncate">{{ $row['nilai'] }}</dd>
                                </div>
                            </div>
                        @endforeach

                        <div class="flex items-center gap-3 px-5 py-2.5 hover:bg-sky-50/50 transition-colors">
                            <span class="w-8 h-8 shrink-0 rounded-lg {{ $emailOk ? 'bg-green-50 text-green-600' : 'bg-amber-50 text-amber-600' }} flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <dt class="text-xs text-gray-500">Status email</dt>
                                <dd class="text-sm font-medium {{ $emailOk ? 'text-green-700' : 'text-amber-700' }}">
                                    {{ $emailOk ? 'Terverifikasi' : 'Belum diverifikasi' }}
                                </dd>
                            </div>
                        </div>
                    </dl>

                    <p class="flex gap-2 text-xs text-gray-500 bg-gray-50 border-t border-gray-100 px-5 py-3">
                        <svg class="w-4 h-4 shrink-0 text-gray-400 mt-px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                        </svg>
                        NIP, bagian, dan atasan diatur oleh Admin. Hubungi Admin jika ada data yang perlu diperbaiki.
                    </p>
                </div>
            </aside>

            {{-- Kolom kanan: form --}}
            <div class="lg:col-span-3 space-y-4">
                <div class="rapi-masuk bg-white rounded-xl border border-gray-200 p-5 sm:p-6" style="--i:2">
                    @include('profile.partials.update-profile-information-form', ['prefix' => $prefix])
                </div>

        {{-- Form tanda tangan untuk export CKP --}}
        <div class="bg-white rounded-xl border border-gray-200 p-6">
            @include('profile.partials.update-ttd-form')
        </div>

        {{-- Form ubah password --}}
        <div class="bg-white rounded-xl border border-gray-200 p-6">
            @include('profile.partials.update-password-form')
        </div>
    </div>
</x-app-layout>
