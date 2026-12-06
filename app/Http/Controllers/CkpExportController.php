<?php

namespace App\Http\Controllers;

use App\Models\LaporanHarian;
use App\Services\CkpExportService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class CkpExportController extends Controller
{
    public function index(Request $request): View
    {
        // Ringkasan hanya untuk akun login dan periode yang sedang dipilih.
        $periode = $request->query('periode', now()->format('Y-m'));
        if (!is_string($periode) || !preg_match('/^(20\d{2}|2100)-(0[1-9]|1[0-2])$/', $periode)) {
            $periode = now()->format('Y-m');
        }

        [$tahun, $bulan] = array_map('intval', explode('-', $periode));
        $awal = Carbon::create($tahun, $bulan, 1)->startOfDay();
        $akhir = $awal->copy()->addMonth();

        $query = LaporanHarian::query()
            ->where('user_id', $request->user()->getKey())
            ->where('status', config('ckp.status_selesai', 'selesai'))
            ->where('tanggal', '>=', $awal->toDateString())
            ->where('tanggal', '<', $akhir->toDateString());

        $jumlahLaporan = (clone $query)->count();
        $laporanDenganTugas = (clone $query)->whereNotNull('tugas_id')->count();
        $tugasUnik = (clone $query)->whereNotNull('tugas_id')->distinct()->count('tugas_id');

        $user = $request->user();
        if (method_exists($user, 'jabatan')) {
            $user->loadMissing('jabatan');
        }

        return view('laporan.export-ckp', compact(
            'periode', 'jumlahLaporan', 'laporanDenganTugas', 'tugasUnik'
        ));
    }

    public function download(Request $request, CkpExportService $exporter): BinaryFileResponse|RedirectResponse
    {
        $validated = $request->validate([
            'periode' => ['required', 'date_format:Y-m'],
        ]);

        [$tahun, $bulan] = array_map('intval', explode('-', $validated['periode']));

        try {
            // User ID tidak diterima dari request: hanya laporan milik pengguna login.
            [$path, $namaFile] = $exporter->buatFile($request->user(), $bulan, $tahun);
        } catch (\DomainException $e) {
            return redirect()->route('laporan.ckp.form', [
                'periode' => $validated['periode'],
            ])->withErrors(['periode' => $e->getMessage()]);
        } catch (Throwable $e) {
            report($e);

            $pesan = config('app.debug')
                ? $e->getMessage()
                : 'Gagal membuat file CKP. Silakan hubungi administrator.';

            return redirect()->route('laporan.ckp.form', [
                'periode' => $validated['periode'],
            ])->withErrors(['periode' => $pesan]);
        }

        return response()->download($path, $namaFile, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
