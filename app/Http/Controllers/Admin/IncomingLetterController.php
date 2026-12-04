<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IncomingLetter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class IncomingLetterController extends Controller
{
    public function download(IncomingLetter $letter): StreamedResponse
    {
        if (! $letter->fileExists()) {
            throw new NotFoundHttpException('File surat masuk tidak ditemukan.');
        }

        return Storage::disk('public')->download(
            $letter->file_path,
            $letter->file_name ?: basename($letter->file_path)
        );
    }

    public function destroy(IncomingLetter $letter): RedirectResponse
    {
        if ($letter->file_path) {
            Storage::disk('public')->delete($letter->file_path);
        }

        $letter->delete();

        return back()->with('success', 'Surat masuk berhasil dihapus.');
    }
}
