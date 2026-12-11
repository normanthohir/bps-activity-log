<section>
    <header class="flex items-start gap-3 mb-5">
        <span class="w-9 h-9 shrink-0 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
            </svg>
        </span>
        <div>
            <p class="font-semibold text-gray-900 leading-tight">Informasi akun</p>
            <p class="text-sm text-gray-500">Perbarui nama dan alamat email Anda.</p>
        </div>
    </header>

    {{-- Form kecil untuk kirim ulang email verifikasi --}}
    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="space-y-4"
        x-data="{ loading: false }" @submit="loading = true">
        @csrf
        @method('patch')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="name" class="text-sm font-medium text-gray-700 block mb-1.5">Nama lengkap</label>
                <div class="relative">
                    <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                    </svg>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}"
                        class="w-full pl-9 rounded-lg text-sm transition focus:ring-[#1F3864]/20 focus:border-[#1F3864] @error('name') border-red-500 @else border-gray-300 @enderror"
                        required autocomplete="name">
                </div>
                @error('name')
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="text-sm font-medium text-gray-700 block mb-1.5">Email</label>
                <div class="relative">
                    <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                    </svg>
                    <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}"
                        class="w-full pl-9 rounded-lg text-sm transition focus:ring-[#1F3864]/20 focus:border-[#1F3864] @error('email') border-red-500 @else border-gray-300 @enderror"
                        required autocomplete="username">
                </div>
                @error('email')
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <p class="flex gap-2 text-xs text-gray-500 bg-gray-50 rounded-lg px-3 py-2">
            <svg class="w-4 h-4 shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
            </svg>
            Jika email diganti, Anda perlu memverifikasi email baru lewat tautan yang kami kirim.
        </p>

        @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
            <div class="bg-amber-50 border border-amber-200 rounded-lg px-3 py-2.5">
                <p class="text-sm text-amber-800">
                    Email Anda belum diverifikasi.
                    <button type="submit" form="send-verification"
                        class="underline font-medium hover:text-amber-900">
                        Kirim ulang email verifikasi
                    </button>
                </p>

                @if (session('status') === 'verification-link-sent')
                    <p class="mt-1.5 text-sm text-green-700 font-medium">
                        Tautan verifikasi baru telah dikirim ke email Anda.
                    </p>
                @endif
            </div>
        @endif

        <div class="flex items-center gap-3 pt-1">
            <x-submit-button loadingText="Menyimpan...">Simpan perubahan</x-submit-button>

            @if (session('status') === 'profile-updated')
                <p x-data="{ show: true }" x-show="show" x-transition
                    x-init="setTimeout(() => show = false, 2500)"
                    class="inline-flex items-center gap-1 text-sm text-green-600 font-medium">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                    Tersimpan.
                </p>
            @endif
        </div>
    </form>
</section>
