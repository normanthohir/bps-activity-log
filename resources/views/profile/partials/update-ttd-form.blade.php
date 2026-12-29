<section id="ttd">
    <header class="mb-5">
        <p class="font-semibold text-gray-900">Tanda Tangan</p>
        <p class="text-sm text-gray-500 mt-1">
            Tanda tangan ini otomatis dimasukkan ke file CKP yang Anda export. Hanya Anda yang dapat melihatnya di sini.
        </p>
    </header>

    @if ($user->ttd_path)
        <div class="mb-4 inline-flex rounded-lg border border-gray-200 bg-white p-4">
            <img src="{{ route('profile.ttd.show', ['v' => md5($user->ttd_path)]) }}" alt="Tanda tangan Anda"
                class="h-24 max-w-full">
        </div>
    @else
        <p class="mb-4 rounded-lg border border-dashed border-gray-300 px-4 py-6 text-center text-sm text-gray-500">
            Belum ada tanda tangan. Kolom tanda tangan di CKP akan dikosongkan.
        </p>
    @endif

    <form method="post" action="{{ route('profile.ttd.update') }}" enctype="multipart/form-data" class="space-y-4"
        x-data="{ loading: false }" @submit="loading = true">
        @csrf

        <div>
            <label for="ttd-file" class="text-sm font-medium text-gray-700 block mb-1.5">
                {{ $user->ttd_path ? 'Ganti tanda tangan' : 'Unggah tanda tangan' }}
            </label>
            <input id="ttd-file" name="ttd" type="file" accept="image/png,image/jpeg" required
                class="w-full rounded-lg border text-sm text-gray-700 file:mr-3 file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium @error('ttd') border-red-500 @else border-gray-300 @enderror">
            @error('ttd')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror
            <p class="text-xs text-gray-400 mt-1.5">
                PNG atau JPG, maksimal 2 MB. Potong gambar rapat di sekitar tanda tangan; PNG berlatar transparan paling rapi.
            </p>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <x-submit-button loadingText="Menyimpan...">Simpan tanda tangan</x-submit-button>

            @if ($user->ttd_path)
                <button type="submit" form="hapus-ttd" class="text-sm font-semibold text-red-600 hover:text-red-800 hover:underline">
                    Hapus
                </button>
            @endif

            @if (in_array(session('status'), ['ttd-updated', 'ttd-deleted'], true))
                <p class="text-sm text-green-600 font-medium">
                    {{ session('status') === 'ttd-updated' ? 'Tanda tangan tersimpan.' : 'Tanda tangan dihapus.' }}
                </p>
            @endif
        </div>
    </form>

    @if ($user->ttd_path)
        <form id="hapus-ttd" method="post" action="{{ route('profile.ttd.destroy') }}"
            onsubmit="return confirm('Hapus tanda tangan Anda?');">
            @csrf
            @method('delete')
        </form>
    @endif
</section>
