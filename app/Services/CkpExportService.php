<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

class CkpExportService
{
    private const BULAN = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    /**
     * @return array{0:string,1:string} [path file temporary, nama file unduhan]
     */
    public function buatFile(Model $user, int $bulan, int $tahun): array
    {
        if ($bulan < 1 || $bulan > 12 || $tahun < 2000 || $tahun > 2100) {
            throw new \DomainException('Periode tidak valid.');
        }

        $awal = Carbon::create($tahun, $bulan, 1, 0, 0, 0);
        $akhirEksklusif = $awal->copy()->addMonth();
        $laporan = $this->ambilLaporan($user, $awal, $akhirEksklusif);

        if ($laporan->isEmpty()) {
            throw new \DomainException(
                'Tidak ada laporan berstatus selesai untuk akun Anda pada ' . self::BULAN[$bulan] . " {$tahun}."
            );
        }

        // Setiap laporan selesai tetap menjadi satu baris, termasuk saat tugas sama.
        // Tidak melakukan agregasi yang menghilangkan laporan harian.
        $data = $laporan->map(fn ($item) => $this->normalisasi($item));
        $utama = $data->filter(fn ($item) => $item['jenis'] === 'UTAMA')->values();
        $tambahan = $data->filter(fn ($item) => $item['jenis'] === 'TAMBAHAN')->values();

        $pathTemplate = config('ckp.path_template');
        if (!is_string($pathTemplate) || !is_file($pathTemplate)) {
            throw new RuntimeException('Template CKP tidak ditemukan: ' . (string) $pathTemplate);
        }

        // Memastikan nama jabatan dan atasan sudah dimuat jika relasinya tersedia.
        foreach (['jabatan', 'atasan'] as $relasi) {
            if (method_exists($user, $relasi)) {
                $user->loadMissing($relasi);
            }
        }

        $spreadsheet = IOFactory::load($pathTemplate);

        try {
            $sheetT = $spreadsheet->getSheet(0);
            $sheetR = $spreadsheet->getSheet(1);

            $this->isiTarget($sheetT, $user, $utama, $awal);
            $this->isiRealisasi($sheetR, $user, $utama, $tambahan, $awal);

            $namaBulan = self::BULAN[$bulan];
            $sheetT->setTitle('CKP-T ' . strtoupper($namaBulan));
            $sheetR->setTitle('CKP-R ' . strtoupper($namaBulan));
            $spreadsheet->setActiveSheetIndex(1);

            // Tulis ke file sementara. File otomatis dihapus setelah diunduh.
            $temp = tempnam(sys_get_temp_dir(), 'ckp_');
            if ($temp === false) {
                throw new RuntimeException('Gagal membuat file sementara CKP.');
            }
            $path = $temp . '.xlsx';
            @unlink($temp);

            try {
                IOFactory::createWriter($spreadsheet, 'Xlsx')->save($path);
            } catch (\Throwable $e) {
                @unlink($path);
                throw $e;
            }

            $nama = trim((string) $user->name);
            $nama = preg_replace('/[\\\\\/:*?"<>|\x00-\x1F]/u', '', $nama) ?: 'Pegawai';
            $nama = mb_substr(trim(preg_replace('/\s+/u', ' ', $nama) ?: 'Pegawai'), 0, 100);
            $namaFile = "{$nama}_CKP {$namaBulan} {$tahun}.xlsx";

            return [$path, $namaFile];
        } finally {
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
        }
    }

    private function ambilLaporan(Model $user, Carbon $awal, Carbon $akhirEksklusif): Collection
    {
        $model = config('ckp.laporan_model');
        if (!is_string($model) || !class_exists($model) || !is_subclass_of($model, Model::class)) {
            throw new RuntimeException('Konfigurasi ckp.laporan_model belum menunjuk model Eloquent laporan yang benar.');
        }

        foreach (['user_id', 'status', 'tanggal', 'kegiatan'] as $nama) {
            if (blank(config("ckp.kolom.{$nama}"))) {
                throw new RuntimeException("Harap atur config/ckp.php: kolom '{$nama}'.");
            }
        }

        $kolomUser = config('ckp.kolom.user_id');
        $kolomStatus = config('ckp.kolom.status');
        $kolomTanggal = config('ckp.kolom.tanggal');

        return $model::query()
            // Model LaporanHarian::tugas() -> Tugas::bagian() sudah tersedia.
            // Eager loading mencegah query berulang untuk setiap laporan.
            ->with(['tugas.bagian'])
            ->where($kolomUser, $user->getKey())
            ->where($kolomStatus, config('ckp.status_selesai', 'selesai'))
            ->where($kolomTanggal, '>=', $awal->toDateString())
            ->where($kolomTanggal, '<', $akhirEksklusif->toDateString())
            ->orderBy($kolomTanggal)
            ->orderBy('id')
            ->get();
    }

    private function normalisasi(Model $laporan): array
    {
        // Kolom terverifikasi dari App\Models\LaporanHarian:
        //   uraian, output, tanggal, tugas_id, jam_mulai, jam_selesai, lokasi.
        // Relasi tugas menunjuk App\Models\Tugas dengan:
        //   judul, deskripsi, tenggat, status, bagian_id, bagian.nama_bagian.
        $tugas = $laporan->tugas;
        $judulTugas = trim((string) ($tugas?->judul ?? ''));
        $uraian = trim((string) $this->nilai($laporan, 'kegiatan', ''));
        $output = trim((string) $this->nilai($laporan, 'output', ''));

        if ($judulTugas !== '' && $uraian !== ''
            && mb_strtolower($judulTugas) !== mb_strtolower($uraian)) {
            $judul = $judulTugas . ' — ' . $uraian;
        } else {
            $judul = $uraian ?: $judulTugas;
        }
        if ($judul === '') {
            $judul = $output !== '' ? $output : 'Laporan harian #' . $laporan->getKey();
        }

        $jenisAsli = mb_strtoupper(trim((string) $this->nilai(
            $laporan, 'jenis_ckp', config('ckp.jenis_default', 'UTAMA')
        )));
        $jenis = str_contains($jenisAsli, 'TAMBAHAN') ? 'TAMBAHAN' : 'UTAMA';
        $tanggal = $this->nilai($laporan, 'tanggal');

        return [
            'laporan_id' => (string) $laporan->getKey(),
            // Sel Excel dibatasi untuk keamanan dan agar layout tetap terbaca.
            'kegiatan' => mb_substr($judul, 0, 1500),
            'uraian_asli' => $uraian,
            'output' => $output,
            'jenis' => $jenis,
            'satuan' => (string) ($this->nilai(
                $laporan, 'satuan', config('ckp.satuan_default', 'Kegiatan')
            ) ?: 'Kegiatan'),
            // Satu LAPORAN SELESAI = 1 unit, bukan target SKP/CKP resmi.
            // Model Tugas tidak memiliki field target, realisasi ataupun kualitas.
            'target' => $this->angka($laporan, 'target', (float) config('ckp.target_default', 1)),
            'realisasi' => $this->angka($laporan, 'realisasi', (float) config('ckp.realisasi_default', 1)),
            // Bagian tugas BUKAN otomatis Tim CKP; tidak disamakan diam-diam.
            'tim' => trim((string) $this->nilai($laporan, 'tim', '')),
            'angka_kredit' => $this->angkaOpsional($laporan, 'angka_kredit'),
            'kualitas' => $this->angkaOpsional($laporan, 'kualitas'),
            'tanggal' => $tanggal ? Carbon::parse($tanggal)->format('d-m-Y') : '',
            'jam_mulai' => (string) ($laporan->jam_mulai ?? ''),
            'jam_selesai' => (string) ($laporan->jam_selesai ?? ''),
            'lokasi' => trim((string) ($laporan->lokasi ?? '')),
            'tugas_id' => $laporan->tugas_id ?? null,
            'tugas_judul' => $judulTugas,
            'tugas_deskripsi' => trim((string) ($tugas?->deskripsi ?? '')),
            'tugas_tenggat' => $tugas?->tenggat
                ? Carbon::parse($tugas->tenggat)->format('d-m-Y')
                : '',
            'tugas_status' => trim((string) ($tugas?->status ?? '')),
            'tugas_bagian' => trim((string) ($tugas?->bagian?->nama_bagian ?? '')),
            'disetujui_pada' => $laporan->disetujui_pada
                ? Carbon::parse($laporan->disetujui_pada)->format('d-m-Y H:i')
                : null,
        ];
    }

    private function nilai(Model $laporan, string $namaKolom, mixed $default = null): mixed
    {
        $path = config("ckp.kolom.{$namaKolom}");
        if (!is_string($path) || trim($path) === '') {
            return $default;
        }
        $nilai = data_get($laporan, $path);
        return $nilai === null || $nilai === '' ? $default : $nilai;
    }

    private function angka(Model $laporan, string $namaKolom, float $default): float|int
    {
        $nilai = $this->nilai($laporan, $namaKolom, $default);
        if (!is_numeric($nilai)) {
            throw new RuntimeException("Nilai {$namaKolom} tidak numerik pada laporan ID {$laporan->getKey()}.");
        }
        return (float) $nilai;
    }

    private function angkaOpsional(Model $laporan, string $namaKolom): ?float
    {
        $nilai = $this->nilai($laporan, $namaKolom);
        if ($nilai === null || $nilai === '') {
            return null;
        }
        if (!is_numeric($nilai)) {
            throw new RuntimeException("Nilai {$namaKolom} tidak numerik pada laporan ID {$laporan->getKey()}.");
        }
        return (float) $nilai;
    }

    private function isiTarget(Worksheet $sheet, Model $user, Collection $utama, Carbon $awal): void
    {
        $ekstra = max(0, $utama->count() - 27);
        if ($ekstra > 0) {
            $sheet->insertNewRowBefore(40, $ekstra);
            $this->formatBarisTambahan($sheet, 40, $ekstra, 39, 'H');
        }
        // Baris JUMLAH menggunakan sel gabungan A:F: tidak boleh diisi rumus di E.

        $this->identitas($sheet, $user, $awal, 'TARGET KINERJA PEGAWAI');
        $this->isiBaris($sheet, $utama, 13, false);

        $sheet->setCellValue('B' . (43 + $ekstra), 'Tanggal: ' . $this->tanggalIndonesia($awal->copy()->subDay()));
        $this->tandaTangan($sheet, $user, 49 + $ekstra, 50 + $ekstra, 'C', 'E');
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);
    }

    private function isiRealisasi(Worksheet $sheet, Model $user, Collection $utama, Collection $tambahan, Carbon $awal): void
    {
        $ekstraUtama = max(0, $utama->count() - 27);
        if ($ekstraUtama > 0) {
            $sheet->insertNewRowBefore(40, $ekstraUtama);
            $this->formatBarisTambahan($sheet, 40, $ekstraUtama, 39, 'K');
        }

        $awalTambahan = 41 + $ekstraUtama;
        $ekstraTambahan = max(0, $tambahan->count() - 7);
        if ($ekstraTambahan > 0) {
            $at = 48 + $ekstraUtama;
            $sheet->insertNewRowBefore($at, $ekstraTambahan);
            $this->formatBarisTambahan($sheet, $at, $ekstraTambahan, $at - 1, 'K');
        }

        $shift = $ekstraUtama + $ekstraTambahan;
        $rowJumlah = 48 + $shift;
        $rowRata = 49 + $shift;
        $rowCkp = 50 + $shift;

        $this->identitas($sheet, $user, $awal, 'CAPAIAN KINERJA PEGAWAI');
        $this->isiBaris($sheet, $utama, 13, true);
        $this->isiBaris($sheet, $tambahan, $awalTambahan, true);

        // Baris JUMLAH pada template merupakan merged cell A:F.
        // Hanya hitung sel data laporan, bukan baris subjudul/sel kosong.
        $rentang = [];
        if ($utama->isNotEmpty()) {
            $rentang[] = 'G13:G' . (12 + $utama->count());
        }
        if ($tambahan->isNotEmpty()) {
            $rentang[] = 'G' . $awalTambahan . ':G' . ($awalTambahan + $tambahan->count() - 1);
        }
        $formulaRata = $rentang
            ? '=IFERROR(AVERAGE(' . implode(',', $rentang) . '),0)'
            : '=0';
        $sheet->setCellValue("G{$rowRata}", $formulaRata);
        $sheet->setCellValue("G{$rowCkp}", "=G{$rowRata}");

        $sheet->setCellValue('B' . (53 + $shift), 'Tanggal: ' . $this->tanggalIndonesia($awal->copy()->addMonth()));
        $this->tandaTangan($sheet, $user, 61 + $shift, 62 + $shift, 'C', 'I');
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);
    }

    private function identitas(Worksheet $sheet, Model $user, Carbon $awal, string $judul): void
    {
        $akhir = $awal->copy()->endOfMonth();
        $sheet->setCellValue('A2', "{$judul} TAHUN {$awal->year}");
        $this->teks($sheet, 'C4', ': ' . config('ckp.satuan_organisasi'));
        $this->teks($sheet, 'C5', ': ' . (string) $user->name);

        $jabatan = method_exists($user, 'jabatan')
            ? data_get($user, 'jabatan.nama_jabatan', '')
            : '';
        $this->teks($sheet, 'C6', ': ' . ($jabatan ?: '-'));
        $this->teks($sheet, 'C7', ': 1–' . $akhir->day . ' ' . self::BULAN[$awal->month] . ' ' . $awal->year);
    }

    private function isiBaris(Worksheet $sheet, Collection $data, int $awalBaris, bool $realisasi): void
    {
        foreach ($data as $index => $item) {
            $r = $awalBaris + $index;
            $sheet->setCellValue("A{$r}", $index + 1);
            $this->teks($sheet, "B{$r}", $item['kegiatan']);
            $this->catatanLaporan($sheet, "B{$r}", $item);
            $this->teks($sheet, "D{$r}", $item['satuan']);
            $sheet->setCellValue("E{$r}", $item['target']);

            if ($realisasi) {
                $sheet->setCellValue("F{$r}", $item['realisasi']);
                $sheet->setCellValue("G{$r}", "=IF(E{$r}=0,IF(F{$r}=0,0,100),MIN(1,F{$r}/E{$r})*100)");
                if ($item['kualitas'] !== null) $sheet->setCellValue("H{$r}", $item['kualitas']);
                $this->teks($sheet, "I{$r}", $item['tim']);
                if ($item['angka_kredit'] !== null) $sheet->setCellValue("J{$r}", $item['angka_kredit']);
                $this->teks($sheet, "K{$r}", $item['tanggal']);
            } else {
                $this->teks($sheet, "F{$r}", $item['tim']);
                if ($item['angka_kredit'] !== null) $sheet->setCellValue("G{$r}", $item['angka_kredit']);
                $this->teks($sheet, "H{$r}", $item['tanggal']);
            }

            $sheet->getStyle("B{$r}")->getAlignment()->setWrapText(true);
            if (mb_strlen($item['kegiatan']) > 90) {
                $sheet->getRowDimension($r)->setRowHeight(32);
            }
        }
    }

    /**
     * Menjaga output & metadata laporan asli tanpa mengubah kolom CKP.
     * Informasi muncul sebagai Note/komentar Excel pada sel uraian kegiatan.
     */
    private function catatanLaporan(Worksheet $sheet, string $sel, array $item): void
    {
        $catatan = [
            'Sumber: laporan_harian #' . $item['laporan_id'],
            'Tanggal: ' . ($item['tanggal'] ?: '-'),
            'Status laporan: selesai',
        ];

        if ($item['uraian_asli'] !== '') {
            $catatan[] = 'Uraian asli laporan: ' . $item['uraian_asli'];
        }
        if ($item['tugas_judul'] !== '') {
            $catatan[] = 'Judul tugas: ' . $item['tugas_judul'];
        }
        if ($item['tugas_deskripsi'] !== '') {
            $catatan[] = 'Deskripsi tugas: ' . $item['tugas_deskripsi'];
        }
        if ($item['tugas_tenggat'] !== '') {
            $catatan[] = 'Tenggat tugas: ' . $item['tugas_tenggat'];
        }
        if ($item['tugas_status'] !== '') {
            $catatan[] = 'Status tugas: ' . $item['tugas_status'];
        }
        if ($item['tugas_bagian'] !== '') {
            $catatan[] = 'Bagian tugas: ' . $item['tugas_bagian'];
        }
        if ($item['output'] !== '') {
            $catatan[] = 'Output / Hasil: ' . $item['output'];
        }
        if (trim($item['jam_mulai']) !== '' || trim($item['jam_selesai']) !== '') {
            $catatan[] = 'Jam: ' . trim($item['jam_mulai']) . ' - ' . trim($item['jam_selesai']);
        }
        if (trim($item['lokasi']) !== '') {
            $catatan[] = 'Lokasi: ' . trim($item['lokasi']);
        }
        if ($item['tugas_id'] !== null) {
            $catatan[] = 'Tugas ID: ' . $item['tugas_id'];
        }
        if ($item['disetujui_pada'] !== null) {
            $catatan[] = 'Disetujui pada: ' . $item['disetujui_pada'];
        }

        // Excel membatasi panjang teks komentar; batasi untuk berkas besar.
        $isi = mb_substr(implode("\n", $catatan), 0, 8000);
        $komentar = $sheet->getComment($sel);
        $komentar->setAuthor('Sistem Laporan Harian');
        $komentar->getText()->createTextRun($isi);
    }

    private function formatBarisTambahan(Worksheet $sheet, int $mulai, int $jumlah, int $contoh, string $akhirKolom): void
    {
        for ($r = $mulai; $r < $mulai + $jumlah; $r++) {
            // Salin gaya masing-masing kolom, bukan satu gaya untuk seluruh baris.
            foreach (range('A', $akhirKolom) as $kolom) {
                $sheet->duplicateStyle(
                    $sheet->getStyle("{$kolom}{$contoh}"),
                    "{$kolom}{$r}"
                );
            }
            $sheet->mergeCells("B{$r}:C{$r}");
            $sheet->getRowDimension($r)->setRowHeight($sheet->getRowDimension($contoh)->getRowHeight());
        }
    }

    private function tandaTangan(Worksheet $sheet, Model $user, int $barisNama, int $barisNip, string $kolomPegawai, string $kolomAtasan): void
    {
        $this->teks($sheet, $kolomPegawai . $barisNama, (string) $user->name);
        $this->teks($sheet, $kolomPegawai . $barisNip, $this->formatNip($user->nip ?? null));

        $atasan = method_exists($user, 'atasan') ? data_get($user, 'atasan') : null;
        $this->teks($sheet, $kolomAtasan . $barisNama, $atasan?->name ?? '');
        $this->teks($sheet, $kolomAtasan . $barisNip, $this->formatNip($atasan?->nip ?? null));
    }

    private function formatNip(?string $nip): string
    {
        $angka = preg_replace('/\D+/', '', (string) $nip);
        if ($angka === '') return '';
        if (preg_match('/^(\d{8})(\d{6})(\d)(\d{3})$/', $angka, $m)) {
            return "NIP. {$m[1]} {$m[2]} {$m[3]} {$m[4]}";
        }
        return 'NIP. ' . $angka;
    }

    private function tanggalIndonesia(Carbon $tanggal): string
    {
        return $tanggal->day . ' ' . self::BULAN[$tanggal->month] . ' ' . $tanggal->year;
    }

    private function teks(Worksheet $sheet, string $sel, string $nilai): void
    {
        // Mencegah input kegiatan yang diawali '=' dieksekusi sebagai formula Excel.
        $sheet->setCellValueExplicit($sel, $nilai, DataType::TYPE_STRING);
    }
}
