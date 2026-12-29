<?php

namespace App\Support;

use App\Models\User;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Gambar tanda tangan (TTD) pengguna.
 * Disimpan di disk local yang privat, tidak dapat dibuka lewat URL publik.
 */
class TandaTangan
{
    private const DISK = 'local';
    private const LEBAR_MAKS = 1000;

    /** Simpan TTD baru, lalu hapus file TTD lama milik pengguna. */
    public static function simpan(User $user, UploadedFile $file): void
    {
        $gambar = self::keGambar($file);

        ob_start();
        imagepng($gambar);
        $png = (string) ob_get_clean();

        $path = "ttd/{$user->getKey()}/" . Str::uuid() . '.png';
        if (! Storage::disk(self::DISK)->put($path, $png)) {
            throw new RuntimeException('Gagal menyimpan tanda tangan di server.');
        }

        $lama = $user->ttd_path;
        $user->forceFill(['ttd_path' => $path])->save();

        if ($lama) {
            Storage::disk(self::DISK)->delete($lama);
        }
    }

    public static function hapus(User $user): void
    {
        $lama = $user->ttd_path;
        $user->forceFill(['ttd_path' => null])->save();

        if ($lama) {
            Storage::disk(self::DISK)->delete($lama);
        }
    }

    /** Hapus seluruh file TTD saat akun dihapus. */
    public static function hapusBerkas(User $user): void
    {
        Storage::disk(self::DISK)->deleteDirectory("ttd/{$user->getKey()}");
    }

    /** Path absolut file TTD, atau null jika pengguna belum mengunggahnya. */
    public static function pathAbsolut(?User $user): ?string
    {
        $path = $user?->ttd_path;

        return $path && Storage::disk(self::DISK)->exists($path)
            ? Storage::disk(self::DISK)->path($path)
            : null;
    }

    /** Ubah ke PNG berukuran wajar dengan arah yang benar; transparansi tetap dijaga. */
    private static function keGambar(UploadedFile $file): GdImage
    {
        $gambar = @imagecreatefromstring((string) $file->get());
        if ($gambar === false) {
            throw new \DomainException('Gambar tanda tangan tidak dapat dibaca. Coba simpan ulang sebagai PNG atau JPG.');
        }

        imagepalettetotruecolor($gambar);
        if (imagesx($gambar) > self::LEBAR_MAKS) {
            imagealphablending($gambar, false);
            $gambar = imagescale($gambar, self::LEBAR_MAKS);
        }

        // Foto HP menyimpan arah gambar di EXIF, yang diabaikan oleh Excel.
        if ($file->getMimeType() === 'image/jpeg' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($file->getRealPath());
            $putar = match ((int) ($exif['Orientation'] ?? 1)) {
                3 => 180,
                6 => -90,
                8 => 90,
                default => 0,
            };
            if ($putar !== 0) {
                $gambar = imagerotate($gambar, $putar, 0);
            }
        }

        imagealphablending($gambar, false);
        imagesavealpha($gambar, true);

        return $gambar;
    }
}
