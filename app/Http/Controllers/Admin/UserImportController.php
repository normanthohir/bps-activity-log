<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Imports\ImportsMaster;
use App\Models\Jabatan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UserImportController extends Controller
{
    public function create(): View
    {
        $tabelJabatan = (new Jabatan())->getTable();
        $jabatanTersedia = Schema::hasColumn('users', 'jabatan_id')
            && Schema::hasTable($tabelJabatan);

        $daftarJabatan = $jabatanTersedia
            ? Jabatan::orderBy('nama_jabatan')->get(['id', 'nama_jabatan'])
            : collect();

        return view('admin.users.import', compact('daftarJabatan', 'jabatanTersedia'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ], [
            'file.required' => 'Pilih file Excel yang akan diimpor.',
            'file.mimes' => 'File harus berformat Excel (.xlsx atau .xls).',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        if (! Schema::hasColumn('users', 'jabatan_id') || ! Schema::hasTable((new Jabatan())->getTable())) {
            return back()->withErrors([
                'file' => 'Struktur jabatan belum siap: pastikan tabel Jabatan dan users.jabatan_id tersedia.',
            ]);
        }

        try {
            // Sesuai konstruktor ImportsMaster: selain 'jabatan' diproses sebagai user.
            $import = new ImportsMaster('user');
            Excel::import($import, $request->file('file'));

            if ($import->diproses === 0) {
                return back()->withErrors([
                    'file' => 'Tidak ada baris pegawai yang dapat diimpor. Pastikan data berada di sheet pertama.',
                ]);
            }

            return redirect()
                ->route('admin.users.import')
                ->with('success', "{$import->diproses} baris data pegawai berhasil diproses.");
        } catch (ValidationException $e) {
            // Pertahankan rincian baris dari validasi ImportsMaster.
            throw $e;
        } catch (\Throwable $e) {
            // Error teknis tersimpan untuk debugging, bukan ditampilkan mentah ke pengguna.
            Log::error('Import akun pegawai gagal', [
                'exception' => $e,
                'user_id' => auth()->id(),
            ]);

            return back()->withErrors([
                'file' => 'Import gagal karena terjadi kesalahan saat membaca file atau menyimpan data. '
                    . 'Periksa storage/logs/laravel.log untuk detail teknis.',
            ]);
        }
    }

    public function template(): BinaryFileResponse
    {
        $path = public_path('templates/Template_Import_Akun_Pegawai.xlsx');

        abort_unless(is_file($path), 404, 'Template Excel belum dipasang di folder public/templates.');

        return response()->download($path, 'Template_Import_Akun_Pegawai.xlsx');
    }
}
