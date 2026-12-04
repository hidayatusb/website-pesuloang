<?php

namespace App\Http\Controllers;

use App\Models\LetterRequest;
use App\Models\LetterTemplate;
use App\Models\VillageIdentity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PersuratanController extends Controller
{
    public function index(Request $request): View
    {
        $category = $request->query('kategori');

        $templates = LetterTemplate::query()
            ->availableForPublic()
            ->when(
                $category && array_key_exists($category, LetterTemplate::categories()),
                fn ($q) => $q->where('category', $category)
            )
            ->paginate(9);

        return view('pages.persuratan.index', [
            'identity' => VillageIdentity::current(),
            'templates' => $templates,
            'categories' => LetterTemplate::categories(),
            'activeCategory' => $category,
        ]);
    }

    public function show(string $code): View
    {
        $template = LetterTemplate::query()
            ->availableForPublic()
            ->where('code', $code)
            ->firstOrFail();

        $userFields = $template->publicUserFields();
        $hints = $template->placeholderHints();
        $phoneField = $template->resolvePhoneFieldName();

        if (! isset($hints[$phoneField]) || trim((string) $hints[$phoneField]) === '') {
            $hints[$phoneField] = 'Contoh: 08xxxxxxxxxx';
        }

        return view('pages.persuratan.show', [
            'identity' => VillageIdentity::current(),
            'template' => $template,
            'userFields' => $userFields,
            'hints' => $hints,
            'phoneField' => $phoneField,
        ]);
    }

    public function store(Request $request, string $code): RedirectResponse
    {
        $template = LetterTemplate::query()
            ->availableForPublic()
            ->where('code', $code)
            ->firstOrFail();

        $userFields = $template->publicUserFields();
        $phoneField = $template->resolvePhoneFieldName();

        $rules = [
            'placeholders' => 'required|array',
        ];

        foreach ($userFields as $field) {
            $rules['placeholders.'.$field] = 'required|string|max:1000';
        }

        $rules['placeholders.'.$phoneField] = 'required|string|min:10|max:20';

        $validated = $request->validate($rules, [
            'placeholders.required' => 'Data pemohon wajib diisi.',
            'placeholders.*.required' => 'Semua data isian wajib dilengkapi.',
            'placeholders.'.$phoneField.'.required' => 'Nomor HP wajib diisi untuk pelacakan permohonan.',
            'placeholders.'.$phoneField.'.min' => 'Nomor HP tidak valid.',
        ]);

        $values = [];
        foreach ($userFields as $field) {
            $values[$field] = trim((string) ($validated['placeholders'][$field] ?? ''));
        }

        $phone = LetterRequest::normalizePhone($values[$phoneField] ?? '');
        if ($phone === '' || strlen($phone) < 10) {
            return back()
                ->withInput()
                ->withErrors([
                    'placeholders.'.$phoneField => 'Nomor HP wajib diisi dan harus valid.',
                ]);
        }

        $values[$phoneField] = $phone;

        $applicant = LetterRequest::extractApplicantFromPlaceholders($values);
        $applicantName = $applicant['name'] ?: 'Pemohon';

        LetterRequest::query()->create([
            'letter_template_id' => $template->id,
            'tracking_code' => LetterRequest::generateTrackingCode(),
            'applicant_name' => $applicantName,
            'applicant_nik' => $applicant['nik'],
            'applicant_phone' => $phone,
            'applicant_email' => $applicant['email'],
            'subject' => $applicant['subject'] ?: $template->name,
            'placeholder_values' => $values,
            'status' => 'diproses',
        ]);

        return redirect()
            ->route('persuratan.track', ['hp' => $phone])
            ->with('success', 'Permohonan surat berhasil dikirim. Gunakan nomor HP Anda untuk cek status.');
    }

    public function track(Request $request, ?string $code = null): View
    {
        $phone = $request->query('hp', $code);
        $phone = is_string($phone) ? trim($phone) : '';
        $normalized = LetterRequest::normalizePhone($phone);

        $requests = collect();

        if ($normalized !== '') {
            $requests = LetterRequest::query()
                ->with('template')
                ->forPhone($normalized)
                ->ordered()
                ->get();
        }

        return view('pages.persuratan.track', [
            'identity' => VillageIdentity::current(),
            'phone' => $phone,
            'normalizedPhone' => $normalized,
            'requests' => $requests,
            'searched' => $phone !== '',
        ]);
    }
}
