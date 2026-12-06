<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jabatan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class JabatanController extends Controller
{
    public function index(): View
    {
        $jabatan = Jabatan::query()
            ->withCount(['users as pegawai_count'])
            ->orderBy('nama_jabatan')
            ->get();

        return view('admin.jabatan.index', compact('jabatan'));
    }

    public function create(): View
    {
        return view('admin.jabatan.form', [
            'jabatan' => new Jabatan(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);

        Jabatan::create($data);

        return redirect()
            ->route('admin.jabatan.index')
            ->with('success', 'Jabatan berhasil ditambahkan.');
    }

    public function edit(Jabatan $jabatan)
    {
        return view('admin.jabatan.form', [
            'jabatan' => $jabatan,
        ]);
    }
    public function update(
        Request $request,
        Jabatan $jabatan
    ): RedirectResponse {
        $data = $this->validatedData($request, $jabatan);

        $jabatan->update($data);

        return redirect()
            ->route('admin.jabatan.index')
            ->with('success', 'Jabatan berhasil diperbarui.');
    }

    public function destroy(Jabatan $jabatan): RedirectResponse
    {
        DB::transaction(function () use ($jabatan) {
            $record = Jabatan::query()
                ->lockForUpdate()
                ->findOrFail($jabatan->getKey());

            if ($record->users()->exists()) {
                throw ValidationException::withMessages([
                    'jabatan' => 'Jabatan masih digunakan oleh pegawai. '
                        . 'Pindahkan jabatan pegawai terlebih dahulu.',
                ]);
            }

            $record->delete();
        });

        return redirect()
            ->route('admin.jabatan.index')
            ->with('success', 'Jabatan berhasil dihapus.');
    }

    private function validatedData(
        Request $request,
        ?Jabatan $jabatan = null
    ): array {
        $unique = Rule::unique('jabatan', 'nama_jabatan');

        if ($jabatan !== null) {
            $unique->ignore($jabatan);
        }

        return $request->validate([
            'nama_jabatan' => [
                'required',
                'string',
                'max:100',
                $unique,
            ],
        ], [
            'nama_jabatan.required' => 'Nama jabatan wajib diisi.',
            'nama_jabatan.string' => 'Nama jabatan harus berupa teks.',
            'nama_jabatan.max' => 'Nama jabatan maksimal 100 karakter.',
            'nama_jabatan.unique' => 'Nama jabatan sudah terdaftar.',
        ]);
    }
}