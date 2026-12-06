<?php

// Tempel route ini KE DALAM group middleware ['auth','verified'] + ['role:staf']
// dan letakkan SEBELUM Route::resource('laporan', ...),
// supaya 'laporan/ckp' tidak tertangkap sebagai parameter {laporan}.
use App\Http\Controllers\CkpBuilderController;
use Illuminate\Support\Facades\Route;

Route::get('laporan/ckp', [CkpBuilderController::class, 'index'])->name('laporan.ckp.form');
Route::post('laporan/ckp', [CkpBuilderController::class, 'store'])->name('laporan.ckp.store');
Route::get('laporan/ckp/arsip/{arsip}/download', [CkpBuilderController::class, 'download'])
    ->whereNumber('arsip')->name('laporan.ckp.download');
