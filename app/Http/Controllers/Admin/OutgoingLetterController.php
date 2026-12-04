<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OutgoingLetter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class OutgoingLetterController extends Controller
{
    public function download(OutgoingLetter $letter): StreamedResponse
    {
        if (! $letter->fileExists()) {
            throw new NotFoundHttpException('File surat keluar tidak ditemukan.');
        }

        return Storage::disk('public')->download(
            $letter->file_path,
            $letter->file_name ?: basename($letter->file_path)
        );
    }

    public function destroy(OutgoingLetter $letter): RedirectResponse
    {
        if ($letter->file_path) {
            Storage::disk('public')->delete($letter->file_path);
        }

        $letter->delete();

        return back()->with('success', 'Surat keluar berhasil dihapus.');
    }
}
