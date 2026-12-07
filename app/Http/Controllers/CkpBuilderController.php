<?php

namespace App\Http\Controllers;

use App\Models\CkpArsip;
use App\Models\LaporanHarian;
use App\Services\CkpExcelService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CkpBuilderController extends Controller
{
    public function index(Request $request): View
    {
        $periode = $request->query('periode', old('periode', now()->format('Y-m')));
        if (!is_string($periode) || !preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $periode)) {
            $periode = now()->format('Y-m');
        }

        $laporan = $this->queryLaporan((int) $request->user()->getKey(), $periode)
            ->with('tugas')
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $arsip = CkpArsip::where('user_id', $request->user()->getKey())
            ->latest('id')->paginate(10)->withQueryString();

        $pegawai = $request->user();
        foreach (['jabatan', 'atasan'] as $relasi) {
            if (method_exists($pegawai, $relasi)) $pegawai->loadMissing($relasi);
        }

        return view('laporan.ckp-builder', compact('periode', 'laporan', 'arsip', 'pegawai'));
    }

    public function store(Request $request, CkpExcelService $excel): RedirectResponse
    {
        $raw = $request->input('items', []);
        if (!is_array($raw)) $raw = [];
        // Validasi field hanya untuk baris yang dicentang; baris tak dipilih diabaikan.
        $selected = array_values(array_filter($raw, fn ($row) =>
            is_array($row) && (string) ($row['selected'] ?? '') === '1'
        ));

        $data = Validator::make([
            'periode' => $request->input('periode'),
            'items' => $selected,
        ], [
            'periode' => ['required', 'date_format:Y-m', 'regex:/^20\d\d-(0[1-9]|1[0-2])$/'],
            'items' => ['required', 'array', 'min:1', 'max:2000'],
            'items.*.laporan_id' => ['required', 'integer', 'distinct'],
            'items.*.jenis' => ['required', 'in:UTAMA,TAMBAHAN'],
            'items.*.uraian' => ['required', 'string', 'max:1500'],
            'items.*.satuan' => ['required', 'string', 'max:100'],
            'items.*.target' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'items.*.realisasi' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'items.*.tim' => ['nullable', 'string', 'max:255'],
            'items.*.angka_kredit' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'items.*.kualitas' => ['nullable', 'numeric', 'between:0,100'],
        ], [
            'items.min' => 'Pilih minimal satu laporan untuk dimasukkan ke CKP.',
            'items.*.laporan_id.distinct' => 'Satu laporan tidak boleh dimasukkan dua kali.',
        ])->validate();

        $user = $request->user();
        $periode = $data['periode'];
        $ids = array_map('intval', array_column($data['items'], 'laporan_id'));
        $laporan = $this->queryLaporan((int) $user->getKey(), $periode)
            ->whereIn('id', $ids)->with('tugas')->get()->keyBy('id');

        if ($laporan->count() !== count($ids)) {
            throw ValidationException::withMessages([
                'items' => 'Ada laporan yang tidak ditemukan, bukan milik Anda, berbeda periode, atau belum disetujui. Segarkan halaman.',
            ]);
        }

        foreach (['jabatan', 'atasan'] as $relasi) {
            if (method_exists($user, $relasi)) $user->loadMissing($relasi);
        }

        $relativePath = null;
        $disk = config('ckp.disk_arsip', 'local');
        try {
            $arsip = DB::transaction(function () use ($user, $periode, $data, $laporan, $excel, $disk, &$relativePath) {
                $namaPegawai = trim((string) $user->name) ?: 'Pegawai';
                $fileSafe = preg_replace('/[\\\\\/:*?"<>|\x00-\x1F]/u', '', $namaPegawai) ?: 'Pegawai';
                $fileSafe = mb_substr(trim($fileSafe), 0, 80);
                $bulan = Carbon::createFromFormat('!Y-m', $periode)->locale('id')->translatedFormat('F Y');

                $arsip = CkpArsip::create([
                    'user_id' => $user->getKey(),
                    'periode' => $periode,
                    'nama_pegawai' => $namaPegawai,
                    'nip_pegawai' => $user->nip ?: null,
                    'nama_jabatan' => data_get($user, 'jabatan.nama_jabatan'),
                    'nama_atasan' => data_get($user, 'atasan.name'),
                    'nip_atasan' => data_get($user, 'atasan.nip'),
                    'jumlah_kegiatan' => count($data['items']),
                    'nama_file' => "{$fileSafe}_CKP {$bulan}.xlsx",
                    'path_file' => '',
                ]);

                foreach ($data['items'] as $index => $row) {
                    $source = $laporan->get((int) $row['laporan_id']);
                    $arsip->items()->create([
                        'laporan_harian_id' => $source->getKey(),
                        'urutan' => $index + 1,
                        'jenis' => $row['jenis'],
                        'uraian_kegiatan' => trim($row['uraian']),
                        'satuan' => trim($row['satuan']),
                        'target_kuantitas' => $row['target'],
                        'realisasi_kuantitas' => $row['realisasi'],
                        'tim' => isset($row['tim']) ? trim($row['tim']) : null,
                        'angka_kredit' => ($row['angka_kredit'] ?? '') !== '' ? $row['angka_kredit'] : null,
                        'kualitas' => ($row['kualitas'] ?? '') !== '' ? $row['kualitas'] : null,
                        'tanggal_kegiatan' => $source->tanggal,
                        'output_laporan' => $source->output,
                        'judul_tugas' => $source->tugas?->judul,
                    ]);
                }

                $arsip->load('items');
                $relativePath = 'ckp-arsip/' . $user->getKey() . '/' . $periode . '/ckp-' . $arsip->getKey() . '.xlsx';
                $pathTemp = $excel->generate($arsip);
                try {
                    $stream = fopen($pathTemp, 'rb');
                    if ($stream === false) throw new \RuntimeException('Tidak bisa membuka file Excel hasil export.');
                    try {
                        if (!Storage::disk($disk)->put($relativePath, $stream)) {
                            throw new \RuntimeException('Gagal menyimpan arsip Excel di server.');
                        }
                    } finally {
                        fclose($stream);
                    }
                } finally {
                    @unlink($pathTemp);
                }
                $arsip->update(['path_file' => $relativePath]);
                return $arsip;
            });
        } catch (Throwable $e) {
            if ($relativePath) Storage::disk($disk)->delete($relativePath);
            report($e);
            throw ValidationException::withMessages([
                'items' => 'Gagal menyimpan arsip CKP: ' . (config('app.debug') ? $e->getMessage() : 'Silakan hubungi administrator.'),
            ]);
        }

        return redirect()->route('laporan.ckp.form', ['periode' => $periode])
            ->with('success', "CKP berisi {$arsip->jumlah_kegiatan} kegiatan berhasil disimpan ke arsip. File dapat diunduh pada daftar arsip.");
    }

    public function download(Request $request, CkpArsip $arsip): StreamedResponse
    {
        abort_unless((int) $arsip->user_id === (int) $request->user()->getKey(), 403);
        $disk = config('ckp.disk_arsip', 'local');
        abort_unless(Storage::disk($disk)->exists($arsip->path_file), 404, 'File arsip tidak ditemukan.');
        return Storage::disk($disk)->download($arsip->path_file, $arsip->nama_file, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Hapus satu arsip milik pegawai yang login (bukan laporan harian aslinya).
     * File dipindahkan sementara agar dapat dikembalikan jika transaksi database gagal.
     */
    public function destroy(Request $request, CkpArsip $arsip): RedirectResponse
    {
        abort_unless((int) $arsip->user_id === (int) $request->user()->getKey(), 403);

        $disk = Storage::disk(config('ckp.disk_arsip', 'local'));
        $originalPath = (string) $arsip->path_file;
        $temporaryPath = null;
        $periode = $arsip->periode;

        try {
            DB::transaction(function () use ($request, $arsip, $disk, $originalPath, &$temporaryPath) {
                $record = CkpArsip::query()->lockForUpdate()->findOrFail($arsip->getKey());
                abort_unless((int) $record->user_id === (int) $request->user()->getKey(), 403);

                if ($originalPath !== '' && $disk->exists($originalPath)) {
                    $temporaryPath = 'ckp-arsip/.sampah/' . $record->getKey() . '-' . Str::uuid() . '.xlsx';
                    if (! $disk->move($originalPath, $temporaryPath)) {
                        throw new \RuntimeException('File XLSX tidak dapat dipindahkan untuk dihapus.');
                    }
                }

                // ckp_arsip_items ikut terhapus melalui foreign key cascadeOnDelete.
                $record->delete();
            });
        } catch (Throwable $e) {
            // Jika DB rollback setelah pemindahan, kembalikan file agar arsip tetap dapat diunduh.
            if ($temporaryPath !== null) {
                try {
                    if ($disk->exists($temporaryPath)) {
                        $disk->move($temporaryPath, $originalPath);
                    }
                } catch (Throwable $restoreError) {
                    report($restoreError);
                }
            }
            report($e);

            return back()->with('error', 'Arsip CKP gagal dihapus. Silakan coba lagi atau hubungi administrator.');
        }

        // DB sudah terhapus; buang file sementara secara permanen.
        if ($temporaryPath !== null) {
            try {
                if (! $disk->delete($temporaryPath)) {
                    throw new \RuntimeException('Gagal menghapus file sementara CKP: ' . $temporaryPath);
                }
            } catch (Throwable $e) {
                report($e);
                return redirect()->route('laporan.ckp.form', ['periode' => $periode])
                    ->with('error', 'Data arsip telah dihapus, tetapi pembersihan file server gagal. Hubungi administrator.');
            }
        }

        return redirect()->route('laporan.ckp.form', ['periode' => $periode])
            ->with('success', 'Arsip CKP dan file Excel berhasil dihapus. Laporan harian asli tetap tersedia.');
    }

    private function queryLaporan(int $userId, string $periode)
    {
        $start = Carbon::createFromFormat('!Y-m', $periode)->startOfMonth();
        $end = $start->copy()->addMonth();
        return LaporanHarian::query()
            ->where('user_id', $userId)
            ->where('status', config('ckp.status_terpilih', 'disetujui'))
            ->where('tanggal', '>=', $start->toDateString())
            ->where('tanggal', '<', $end->toDateString());
    }
}
