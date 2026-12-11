<section class="rounded-xl border border-red-200 bg-red-50/50 p-5">
    <header class="flex items-start gap-3 mb-4">
        <span class="w-9 h-9 shrink-0 rounded-lg bg-red-100 text-red-600 flex items-center justify-center">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7">
                <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
            </svg>
        </span>
        <div>
            <p class="font-semibold text-red-700 leading-tight">Hapus akun</p>
            <p class="text-sm text-gray-600 mt-0.5">
                Setelah akun dihapus, semua data terkait akan dihapus permanen. Unduh data yang ingin Anda simpan sebelum melanjutkan.
            </p>
        </div>
    </header>

    <button x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
            class="bg-white text-red-600 text-sm font-medium px-4 py-2 rounded-lg border border-red-200 hover:bg-red-600 hover:text-white hover:border-red-600 transition active:scale-95">
        Hapus akun
    </button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route($prefix.'profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <div class="flex items-start gap-3 mb-4">
                <span class="w-10 h-10 shrink-0 rounded-full bg-red-100 text-red-600 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>
                </span>
                <div>
                    <p class="font-semibold text-lg text-gray-900">Yakin ingin menghapus akun ini?</p>
                    <p class="text-sm text-gray-500 mt-1">
                        Setelah dihapus, semua data akan hilang permanen. Masukkan password Anda untuk konfirmasi.
                    </p>
                </div>
            </div>

            <div class="mb-6">
                <label for="password" class="sr-only">Password</label>
                <input id="password" name="password" type="password" placeholder="Password"
                       class="w-full rounded-lg text-sm focus:ring-red-500/20 focus:border-red-500 @error('password', 'userDeletion') border-red-500 @else border-gray-300 @enderror">
                @error('password', 'userDeletion')
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-end gap-2">
                <button type="button" x-on:click="$dispatch('close')"
                        class="text-sm px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 transition">
                    Batal
                </button>
                <button type="submit"
                        class="bg-red-600 text-white text-sm font-medium px-4 py-2 rounded-lg hover:bg-red-700 transition active:scale-95">
                    Hapus akun
                </button>
            </div>
        </form>
    </x-modal>
</section>
