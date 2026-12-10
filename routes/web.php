<?php

use App\Http\Controllers\ArchiveFileController;
use Illuminate\Support\Facades\Route;

// "/" dipakai panel Filament, jadi gak pake route welcome .

// Preview & download file Archive (disk private; wajib login, cek di controller)
Route::get('/archive/files/{file}/preview', [ArchiveFileController::class, 'preview'])->name('archive.files.preview');
Route::get('/archive/files/{file}/download', [ArchiveFileController::class, 'download'])->name('archive.files.download');