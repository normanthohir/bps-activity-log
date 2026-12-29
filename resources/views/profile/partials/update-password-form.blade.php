<section>
    <header class="flex items-start gap-3 mb-5">
        <span class="w-9 h-9 shrink-0 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
            </svg>
        </span>
        <div>
            <p class="font-semibold text-gray-900 leading-tight">Ubah password</p>
            <p class="text-sm text-gray-500">Gunakan password minimal 8 karakter yang sulit ditebak agar akun Anda tetap aman.</p>
        </div>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="space-y-4"
        x-data="{
            loading: false, show: false, pw: '', konfirmasi: '',
            get syarat() {
                return [
                    { t: 'Minimal 8 karakter', ok: this.pw.length >= 8 },
                    { t: 'Huruf besar dan kecil', ok: /[a-z]/.test(this.pw) && /[A-Z]/.test(this.pw) },
                    { t: 'Ada angka', ok: /\d/.test(this.pw) },
                    { t: 'Ada simbol', ok: /[^A-Za-z0-9]/.test(this.pw) },
                ];
            },
            get skor() { return this.syarat.filter(s => s.ok).length; },
            get label() { return ['', 'Lemah', 'Cukup', 'Kuat', 'Sangat kuat'][this.skor] || 'Lemah'; },
            get warna() { return ['bg-gray-200', 'bg-red-500', 'bg-amber-500', 'bg-lime-500', 'bg-green-500'][this.skor]; }
        }"
        @submit="loading = true">
        @csrf
        @method('put')

        <div>
            <label for="update_password_current_password" class="text-sm font-medium text-gray-700 block mb-1.5">
                Password saat ini
            </label>
            <input id="update_password_current_password" name="current_password"
                :type="show ? 'text' : 'password'" autocomplete="current-password"
                class="w-full rounded-lg text-sm transition focus:ring-[#1F3864]/20 focus:border-[#1F3864] @error('current_password', 'updatePassword') border-red-500 @else border-gray-300 @enderror">
            @error('current_password', 'updatePassword')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="update_password_password" class="text-sm font-medium text-gray-700 block mb-1.5">
                    Password baru
                </label>
                <input id="update_password_password" name="password" x-model="pw"
                    :type="show ? 'text' : 'password'" autocomplete="new-password"
                    class="w-full rounded-lg text-sm transition focus:ring-[#1F3864]/20 focus:border-[#1F3864] @error('password', 'updatePassword') border-red-500 @else border-gray-300 @enderror">
                @error('password', 'updatePassword')
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="update_password_password_confirmation" class="text-sm font-medium text-gray-700 block mb-1.5">
                    Konfirmasi password baru
                </label>
                <input id="update_password_password_confirmation" name="password_confirmation" x-model="konfirmasi"
                    :type="show ? 'text' : 'password'" autocomplete="new-password"
                    class="w-full rounded-lg text-sm transition focus:ring-[#1F3864]/20 focus:border-[#1F3864] @error('password_confirmation', 'updatePassword') border-red-500 @else border-gray-300 @enderror">
                @error('password_confirmation', 'updatePassword')
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
                <p x-show="konfirmasi.length" x-transition class="text-xs mt-1" :class="konfirmasi === pw ? 'text-green-600' : 'text-red-600'"
                    x-text="konfirmasi === pw ? 'Password cocok' : 'Password belum sama'"></p>
            </div>
        </div>

        {{-- Kekuatan password (hanya panduan, validasi tetap di server) --}}
        <div class="rounded-lg bg-gray-50 border border-gray-100 px-3.5 py-3">
            <div class="flex items-center gap-1.5">
                <template x-for="i in 4" :key="i">
                    <span class="h-1.5 flex-1 rounded-full transition-colors duration-300"
                        :class="i <= skor ? warna : 'bg-gray-200'"></span>
                </template>
                <span class="text-xs font-medium text-gray-600 w-20 text-right" x-text="pw.length ? label : 'Kekuatan'"></span>
            </div>
            <ul class="grid grid-cols-2 gap-x-4 gap-y-1 mt-2.5">
                <template x-for="s in syarat" :key="s.t">
                    <li class="flex items-center gap-1.5 text-xs transition-colors" :class="s.ok ? 'text-green-700' : 'text-gray-500'">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                            <path x-show="s.ok" stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                            <circle x-show="!s.ok" cx="12" cy="12" r="8" />
                        </svg>
                        <span x-text="s.t"></span>
                    </li>
                </template>
            </ul>
        </div>

        <label class="inline-flex items-center gap-2 text-sm text-gray-600 cursor-pointer select-none">
            <input type="checkbox" x-model="show"
                class="rounded border-gray-300 text-[#1F3864] focus:ring-[#1F3864]/30">
            Tampilkan password
        </label>

        <div class="flex items-center gap-3 pt-1">
            <x-submit-button loadingText="Menyimpan...">Ubah password</x-submit-button>

            @if (session('status') === 'password-updated')
                <p x-data="{ show: true }" x-show="show" x-transition
                    x-init="setTimeout(() => show = false, 2500)"
                    class="inline-flex items-center gap-1 text-sm text-green-600 font-medium">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                    Password berhasil diubah.
                </p>
            @endif
        </div>
    </form>
</section>
