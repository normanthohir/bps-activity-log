<x-app-layout>
    @php
        $isEdit = $jabatan->exists;
    @endphp

    <div class="max-w-5xl mx-auto py-8 px-4 sm:px-6 lg:px-8">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
            <div>
                <h1 class="text-xl font-semibold text-gray-900">
                    {{ $isEdit ? 'Edit Jabatan' : 'Tambah Jabatan' }}
                </h1>

                <p class="text-sm text-gray-500 mt-0.5">
                    {{ $isEdit
                        ? 'Perbarui nama jabatan yang digunakan oleh pegawai.'
                        : 'Tambahkan jabatan baru untuk digunakan oleh pegawai.' }}
                </p>
            </div>

            <a
                href="{{ route('admin.jabatan.index') }}"
                class="inline-flex items-center gap-1.5 bg-white border border-gray-200 hover:bg-gray-50 text-gray-700 text-sm font-medium px-4 py-2.5 rounded-lg transition-colors"
            >
                <svg
                    class="w-4 h-4"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    stroke-width="2"
                    aria-hidden="true"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"
                    />
                </svg>

                Kembali
            </a>
        </div>

        {{-- Form card --}}
        <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-200 bg-gray-50">
                <h2 class="text-sm font-semibold text-gray-900">
                    Informasi Jabatan
                </h2>

                <p class="text-xs text-gray-500 mt-1">
                    Isikan nama jabatan secara lengkap dan jelas.
                </p>
            </div>

            <form
                method="POST"
                action="{{ $isEdit
                    ? route('admin.jabatan.update', $jabatan)
                    : route('admin.jabatan.store') }}"
            >
                @csrf

                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="p-5 sm:p-6">
                    <div class="max-w-xl">
                        <label
                            for="nama_jabatan"
                            class="block text-sm font-medium text-gray-700 mb-2"
                        >
                            Nama Jabatan
                            <span class="text-red-500">*</span>
                        </label>

                        <input
                            type="text"
                            id="nama_jabatan"
                            name="nama_jabatan"
                            value="{{ old('nama_jabatan', $jabatan->nama_jabatan) }}"
                            placeholder="Contoh: Statistisi Ahli Pertama"
                            maxlength="100"
                            required
                            autofocus
                            aria-invalid="{{ $errors->has('nama_jabatan') ? 'true' : 'false' }}"
                            aria-describedby="nama_jabatan_help {{ $errors->has('nama_jabatan') ? 'nama_jabatan_error' : '' }}"
                            class="block w-full rounded-lg text-sm shadow-sm focus:border-[#1F3864] focus:ring-[#1F3864] {{ $errors->has('nama_jabatan') ? 'border-red-300' : 'border-gray-300' }}"
                        >

                        @error('nama_jabatan')
                            <p
                                id="nama_jabatan_error"
                                class="text-sm text-red-600 mt-2"
                            >
                                {{ $message }}
                            </p>
                        @enderror

                        <p
                            id="nama_jabatan_help"
                            class="text-xs text-gray-500 mt-2"
                        >
                            Maksimal 100 karakter. Nama jabatan tidak boleh sama
                            dengan jabatan yang sudah terdaftar.
                        </p>
                    </div>
                </div>

                <div class="flex flex-col-reverse sm:flex-row justify-end gap-3 px-5 py-4 sm:px-6 border-t border-gray-200 bg-gray-50">
                    <a
                        href="{{ route('admin.jabatan.index') }}"
                        class="inline-flex items-center justify-center bg-white border border-gray-200 hover:bg-gray-100 text-gray-700 text-sm font-medium px-4 py-2.5 rounded-lg transition-colors"
                    >
                        Batal
                    </a>

                    <button
                        type="submit"
                        class="inline-flex items-center justify-center gap-1.5 bg-[#1F3864] hover:bg-[#16294a] text-white text-sm font-medium px-4 py-2.5 rounded-lg transition-colors"
                    >
                        <svg
                            class="w-4 h-4"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="2"
                            aria-hidden="true"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="m4.5 12.75 6 6 9-13.5"
                            />
                        </svg>

                        {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Jabatan' }}
                    </button>
                </div>
            </form>
        </div>

    </div>
</x-app-layout>