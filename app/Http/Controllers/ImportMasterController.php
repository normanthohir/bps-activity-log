<?php

namespace App\Http\Controllers;

use App\Imports\ImportsMaster;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class ImportMasterController extends Controller
{
    public function index()
    {
        return view('imports.index');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'jenis' => ['required', 'in:jabatan,users'],
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ]);

        $import = new ImportsMaster($data['jenis']);

        DB::transaction(function () use ($request, $import) {
            Excel::import($import, $request->file('file'));

            if ($import->diproses === 0) {
                throw ValidationException::withMessages([
                    'file' => 'File tidak berisi data yang dapat diimpor.',
                ]);
            }
        });

        return back()->with(
            'success',
            "Import berhasil. {$import->diproses} baris diproses."
        );
    }
}