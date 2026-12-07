<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Import Jabatan dan Pengguna</title>
</head>
<body>
    <main>
        <h1>Import Jabatan dan Pengguna</h1>

        @if (session('success'))
            <p role="status">{{ session('success') }}</p>
        @endif

        @if ($errors->any())
            <div role="alert">
                <strong>Import gagal:</strong>

                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            action="{{ route('imports.store') }}"
            method="POST"
            enctype="multipart/form-data"
        >
            @csrf

            <p>
                <label for="jenis">Jenis data</label>

                <select id="jenis" name="jenis" required>
                    <option
                        value="jabatan"
                        @selected(old('jenis') === 'jabatan')
                    >
                        Jabatan
                    </option>

                    <option
                        value="users"
                        @selected(old('jenis') === 'users')
                    >
                        Pengguna
                    </option>
                </select>
            </p>

            <p>
                <label for="file">File Excel</label>

                <input
                    id="file"
                    type="file"
                    name="file"
                    accept=".xlsx,.xls"
                    required
                >
            </p>

            <p>Gunakan satu sheet. Ukuran maksimal 5 MB.</p>

            <button type="submit">Import Excel</button>
        </form>

        <h2>Kolom yang diperlukan</h2>

        <p>Jabatan: <code>nama_jabatan</code></p>

        <p>
            Pengguna:
            <code>name, email, password, nama_jabatan</code>
        </p>

        <p>
            Untuk pengguna lama, kosongkan password
            jika tidak ingin mengubahnya.
        </p>
    </main>
</body>
</html>