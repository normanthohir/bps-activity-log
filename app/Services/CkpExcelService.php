<?php

namespace App\Services;

use App\Models\CkpArsip;
use App\Support\TandaTangan;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Drawing as UkuranGambar;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

/**
 * Membuat XLSX berformat CKP-T dan CKP-R dari snapshot arsip di database.
 * Jumlah baris data tepat mengikuti jumlah kegiatan (tanpa baris cadangan kosong).
 * Mempertahankan identitas, header, logo, footer, merge, dan style asli template.
 */
class CkpExcelService
{
    private const BULAN = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    /** @return string Absolute path file sementara, wajib dihapus setelah dipindahkan ke Storage. */
    public function generate(CkpArsip $arsip): string
    {
        $path = config('ckp.path_template');
        if (!is_string($path) || !is_file($path)) {
            throw new RuntimeException('Template CKP belum tersedia di storage/app/templates/ckp_format.xlsx.');
        }
        $arsip->loadMissing('items');
        $utama = $arsip->items->where('jenis', 'UTAMA')->values();
        $tambahan = $arsip->items->where('jenis', 'TAMBAHAN')->values();
        if ($utama->isEmpty() && $tambahan->isEmpty()) {
            throw new RuntimeException('Arsip tidak memiliki kegiatan untuk diekspor.');
        }

        [$tahun, $bulan] = array_map('intval', explode('-', $arsip->periode));
        $awal = Carbon::create($tahun, $bulan, 1);
        $excel = IOFactory::load($path);
        try {
            $target = $excel->getSheet(0);
            $capaian = $excel->getSheet(1);
            // Template memuat contoh TTD; buang agar tidak ikut ke CKP pegawai lain.
            $this->hapusTtdTemplate($target, 43, 48);
            $this->hapusTtdTemplate($capaian, 55, 60);
            $this->isiCkpT($target, $arsip, $utama, $tambahan, $awal);
            $this->isiCkpR($capaian, $arsip, $utama, $tambahan, $awal);

            $namaBulan = strtoupper(self::BULAN[$bulan]);
            $target->setTitle('CKP-T ' . $namaBulan);
            $capaian->setTitle('CKP-R ' . $namaBulan);
            $excel->setActiveSheetIndex(1);

            $temp = tempnam(sys_get_temp_dir(), 'ckp_');
            if ($temp === false) throw new RuntimeException('Tidak bisa membuat file CKP sementara.');
            $xlsx = $temp . '.xlsx';
            @unlink($temp);
            try {
                IOFactory::createWriter($excel, 'Xlsx')->save($xlsx);
            } catch (\Throwable $e) {
                @unlink($xlsx);
                throw $e;
            }
            return $xlsx;
        } finally {
            $excel->disconnectWorksheets();
        }
    }

    private function isiCkpT(Worksheet $sheet, CkpArsip $arsip, Collection $utama, Collection $tambahan, Carbon $awal): void
    {
        $nU = $utama->count();
        $nT = $tambahan->count();
        $extra = $nT > 0 ? 1 + $nT : 0;

        // Tambahan pada CKP-T: disisipkan lebih dulu, saat referensi gaya baris 39 masih ada.
        if ($nT > 0) {
            $sheet->insertNewRowBefore(40, $extra);
            $this->gayaLabel($sheet, 40, 'H');
            $this->teks($sheet, 'A40', 'TAMBAHAN');
            for ($r = 41; $r < 41 + $nT; $r++) {
                $this->gayaBaris($sheet, $r, 39, 'H');
            }
        }

        // 27 baris default CKP-T (13..39) menjadi tepat nU baris.
        $deltaU = $this->ubahJumlahBaris($sheet, 13, 27, $nU, 'H');
        $startTambahan = 14 + $nU;
        $rowJumlah = 40 + $extra + $deltaU;
        $offsetFooter = $extra + $deltaU;

        $this->identitas($sheet, $arsip, $awal, 'TARGET KINERJA PEGAWAI');
        $this->isiBaris($sheet, $utama, 13, false);
        if ($nT > 0) $this->isiBaris($sheet, $tambahan, $startTambahan, false);

        $ranges = $this->ranges('G', $nU, 13, $nT, $startTambahan);
        if ($ranges) $sheet->setCellValue("G{$rowJumlah}", '=SUM(' . implode(',', $ranges) . ')');
        $sheet->setCellValue('B' . (43 + $offsetFooter), 'Tanggal: ' . $this->tanggal($awal->copy()->subDay()));
        $this->tandaTangan($sheet, $arsip, 49 + $offsetFooter, 50 + $offsetFooter, 'C', 'E');
        $this->halaman($sheet, 'H', 51 + $offsetFooter);
    }

    private function isiCkpR(Worksheet $sheet, CkpArsip $arsip, Collection $utama, Collection $tambahan, Carbon $awal): void
    {
        $nU = $utama->count();
        $nT = $tambahan->count();

        // Resize dari BAWAH ke ATAS agar indeks template tidak salah bergeser.
        $deltaT = $this->ubahJumlahBaris($sheet, 41, 7, $nT, 'K');
        $deltaU = $this->ubahJumlahBaris($sheet, 13, 27, $nU, 'K');
        $offset = $deltaU + $deltaT;
        $startTambahan = 14 + $nU; // 1 baris label TAMBAHAN di antara blok
        $rowJumlah = 48 + $offset;
        $rowRata = 49 + $offset;
        $rowCkp = 50 + $offset;

        $this->identitas($sheet, $arsip, $awal, 'CAPAIAN KINERJA PEGAWAI');
        $this->isiBaris($sheet, $utama, 13, true);
        $this->isiBaris($sheet, $tambahan, $startTambahan, true);

        $rentangPersen = $this->ranges('G', $nU, 13, $nT, $startTambahan);
        $sheet->setCellValue("G{$rowRata}", $rentangPersen
            ? '=IFERROR(AVERAGE(' . implode(',', $rentangPersen) . '),0)'
            : '=0');
        $sheet->setCellValue("G{$rowCkp}", "=G{$rowRata}");
        $sheet->getStyle("G{$rowRata}:G{$rowCkp}")->getNumberFormat()->setFormatCode('0.00');
        $rentangKredit = $this->ranges('J', $nU, 13, $nT, $startTambahan);
        if ($rentangKredit) $sheet->setCellValue("J{$rowJumlah}", '=SUM(' . implode(',', $rentangKredit) . ')');

        $sheet->setCellValue('B' . (53 + $offset), 'Tanggal: ' . $this->tanggal($awal->copy()->addMonth()));
        $this->tandaTangan($sheet, $arsip, 61 + $offset, 62 + $offset, 'C', 'I');
        $this->halaman($sheet, 'K', 71 + $offset);
    }

    /**
     * Mengurangi baris cadangan atau menambah baris dengan gaya tabel asal.
     * Satu blok dimulai pada $start dan berisi $kapasitas baris template.
     * @return int Selisih jumlah baris sesudah modifikasi.
     */
    private function ubahJumlahBaris(Worksheet $sheet, int $start, int $kapasitas, int $jumlah, string $kolomAkhir): int
    {
        $delta = $jumlah - $kapasitas;
        if ($delta < 0) {
            // Hapus merge pada baris yang memang akan dibuang.
            $awalHapus = $start + $jumlah;
            $akhirHapus = $start + $kapasitas - 1;
            foreach (array_keys($sheet->getMergeCells()) as $range) {
                if (preg_match('/^B(\d+):C\1$/', $range, $m)
                    && (int)$m[1] >= $awalHapus && (int)$m[1] <= $akhirHapus) {
                    $sheet->unmergeCells($range);
                }
            }
            $sheet->removeRow($awalHapus, -$delta);
        } elseif ($delta > 0) {
            $at = $start + $kapasitas;
            $contoh = $at - 1;
            $sheet->insertNewRowBefore($at, $delta);
            for ($r = $at; $r < $at + $delta; $r++) {
                $this->gayaBaris($sheet, $r, $contoh, $kolomAkhir);
            }
        }
        return $delta;
    }

    private function gayaBaris(Worksheet $sheet, int $baris, int $contoh, string $kolomAkhir): void
    {
        foreach (range('A', $kolomAkhir) as $col) {
            $sheet->duplicateStyle($sheet->getStyle("{$col}{$contoh}"), "{$col}{$baris}");
        }
        $sheet->mergeCells("B{$baris}:C{$baris}");
        $sheet->getRowDimension($baris)->setRowHeight(19);
    }

    private function gayaLabel(Worksheet $sheet, int $baris, string $kolomAkhir): void
    {
        $sheet->duplicateStyle($sheet->getStyle('A12'), "A{$baris}:{$kolomAkhir}{$baris}");
        $sheet->mergeCells("A{$baris}:{$kolomAkhir}{$baris}");
        $sheet->getRowDimension($baris)->setRowHeight(18);
    }

    private function identitas(Worksheet $sheet, CkpArsip $arsip, Carbon $awal, string $judul): void
    {
        $sheet->setCellValue('A2', $judul . ' TAHUN ' . $awal->year);
        $this->teks($sheet, 'C4', ': ' . config('ckp.satuan_organisasi', 'Badan Pusat Statistik Kota Ambon'));
        $this->teks($sheet, 'C5', ': ' . $arsip->nama_pegawai);
        $this->teks($sheet, 'C6', ': ' . ($arsip->nama_jabatan ?: '-'));
        $this->teks($sheet, 'C7', ': 1–' . $awal->copy()->endOfMonth()->day . ' ' . self::BULAN[$awal->month] . ' ' . $awal->year);
    }

    private function isiBaris(Worksheet $sheet, Collection $items, int $start, bool $realisasi): void
    {
        foreach ($items as $i => $item) {
            $r = $start + $i;
            $sheet->setCellValue("A{$r}", $i + 1);
            $this->teks($sheet, "B{$r}", (string) $item->uraian_kegiatan);
            $this->teks($sheet, "D{$r}", (string) $item->satuan);
            $sheet->setCellValue("E{$r}", (float) $item->target_kuantitas);
            $tgl = Carbon::parse($item->tanggal_kegiatan)->format('d/m/Y');

            if ($realisasi) {
                $sheet->setCellValue("F{$r}", (float) $item->realisasi_kuantitas);
                $sheet->setCellValue("G{$r}", "=IFERROR(IF(E{$r}=0,0,MIN(100,F{$r}/E{$r}*100)),0)");
                if ($item->kualitas !== null) $sheet->setCellValue("H{$r}", (float) $item->kualitas);
                $this->teks($sheet, "I{$r}", (string) ($item->tim ?? ''));
                if ($item->angka_kredit !== null) $sheet->setCellValue("J{$r}", (float) $item->angka_kredit);
                $this->teks($sheet, "K{$r}", $tgl);
                $sheet->getStyle("G{$r}")->getNumberFormat()->setFormatCode('0.00');
            } else {
                $this->teks($sheet, "F{$r}", (string) ($item->tim ?? ''));
                if ($item->angka_kredit !== null) $sheet->setCellValue("G{$r}", (float) $item->angka_kredit);
                $this->teks($sheet, "H{$r}", $tgl);
            }
            $sheet->getStyle("B{$r}")->getAlignment()->setWrapText(true);
            $sheet->getRowDimension($r)->setRowHeight(mb_strlen($item->uraian_kegiatan) > 100 ? 46 : 24);
            $note = $sheet->getComment("B{$r}");
            $note->setAuthor('CKP Builder');
            $note->getText()->createTextRun(mb_substr(
                'Sumber laporan_harian #' . $item->laporan_harian_id
                . "\nOutput: " . ($item->output_laporan ?: '-')
                . "\nTugas: " . ($item->judul_tugas ?: '-'), 0, 5000
            ));
        }
    }

    /** @return string[] */
    private function ranges(string $kolom, int $utama, int $awalUtama, int $tambahan, int $awalTambahan): array
    {
        $out = [];
        if ($utama > 0) $out[] = "{$kolom}{$awalUtama}:{$kolom}" . ($awalUtama + $utama - 1);
        if ($tambahan > 0) $out[] = "{$kolom}{$awalTambahan}:{$kolom}" . ($awalTambahan + $tambahan - 1);
        return $out;
    }

    private function tandaTangan(Worksheet $sheet, CkpArsip $arsip, int $rowNama, int $rowNip, string $colPegawai, string $colAtasan): void
    {
        $this->teks($sheet, "{$colPegawai}{$rowNama}", $arsip->nama_pegawai);
        $this->teks($sheet, "{$colPegawai}{$rowNip}", $this->nip($arsip->nip_pegawai));
        $this->teks($sheet, "{$colAtasan}{$rowNama}", $arsip->nama_atasan ?: '');
        $this->teks($sheet, "{$colAtasan}{$rowNip}", $this->nip($arsip->nip_atasan));
        $this->gambarTtd($sheet, TandaTangan::pathAbsolut($arsip->user), $colPegawai, $rowNama);
    }

    /** Hapus gambar di kolom TTD pegawai (C) pada rentang baris template asli. */
    private function hapusTtdTemplate(Worksheet $sheet, int $barisAwal, int $barisAkhir): void
    {
        $gambar = $sheet->getDrawingCollection();
        foreach (array_keys($gambar->getArrayCopy()) as $key) {
            if (preg_match('/^C(\d+)$/', $gambar[$key]->getCoordinates(), $m)
                && (int) $m[1] >= $barisAwal && (int) $m[1] <= $barisAkhir) {
                $gambar->offsetUnset($key);
            }
        }
    }

    /** Letakkan TTD di tengah kolom, tepat di atas nama (ruang 5 baris x 20 px). */
    private function gambarTtd(Worksheet $sheet, ?string $path, string $kolom, int $rowNama): void
    {
        if ($path === null) return;

        $gambar = new Drawing();
        $gambar->setName('TTD Pegawai');
        $gambar->setPath($path);
        $gambar->setResizeProportional(true);
        $gambar->setWidthAndHeight(240, 96);

        $lebarKolom = UkuranGambar::cellDimensionToPixels(
            $sheet->getColumnDimension($kolom)->getWidth(),
            $sheet->getParent()->getDefaultStyle()->getFont()
        );
        $gambar->setCoordinates($kolom . ($rowNama - 5));
        $gambar->setOffsetX(max(0, intdiv($lebarKolom - $gambar->getWidth(), 2)));
        $gambar->setOffsetY(2);
        $gambar->setWorksheet($sheet);
    }

    private function nip(?string $nip): string
    {
        $nip = preg_replace('/\D+/', '', (string) $nip);
        if (!$nip) return '';
        return 'NIP. ' . $nip;
    }

    private function tanggal(Carbon $tanggal): string
    {
        return $tanggal->day . ' ' . self::BULAN[$tanggal->month] . ' ' . $tanggal->year;
    }

    private function teks(Worksheet $sheet, string $cell, string $text): void
    {
        // Cegah formula injection dari isi uraian, tim, nama pegawai, dsb.
        $sheet->setCellValueExplicit($cell, $text, DataType::TYPE_STRING);
    }

    private function halaman(Worksheet $sheet, string $akhirKolom, int $akhirBaris): void
    {
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);
        $sheet->getPageSetup()->setPrintArea("A1:{$akhirKolom}{$akhirBaris}");
    }
}
