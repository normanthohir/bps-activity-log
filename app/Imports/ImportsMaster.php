<?php

namespace App\Imports;

use App\Models\Jabatan;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class ImportsMaster implements ToCollection, WithHeadingRow, WithMultipleSheets
{
    public int $diproses = 0;

    private array $emailDiproses = [];
    private array $nipDiproses = [];
    private bool $memilikiKolomJabatan = false;
    private bool $memilikiTabelBagianUser = false;

    public function __construct(private string $jenis)
    {
    }

    /**
     * Hanya baca sheet pertama (index 0), abaikan sheet "Referensi Master Data".
     */
    public function sheets(): array
    {
        return [
            0 => $this,
        ];
    }

    public function collection(Collection $rows): void
    {
        $jumlah = DB::transaction(function () use ($rows): int {
            $diproses = 0;
            $atasanTertunda = [];
            $kepalaBagian = [];
            $penggunaYangDiimpor = [];

            if ($this->jenis !== 'jabatan') {
                $this->memilikiKolomJabatan = Schema::hasColumn('users', 'jabatan_id');
                $this->memilikiTabelBagianUser = Schema::hasTable('bagian_user');
            }

            foreach ($rows as $index => $row) {
                $rawData = $row->toArray();

                if (! collect($rawData)->contains(
                    fn ($value) => $value !== null && $this->bersihkanTeks($value) !== ''
                )) {
                    continue;
                }

                $data = $this->normalisasiBaris($rawData);

                if ($this->adalahBarisHeader($data) || $this->adalahBarisPanduan($data)) {
                    continue;
                }

                $baris = $index + 2;

                if ($this->jenis === 'jabatan') {
                    $this->importJabatan($data, $baris);
                } else {
                    $hasil = $this->importUser($data, $baris);
                    $penggunaYangDiimpor[] = $hasil['user_id'];
                    $atasanTertunda[] = $hasil;

                    if ($hasil['role'] === 'kepala_bagian') {
                        $bagianId = $hasil['bagian_id'];

                        if (isset($kepalaBagian[$bagianId])) {
                            $this->gagal(
                                $baris,
                                'Terdapat lebih dari satu kepala_bagian untuk bagian yang sama dalam file.'
                            );
                        }

                        $kepalaBagian[$bagianId] = $hasil['user_id'];
                    }
                }

                $diproses++;
            }

            if ($this->jenis !== 'jabatan') {
                $this->hubungkanAtasan($atasanTertunda);
                $this->sinkronKepalaBagian($penggunaYangDiimpor, $kepalaBagian);
            }

            return $diproses;
        });

        $this->diproses += $jumlah;
    }

    private function bersihkanTeks(mixed $nilai): string
    {
        if ($nilai === null) {
            return '';
        }

        // Hapus spasi biasa, non-breaking space (\u00A0), dan tanda petik tunggal di awal sel
        $teks = preg_replace('/^[\s\x{00A0}\']+|[\s\x{00A0}]+$/u', '', (string) $nilai);

        return $teks ?? '';
    }

    private function normalisasiBaris(array $rawData): array
    {
        $punyaKeyNamed = array_key_exists('name', $rawData)
            || array_key_exists('nama_lengkap', $rawData)
            || array_key_exists('email', $rawData)
            || array_key_exists('nama_jabatan', $rawData);

        if ($punyaKeyNamed) {
            return $rawData;
        }

        $values = array_values($rawData);

        if ($this->jenis === 'jabatan') {
            return [
                'nama_jabatan' => $values[0] ?? null,
            ];
        }

        return [
            'name' => $values[0] ?? null,
            'nip' => $values[1] ?? null,
            'email' => $values[2] ?? null,
            'password' => $values[3] ?? null,
            'role' => $values[4] ?? null,
            'kode_bagian' => $values[5] ?? null,
            'jabatan' => $values[6] ?? null,
            'nip_atasan' => $values[7] ?? null,
            'peran_tim' => $values[8] ?? null,
        ];
    }

    private function adalahBarisHeader(array $data): bool
    {
        $nama = mb_strtolower($this->bersihkanTeks($data['name'] ?? $data['nama_lengkap'] ?? ''));
        $email = mb_strtolower($this->bersihkanTeks($data['email'] ?? ''));
        $role = mb_strtolower($this->bersihkanTeks($data['role'] ?? ''));

        return in_array($nama, ['name', 'nama', 'nama_lengkap'], true)
            && $email === 'email'
            && $role === 'role';
    }

    private function adalahBarisPanduan(array $data): bool
    {
        $teksGabungan = mb_strtolower(implode(' ', array_map(
            fn ($v) => $this->bersihkanTeks($v),
            $data
        )));

        foreach (['wajib |', 'opsional |', 'opsional/unik |', 'wajib/unik |', 'lihat sheet referensi', '18 digit nip', 'email dinas (@bps.go.id)', 'ketua / anggota'] as $pola) {
            if (str_contains($teksGabungan, $pola)) {
                return true;
            }
        }

        return false;
    }

    private function importJabatan(array $data, int $baris): void
    {
        $data = [
            'nama_jabatan' => $this->bersihkanTeks($data['nama_jabatan'] ?? $data['jabatan'] ?? ''),
        ];

        $this->validasi($data, [
            'nama_jabatan' => ['required', 'string', 'max:100'],
        ], $baris);

        Jabatan::firstOrCreate($data);
    }

    private function importUser(array $row, int $baris): array
    {
        $nipMentah = $row['nip'] ?? null;
        $atasanNipMentah = $row['nip_atasan'] ?? $row['atasan_nip'] ?? null;

        $this->pastikanNipTeks($nipMentah, 'NIP', $baris);
        $this->pastikanNipTeks($atasanNipMentah, 'NIP atasan', $baris);

        $nama = $this->bersihkanTeks($row['name'] ?? $row['nama_lengkap'] ?? '');
        $nip = $this->bersihkanTeks($nipMentah);
        $email = mb_strtolower($this->bersihkanTeks($row['email'] ?? ''));
        $role = mb_strtolower($this->bersihkanTeks($row['role'] ?? ''));
        $role = str_replace([' ', '-'], '_', $role);
        $password = $this->bersihkanTeks($row['password'] ?? '');
        $namaJabatan = $this->bersihkanTeks($row['jabatan'] ?? $row['nama_jabatan'] ?? '');
        $jabatanId = $this->bersihkanTeks($row['jabatan_id'] ?? '');
        $peranTim = mb_strtolower($this->bersihkanTeks($row['peran_tim'] ?? ''));

        $this->validasi([
            'name' => $nama,
            'nip' => $nip,
            'email' => $email,
            'role' => $role,
            'password' => $password === '' ? null : $password,
            'nama_jabatan' => $namaJabatan === '' ? null : $namaJabatan,
            'jabatan_id' => $jabatanId === '' ? null : $jabatanId,
            'peran_tim' => $peranTim === '' ? null : $peranTim,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'nip' => ['required', 'regex:/^[0-9]{18}$/'],
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', Rule::in(['staf', 'kepala_bagian', 'kepala_bps', 'admin'])],
            'password' => ['nullable', 'string', 'min:8', 'max:72'],
            'nama_jabatan' => ['nullable', 'string', 'max:100'],
            'jabatan_id' => ['nullable', 'regex:/^[1-9][0-9]*$/'],
            'peran_tim' => ['nullable', Rule::in(['ketua', 'anggota'])],
        ], $baris);

        if (isset($this->emailDiproses[$email])) {
            $this->gagal($baris, "Email {$email} muncul lebih dari sekali dalam file.");
        }

        if (isset($this->nipDiproses[$nip])) {
            $this->gagal($baris, "NIP {$nip} muncul lebih dari sekali dalam file.");
        }

        $this->emailDiproses[$email] = true;
        $this->nipDiproses[$nip] = true;

        $userEmail = User::where('email', $email)->first();
        $userNip = User::where('nip', $nip)->first();

        if ($userEmail && $userNip && $userEmail->id !== $userNip->id) {
            $this->gagal($baris, 'Email dan NIP sudah dipakai oleh dua akun yang berbeda.');
        }

        if ($userEmail && $userEmail->nip !== null
            && (string) $userEmail->nip !== $nip) {
            $this->gagal($baris, 'Email sudah terdaftar dengan NIP yang berbeda.');
        }

        $user = $userEmail ?? $userNip ?? new User();
        $bagianId = $this->cariBagian($row, $role, $baris);
        $jabatanTerpilihId = $this->cariJabatan($jabatanId, $namaJabatan, $baris);

        $user->name = $nama;
        $user->nip = $nip;
        $user->email = $email;
        $user->role = $role;
        $user->bagian_id = $bagianId;

        if (! $user->exists || $password !== '') {
            $user->password = Hash::make($password !== '' ? $password : 'password');
        }

        if ($jabatanTerpilihId !== null) {
            $user->jabatan_id = $jabatanTerpilihId;
        }

        if (! $user->exists) {
            $user->email_verified_at = now();
        }

        $user->save();

        if ($this->memilikiTabelBagianUser) {
            $this->sinkronBagianUser((int) $user->id, $bagianId, $role, $peranTim);
        }

        $adalahKepalaBps = in_array($role, ['admin', 'kepala_bps'], true)
            || in_array(mb_strtolower($namaJabatan), [
                'kepala bps kabupaten/kota',
                'kepala bps kabupten/kota',
            ], true)
            || $jabatanTerpilihId === 1;

        return [
            'user_id' => (int) $user->id,
            'role' => $role,
            'adalah_kepala_bps' => $adalahKepalaBps,
            'bagian_id' => $bagianId,
            'baris' => $baris,
            'atasan_nip' => $this->bersihkanTeks($atasanNipMentah),
            'atasan_email' => mb_strtolower($this->bersihkanTeks($row['atasan_email'] ?? '')),
            'atasan_id' => $this->bersihkanTeks($row['atasan_id'] ?? ''),
            'atur_atasan' => array_key_exists('nip_atasan', $row)
                || array_key_exists('atasan_nip', $row)
                || array_key_exists('atasan_email', $row)
                || array_key_exists('atasan_id', $row),
        ];
    }

    private function sinkronBagianUser(int $userId, ?int $bagianId, string $role, string $peranTim): void
    {
        if ($bagianId === null || in_array($role, ['admin', 'kepala_bps'], true)) {
            return;
        }

        $peran = $peranTim !== ''
            ? $peranTim
            : ($role === 'kepala_bagian' ? 'ketua' : 'anggota');

        $existing = DB::table('bagian_user')
            ->where('bagian_id', $bagianId)
            ->where('user_id', $userId)
            ->first();

        if ($existing) {
            DB::table('bagian_user')
                ->where('bagian_id', $bagianId)
                ->where('user_id', $userId)
                ->update([
                    'peran_tim' => $peran,
                    'updated_at' => now(),
                ]);
        } else {
            DB::table('bagian_user')->insert([
                'bagian_id' => $bagianId,
                'user_id' => $userId,
                'peran_tim' => $peran,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function cariJabatan(string $jabatanId, string $namaJabatan, int $baris): ?int
    {
        if ($jabatanId === '' && $namaJabatan === '') {
            return null;
        }

        if (! $this->memilikiKolomJabatan) {
            $this->gagal($baris, 'Kolom users.jabatan_id belum tersedia. Jalankan migration jabatan_id terlebih dahulu.');
        }

        $jabatan = null;

        if ($jabatanId !== '') {
            $jabatan = Jabatan::find((int) $jabatanId);
            if (! $jabatan) {
                $this->gagal($baris, "jabatan_id {$jabatanId} tidak ditemukan pada data Jabatan.");
            }
        }

        if ($namaJabatan !== '') {
            $jabatanDariNama = Jabatan::whereRaw('LOWER(nama_jabatan) = ?', [mb_strtolower($namaJabatan)])->first();

            if (! $jabatanDariNama && in_array(mb_strtolower($namaJabatan), [
                'kepala bps kabupaten/kota',
                'kepala bps kabupten/kota',
            ], true)) {
                $jabatanDariNama = Jabatan::whereIn(DB::raw('LOWER(nama_jabatan)'), [
                    'kepala bps kabupaten/kota',
                    'kepala bps kabupten/kota',
                ])->first();
            }

            if ($jabatan && (! $jabatanDariNama || $jabatanDariNama->id !== $jabatan->id)) {
                $this->gagal($baris, 'jabatan_id dan nama jabatan menunjuk jabatan yang berbeda.');
            }

            if (! $jabatan) {
                if (! $jabatanDariNama) {
                    $this->gagal($baris, "Jabatan '{$namaJabatan}' tidak ditemukan. Tambahkan jabatan pada master terlebih dahulu.");
                }
                $jabatan = $jabatanDariNama;
            }
        }

        return (int) $jabatan->id;
    }

    private function cariBagian(array $row, string $role, int $baris): ?int
    {
        $pilihan = [
            'bagian_id' => $this->bersihkanTeks($row['bagian_id'] ?? ''),
            'kode_bagian' => $this->bersihkanTeks($row['kode_bagian'] ?? ''),
            'nama_bagian' => $this->bersihkanTeks($row['nama_bagian'] ?? ''),
            'bagian' => $this->bersihkanTeks($row['bagian'] ?? ''),
        ];

        $terisi = array_filter($pilihan, fn ($value) => $value !== '');

        if (in_array($role, ['admin', 'kepala_bps'], true)) {
            if ($terisi) {
                $this->gagal($baris, "Role {$role} tidak boleh memiliki bagian. Kosongkan kolom bagian.");
            }

            return null;
        }

        if (! $terisi) {
            $this->gagal($baris, "Role {$role} wajib mengisi kode_bagian atau nama_bagian.");
        }

        $bagianId = null;

        foreach ($terisi as $kolom => $nilai) {
            $query = DB::table('bagian');

            if ($kolom === 'bagian_id') {
                if (! ctype_digit($nilai)) {
                    $this->gagal($baris, 'bagian_id harus berupa angka ID database.');
                }

                $bagian = $query->where('id', (int) $nilai)->first();
            } elseif ($kolom === 'kode_bagian') {
                $bagian = $query->whereRaw('LOWER(kode_bagian) = ?', [mb_strtolower($nilai)])->first();
            } elseif ($kolom === 'nama_bagian') {
                $bagian = $query->whereRaw('LOWER(nama_bagian) = ?', [mb_strtolower($nilai)])->first();
            } else {
                $bagian = $query->where(function ($q) use ($nilai) {
                    $q->whereRaw('LOWER(kode_bagian) = ?', [mb_strtolower($nilai)])
                      ->orWhereRaw('LOWER(nama_bagian) = ?', [mb_strtolower($nilai)]);
                })->first();
            }

            if (! $bagian) {
                $this->gagal($baris, "{$kolom} '{$nilai}' tidak ditemukan pada tabel bagian.");
            }

            if ($bagianId !== null && $bagianId !== (int) $bagian->id) {
                $this->gagal($baris, 'Kolom-kolom bagian menunjuk ke bagian yang berbeda.');
            }

            $bagianId = (int) $bagian->id;
        }

        return $bagianId;
    }

    private function hubungkanAtasan(array $daftar): void
    {
        foreach ($daftar as $item) {
            if (! $item['atur_atasan']) {
                continue;
            }

            $pilihan = [
                'nip_atasan' => $item['atasan_nip'],
                'atasan_email' => $item['atasan_email'],
                'atasan_id' => $item['atasan_id'],
            ];

            $terisi = array_filter($pilihan, fn ($value) => $value !== '');

            if ($item['adalah_kepala_bps']) {
                if ($terisi) {
                    $this->gagal($item['baris'], 'Kepala BPS Kabupaten/Kota dan Admin tidak boleh memiliki atasan langsung.');
                }
                User::whereKey($item['user_id'])->update(['atasan_id' => null]);
                continue;
            }

            $atasanId = null;

            foreach ($terisi as $kolom => $nilai) {
                if ($kolom === 'nip_atasan') {
                    $this->validasi(['nip_atasan' => $nilai], [
                        'nip_atasan' => ['regex:/^[0-9]{18}$/'],
                    ], $item['baris']);
                    $atasan = User::where('nip', $nilai)->first();
                } elseif ($kolom === 'atasan_email') {
                    $this->validasi(['atasan_email' => $nilai], [
                        'atasan_email' => ['email'],
                    ], $item['baris']);
                    $atasan = User::where('email', $nilai)->first();
                } else {
                    if (! ctype_digit($nilai)) {
                        $this->gagal($item['baris'], 'atasan_id harus berupa angka ID database.');
                    }
                    $atasan = User::find((int) $nilai);
                }

                if (! $atasan) {
                    $this->gagal($item['baris'], "{$kolom} '{$nilai}' tidak ditemukan di tabel users.");
                }

                if ($atasanId !== null && $atasanId !== (int) $atasan->id) {
                    $this->gagal($item['baris'], 'Kolom-kolom atasan menunjuk ke pegawai yang berbeda.');
                }

                $atasanId = (int) $atasan->id;
            }

            if ($atasanId === $item['user_id']) {
                $this->gagal($item['baris'], 'Atasan langsung tidak boleh menunjuk ke akun sendiri.');
            }

            User::whereKey($item['user_id'])->update(['atasan_id' => $atasanId]);
        }
    }

    private function sinkronKepalaBagian(array $userIds, array $kepalaBagian): void
    {
        if (! $userIds) {
            return;
        }

        DB::table('bagian')->whereIn('kepala_bagian_id', $userIds)
            ->update(['kepala_bagian_id' => null]);

        foreach ($kepalaBagian as $bagianId => $userId) {
            DB::table('bagian')->where('id', $bagianId)
                ->update(['kepala_bagian_id' => $userId]);
        }
    }

    private function pastikanNipTeks(mixed $nilai, string $label, int $baris): void
    {
        if ((is_int($nilai) || is_float($nilai)) && abs((float) $nilai) >= 1e15) {
            $this->gagal(
                $baris,
                "{$label} harus disimpan sebagai Text di Excel agar 18 digit tidak berubah."
            );
        }
    }

    private function validasi(array $data, array $rules, int $baris): void
    {
        $validator = Validator::make($data, $rules);

        if ($validator->fails()) {
            throw ValidationException::withMessages([
                'file' => array_map(
                    fn ($pesan) => "Baris {$baris}: {$pesan}",
                    $validator->errors()->all()
                ),
            ]);
        }
    }

    private function gagal(int $baris, string $pesan): void
    {
        throw ValidationException::withMessages([
            'file' => "Baris {$baris}: {$pesan}",
        ]);
    }
}