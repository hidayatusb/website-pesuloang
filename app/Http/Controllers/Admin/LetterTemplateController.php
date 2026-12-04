<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LetterTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class LetterTemplateController extends Controller
{
    public function download(LetterTemplate $template): StreamedResponse
    {
        if (! $template->file_path || ! Storage::disk('public')->exists($template->file_path)) {
            throw new NotFoundHttpException('File template tidak ditemukan.');
        }

        $downloadName = $template->file_name ?: basename($template->file_path);

        return Storage::disk('public')->download($template->file_path, $downloadName);
    }

    public function toggle(LetterTemplate $template): RedirectResponse
    {
        $template->update([
            'is_active' => ! $template->is_active,
        ]);

        $status = $template->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Template surat berhasil {$status}.");
    }

    public function destroy(LetterTemplate $template): RedirectResponse
    {
        if ($template->file_path) {
            Storage::disk('public')->delete($template->file_path);
        }

        $template->delete();

        return back()->with('success', 'Template surat berhasil dihapus.');
    }
}
