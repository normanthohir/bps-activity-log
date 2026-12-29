<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Support\TandaTangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProfileController extends Controller
{
    /**
     * Tampilkan form profil milik user yang login.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update data profil user (nama, NIP, email).
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->validated());

        $emailBerubah = $user->isDirty('email');

        if ($emailBerubah) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailBerubah) {
            $user->sendEmailVerificationNotification();

            return Redirect::route('verification.notice')
                ->with('status', 'verification-link-sent');
        }

        return Redirect::route('profile.edit')
            ->with('status', 'profile-updated');
    }

    /**
     * Tampilkan gambar tanda tangan milik user yang login saja.
     */
    public function showTtd(Request $request): BinaryFileResponse
    {
        $path = TandaTangan::pathAbsolut($request->user());
        abort_if($path === null, 404);

        return response()->file($path, ['Cache-Control' => 'private, no-store']);
    }

    /**
     * Unggah atau ganti tanda tangan yang dipakai saat export CKP.
     */
    public function updateTtd(Request $request): RedirectResponse
    {
        $request->validate([
            'ttd' => ['required', 'file', 'mimes:png,jpg,jpeg', 'max:2048', 'dimensions:max_width=4100,max_height=4100'],
        ], [
            'ttd.required' => 'Pilih gambar tanda tangan terlebih dahulu.',
            'ttd.uploaded' => 'Gambar gagal diunggah. Pastikan ukurannya maksimal 2 MB.',
            'ttd.mimes' => 'Tanda tangan harus berupa gambar PNG atau JPG.',
            'ttd.max' => 'Ukuran gambar maksimal 2 MB.',
            'ttd.dimensions' => 'Dimensi gambar maksimal 4100 x 4100 piksel.',
        ]);

        try {
            TandaTangan::simpan($request->user(), $request->file('ttd'));
        } catch (\DomainException $e) {
            throw ValidationException::withMessages(['ttd' => $e->getMessage()]);
        }

        return Redirect::to(route('profile.edit') . '#ttd')->with('status', 'ttd-updated');
    }

    /**
     * Hapus tanda tangan milik user yang login.
     */
    public function destroyTtd(Request $request): RedirectResponse
    {
        TandaTangan::hapus($request->user());

        return Redirect::to(route('profile.edit') . '#ttd')->with('status', 'ttd-deleted');
    }

    /**
     * Hapus akun user yang login.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    /**
     * Helper: tentukan nama route profile yang benar sesuai role user
     * yang login, karena route profile kini tersebar per-role dengan
     * prefix berbeda (profile.edit, kabag.profile.edit, dst).
     */
    // private function namaRouteProfile(string $action): string
    // {
    //     $prefix = match (auth()->user()->role) {
    //         'kepala_bagian' => 'kabag.',
    //         'kepala_bps' => 'kepala-bps.',
    //         'admin' => 'admin.',
    //         default => '', // staf, tanpa prefix
    //     };

    //     return $prefix . 'profile.' . $action;
    // }
}
