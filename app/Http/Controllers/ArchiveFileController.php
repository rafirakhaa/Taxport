<?php

namespace App\Http\Controllers;

use App\Models\ArchiveFile;
use App\Models\ArchiveFolder;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Preview & download file archive. File disimpan di disk PRIVATE, jadi satu-satunya
 * jalan untuk membukanya adalah lewat controller ini, dan hanya untuk pengguna yang login.
 */
class ArchiveFileController extends Controller
{
    public function preview(ArchiveFile $file): StreamedResponse|RedirectResponse
    {
        return $this->serve($file, inline: true);
    }

    public function download(ArchiveFile $file): StreamedResponse|RedirectResponse
    {
        return $this->serve($file, inline: false);
    }

    private function serve(ArchiveFile $file, bool $inline): StreamedResponse|RedirectResponse
    {
        if (! auth()->check()) {
            return redirect()->guest(route('filament.admin.auth.login'));
        }

        $disk = \Illuminate\Support\Facades\Storage::disk(ArchiveFolder::DISK);

        // path dibuat oleh aplikasi (bukan input pengguna), tapi tetap dicek
        abort_if(str_contains($file->path, '..'), 404);
        abort_unless($disk->exists($file->path), 404, 'File tidak ditemukan.');

        // Hanya PDF/gambar yang boleh tampil langsung di browser; selebihnya selalu diunduh.
        $disposition = ($inline && $file->is_previewable) ? 'inline' : 'attachment';

        return $disk->response($file->path, $file->name, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], $disposition);
    }
}
