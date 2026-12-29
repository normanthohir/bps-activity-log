<?php

namespace Tests\Feature;

use App\Models\CkpArsip;
use App\Models\LaporanHarian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class TandaTanganCkpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_pengguna_mengunggah_melihat_mengganti_dan_menghapus_ttd(): void
    {
        $user = User::factory()->create(['role' => 'staf']);

        $this->actingAs($user)->get(route('profile.ttd.show'))->assertNotFound();
        $this->unggah($user, 300, 100);
        $pertama = $user->refresh()->ttd_path;
        Storage::disk('local')->assertExists($pertama);
        $this->get(route('profile.ttd.show'))->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->unggah($user, 2000, 500);
        $kedua = $user->refresh()->ttd_path;
        Storage::disk('local')->assertMissing($pertama);
        $this->assertSame(1000, getimagesize(Storage::disk('local')->path($kedua))[0]);

        // Pengguna lain tidak melihat TTD ini.
        $this->actingAs(User::factory()->create())->get(route('profile.ttd.show'))->assertNotFound();

        $this->actingAs($user)->delete(route('profile.ttd.destroy'))->assertRedirect();
        $this->assertNull($user->refresh()->ttd_path);
        Storage::disk('local')->assertMissing($kedua);
    }

    public function test_file_bukan_gambar_ditolak_dan_ttd_terhapus_bersama_akun(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('profile.ttd.update'), [
            'ttd' => UploadedFile::fake()->create('ttd.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('ttd');

        $this->unggah($user, 300, 100);
        $path = $user->refresh()->ttd_path;
        $user->delete();
        Storage::disk('local')->assertMissing($path);
    }

    public function test_export_memakai_ttd_pengguna_yang_login(): void
    {
        $a = User::factory()->create(['role' => 'staf']);
        $b = User::factory()->create(['role' => 'staf']);
        $this->unggah($a, 300, 100);
        $this->unggah($b, 200, 150);

        foreach ([[$a, 1, 0], [$b, 30, 9]] as [$user, $utama, $tambahan]) {
            $excel = $this->export($user, $utama, $tambahan);
            $harapan = file_get_contents(Storage::disk('local')->path($user->refresh()->ttd_path));
            foreach ($excel->getAllSheets() as $sheet) {
                $gambar = $sheet->getDrawingCollection();
                $this->assertCount(1, $gambar);
                $this->assertSame($harapan, file_get_contents($gambar[0]->getPath()));
                // TTD berada lima baris di atas nama pegawai.
                $barisNama = (int) substr($gambar[0]->getCoordinates(), 1) + 5;
                $this->assertSame($user->name, $sheet->getCell("C{$barisNama}")->getValue());
            }
        }
    }

    public function test_export_tanpa_ttd_tidak_membawa_ttd_bawaan_template(): void
    {
        $user = User::factory()->create(['role' => 'staf']);

        foreach ($this->export($user, 2, 1)->getAllSheets() as $sheet) {
            $this->assertCount(0, $sheet->getDrawingCollection());
        }
    }

    private function unggah(User $user, int $lebar, int $tinggi): void
    {
        $this->actingAs($user)->post(route('profile.ttd.update'), [
            'ttd' => UploadedFile::fake()->image('ttd.png', $lebar, $tinggi),
        ])->assertSessionHasNoErrors()->assertRedirect();
    }

    private function export(User $user, int $utama, int $tambahan): Spreadsheet
    {
        $items = [];
        for ($i = 0; $i < $utama + $tambahan; $i++) {
            $laporan = LaporanHarian::create([
                'user_id' => $user->id, 'tanggal' => '2026-11-10', 'uraian' => "Kegiatan {$i}",
                'jam_mulai' => '08:00', 'jam_selesai' => '09:00', 'status' => 'disetujui',
            ]);
            $items[] = [
                'selected' => '1', 'laporan_id' => $laporan->id, 'jenis' => $i < $utama ? 'UTAMA' : 'TAMBAHAN',
                'uraian' => "Kegiatan {$i}", 'satuan' => 'Kegiatan', 'target' => 1, 'realisasi' => 1,
            ];
        }

        $this->actingAs($user)->post(route('laporan.ckp.store'), ['periode' => '2026-11', 'items' => $items])
            ->assertSessionHasNoErrors();

        $arsip = CkpArsip::where('user_id', $user->id)->latest('id')->firstOrFail();

        return IOFactory::load(Storage::disk('local')->path($arsip->path_file));
    }
}
