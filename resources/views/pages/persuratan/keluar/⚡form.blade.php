<?php

use App\Models\LetterRequest;
use App\Models\LetterTemplate;
use App\Models\OutgoingLetter;
use App\Services\DocxPlaceholderFiller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::demo1.base')] class extends Component {
    public ?OutgoingLetter $letter = null;

    public ?int $letter_request_id = null;

    public mixed $letter_template_id = null;
    public string $subject = '';
    public string $recipient = '';
    public string $letter_date = '';
    public string $notes = '';
    public string $status = 'terbit';
    public string $number_formatted = '';

    /** @var array<string, string> */
    public array $placeholderValues = [];

    /** @var array<string, string> */
    public array $placeholderHints = [];

    /** @var array<string, string> */
    public array $placeholderRoles = [];

    /** @var list<string> */
    public array $placeholderFields = [];

    public function mount(?OutgoingLetter $letter = null): void
    {
        $this->letter = $letter?->exists ? $letter : null;
        $this->letter_date = now()->toDateString();

        if (! $this->letter) {
            $requestId = (int) request()->query('permohonan', 0);
            if ($requestId > 0) {
                $this->loadFromLetterRequest($requestId);
            }

            return;
        }

        $this->letter_template_id = $this->letter->letter_template_id;
        $this->subject = $this->letter->subject;
        $this->recipient = $this->letter->recipient ?? '';
        $this->letter_date = $this->letter->letter_date?->toDateString() ?? now()->toDateString();
        $this->notes = $this->letter->notes ?? '';
        $this->status = $this->letter->status;
        $this->number_formatted = $this->letter->number_formatted;

        $this->loadPlaceholdersFromTemplate(
            (int) $this->letter->letter_template_id,
            is_array($this->letter->placeholder_values) ? $this->letter->placeholder_values : [],
            fillEmptySubject: false,
        );
    }

    private function loadFromLetterRequest(int $requestId): void
    {
        $request = LetterRequest::query()->with('template')->find($requestId);

        if (! $request || ! $request->letter_template_id) {
            return;
        }

        $this->letter_request_id = $request->id;
        $this->subject = $request->subject ?: ($request->template?->name ?? '');
        $this->notes = $request->admin_notes ?? '';

        $this->loadPlaceholdersFromTemplate(
            (int) $request->letter_template_id,
            is_array($request->placeholder_values) ? $request->placeholder_values : [],
            fillEmptySubject: false,
        );
    }

    public function getIsEditingProperty(): bool
    {
        return (bool) $this->letter?->exists;
    }

    public function selectTemplate(mixed $value): void
    {
        if ($this->isEditing) {
            return;
        }

        $this->loadPlaceholdersFromTemplate(
            $this->normalizeOptionalId($value),
            [],
            fillEmptySubject: true,
        );
    }

    private function loadPlaceholdersFromTemplate(?int $templateId, array $existingValues = [], bool $fillEmptySubject = false): void
    {
        $this->letter_template_id = $templateId;
        $this->placeholderFields = [];
        $this->placeholderValues = [];
        $this->placeholderHints = [];
        $this->placeholderRoles = [];

        if (! $templateId) {
            return;
        }

        $template = LetterTemplate::query()->find($templateId);

        if (! $template) {
            return;
        }

        $fields = collect($template->placeholderNames())
            ->reject(fn (string $name) => LetterTemplate::defaultFilledBy($name) === 'system')
            ->values()
            ->all();

        $this->placeholderFields = $fields;
        $storedHints = is_array($template->placeholder_hints) ? $template->placeholder_hints : [];
        $storedRoles = $template->placeholderRoles();

        foreach ($fields as $field) {
            $this->placeholderValues[$field] = (string) ($existingValues[$field] ?? '');
            $this->placeholderRoles[$field] = $storedRoles[$field] ?? LetterTemplate::defaultFilledBy($field);

            $hint = trim((string) ($storedHints[$field] ?? ''));
            if ($hint !== '') {
                $this->placeholderHints[$field] = $hint;
            }
        }

        if ($fillEmptySubject && $this->subject === '' && $template->name) {
            $this->subject = $template->name;
        }
    }

    private function normalizeOptionalId(mixed $value): ?int
    {
        if (is_array($value)) {
            $value = $value[0] ?? null;
        }

        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    /**
     * @param  array<string, string>  $values
     */
    private function resolveLetterNumber(array $values): string
    {
        foreach ($values as $name => $value) {
            if (! LetterTemplate::isLetterNumberPlaceholder((string) $name)) {
                continue;
            }

            $value = trim((string) $value);
            if ($value !== '') {
                return $value;
            }
        }

        return $this->number_formatted !== '' ? $this->number_formatted : '-';
    }

    public function with(): array
    {
        $templates = LetterTemplate::query()
            ->active()
            ->ordered()
            ->get();

        if (($this->isEditing || $this->letter_request_id) && $this->letter_template_id) {
            $currentTemplate = LetterTemplate::query()->find($this->letter_template_id);
            if ($currentTemplate && ! $templates->contains('id', $currentTemplate->id)) {
                $templates->prepend($currentTemplate);
            }
        }

        $sourceRequest = $this->letter_request_id
            ? LetterRequest::query()->find($this->letter_request_id)
            : null;

        return [
            'templates' => $templates,
            'statuses' => OutgoingLetter::statuses(),
            'selectedTemplate' => $templates->firstWhere('id', $this->letter_template_id),
            'sourceRequest' => $sourceRequest,
        ];
    }

    public function save(DocxPlaceholderFiller $filler): void
    {
        $this->letter_template_id = $this->normalizeOptionalId($this->letter_template_id);

        $this->validate([
            'letter_template_id' => 'required|exists:letter_templates,id',
            'notes' => 'nullable|string|max:2000',
            'status' => 'required|in:'.implode(',', array_keys(OutgoingLetter::statuses())),
            'placeholderValues' => 'array',
            'placeholderValues.*' => 'nullable|string|max:1000',
        ], [
            'letter_template_id.required' => 'Template surat wajib dipilih.',
        ]);

        if ($this->letter_date === '') {
            $this->letter_date = now()->toDateString();
        }

        $template = LetterTemplate::query()->findOrFail($this->letter_template_id);
        $this->subject = $template->name ?: ($this->subject !== '' ? $this->subject : 'Surat Keluar');

        if (! $template->file_path || ! Storage::disk('public')->exists($template->file_path)) {
            $this->addError('letter_template_id', 'File Word template tidak ditemukan.');
            $this->dispatch('show-toast', message: 'File Word template tidak ditemukan.', type: 'error');

            return;
        }

        if (! $this->isEditing && ! $this->letter_request_id && ! $template->is_active) {
            $this->addError('letter_template_id', 'Template tidak aktif.');
            $this->dispatch('show-toast', message: 'Template tidak aktif.', type: 'error');

            return;
        }

        $letterDate = Carbon::parse($this->letter_date);
        $values = [];

        foreach ($this->placeholderFields as $field) {
            $values[$field] = trim((string) ($this->placeholderValues[$field] ?? ''));
        }

        $numberFormatted = $this->resolveLetterNumber($values);

        foreach ($values as $name => $value) {
            if (LetterTemplate::isLetterNumberPlaceholder((string) $name) && $value === '') {
                $values[$name] = $numberFormatted !== '-' ? $numberFormatted : '';
            }
        }

        if (! array_key_exists('nomor_surat', $values) && ! array_key_exists('nosurat', $values)) {
            $values['nomor_surat'] = $numberFormatted !== '-' ? $numberFormatted : '';
            $values['nosurat'] = $values['nomor_surat'];
        }

        $values['tanggal'] = $letterDate->translatedFormat('d F Y');
        $values['perihal'] = $this->subject;
        if (! array_key_exists('kepada', $values)) {
            $values['kepada'] = $this->recipient;
        }
        if (! array_key_exists('penerima', $values)) {
            $values['penerima'] = $this->recipient;
        }

        $source = Storage::disk('public')->path($template->file_path);
        $relativeDir = 'persuratan/keluar/'.$letterDate->format('Y/m');
        $slugNumber = Str::slug($numberFormatted !== '-' ? $numberFormatted : 'surat') ?: 'surat';
        $outputName = Str::slug($template->code ?: 'surat').'-'.$slugNumber.'-'.Str::lower(Str::random(6)).'.docx';
        $relativePath = $relativeDir.'/'.$outputName;
        $absolutePath = Storage::disk('public')->path($relativePath);
        $oldPath = $this->isEditing ? $this->letter->file_path : null;

        try {
            $filler->fill($source, $absolutePath, $values);
        } catch (\Throwable $e) {
            $this->dispatch('show-toast', message: 'Gagal membuat file surat: '.$e->getMessage(), type: 'error');

            return;
        }

        $downloadName = ($template->code ?: 'SURAT').'-'.$slugNumber.'.docx';
        $payload = [
            'letter_template_id' => $template->id,
            'letter_number_setting_id' => null,
            'number_formatted' => $numberFormatted,
            'number_sequence' => $this->isEditing ? ($this->letter->number_sequence ?: 0) : 0,
            'subject' => $this->subject,
            'recipient' => $this->recipient !== '' ? $this->recipient : null,
            'letter_date' => $letterDate->toDateString(),
            'placeholder_values' => $values,
            'file_path' => $relativePath,
            'file_name' => $downloadName,
            'file_size' => Storage::disk('public')->size($relativePath),
            'status' => $this->status,
            'notes' => $this->notes !== '' ? $this->notes : null,
        ];

        if ($this->isEditing) {
            $this->letter->update($payload);

            if ($oldPath && $oldPath !== $relativePath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }

            $message = 'Surat keluar berhasil diperbarui.';
        } else {
            $outgoing = OutgoingLetter::query()->create([
                ...$payload,
                'created_by' => Auth::id(),
            ]);

            if ($this->letter_request_id) {
                LetterRequest::query()->whereKey($this->letter_request_id)->update([
                    'status' => 'selesai',
                    'outgoing_letter_id' => $outgoing->id,
                    'admin_notes' => $this->notes !== '' ? $this->notes : null,
                ]);
            }

            $message = $numberFormatted !== '-'
                ? 'Surat keluar berhasil dibuat dengan nomor '.$numberFormatted.'.'
                : 'Surat keluar berhasil dibuat.';
        }

        $this->js('sessionStorage.setItem("ktPendingToast", '.json_encode(['message' => $message, 'type' => 'success']).')');

        if ($this->letter_request_id && ! $this->isEditing) {
            $this->redirect(route('persuratan.permohonan.index'), navigate: true);

            return;
        }

        $this->redirect(route('persuratan.keluar.index'), navigate: true);
    }
};
?>

<div>
    <div class="kt-container-fixed">
        <div class="flex flex-wrap items-center justify-between gap-5 pb-7.5 lg:items-end">
            <div class="flex flex-col justify-center gap-2">
                <h1 class="text-xl font-medium leading-none text-mono">
                    {{ $this->isEditing ? 'Edit Surat Keluar' : ($letter_request_id ? 'Terbitkan dari Permohonan' : 'Buat Surat Keluar') }}
                </h1>
                @if ($letter_request_id && $sourceRequest)
                    <div class="mt-1 flex flex-wrap items-center gap-3 text-sm">
                        @if ($sourceRequest->whatsappUrl())
                            <a href="{{ $sourceRequest->whatsappUrl() }}" target="_blank" rel="noopener noreferrer"
                                class="kt-badge kt-badge-sm kt-badge-success kt-badge-outline gap-1.5 font-mono">
                                <i class="ki-filled ki-whatsapp text-sm"></i>
                                {{ $sourceRequest->applicant_phone }}
                            </a>
                        @else
                            <span class="text-muted-foreground">-</span>
                        @endif
                        @if ($selectedTemplate)
                            <span class="kt-badge kt-badge-sm kt-badge-outline">
                                {{ $selectedTemplate->name }}
                            </span>
                        @endif
                    </div>
                    
                @else
                    <p class="text-sm font-normal text-secondary-foreground">
                        @if ($this->isEditing)
                            Perbarui data surat. File Word digenerate ulang dari template.
                        @else
                            Pilih template, isi nomor surat dan data placeholder, lalu generate file Word
                        @endif
                    </p>
                @endif
            </div>
            <a href="{{ $letter_request_id ? route('persuratan.permohonan.index') : route('persuratan.keluar.index') }}"
                class="kt-btn kt-btn-outline" wire:navigate>
                <i class="ki-filled ki-left"></i>
                Kembali
            </a>
        </div>
    </div>

    <div class="kt-container-fixed">
        <form wire:submit="save" class="grid gap-5 lg:gap-7.5" id="outgoing-letter-form">
            @if ($letter_request_id && $sourceRequest)
                @error('letter_template_id')
                    <div class="kt-form-message">{{ $message }}</div>
                @enderror

                @if (count($placeholderFields))
                    @php
                        $userFields = collect($placeholderFields)->filter(fn ($f) => ($placeholderRoles[$f] ?? 'admin') === 'user')->values();
                        $adminFields = collect($placeholderFields)->filter(fn ($f) => ($placeholderRoles[$f] ?? 'admin') !== 'user')->values();
                    @endphp

                    @foreach ([
                        ['title' => 'Isian User / Pemohon', 'fields' => $userFields],
                        ['title' => 'Isian Admin', 'fields' => $adminFields],
                    ] as $section)
                        @continue($section['fields']->isEmpty())
                        <div class="kt-card">
                            <div class="kt-card-header">
                                <h3 class="kt-card-title">{{ $section['title'] }}</h3>
                            </div>
                            <div class="kt-card-content grid gap-5 sm:grid-cols-2">
                                @foreach ($section['fields'] as $field)
                                    <div class="kt-form-item" wire:key="ph-{{ $field }}">
                                        <label class="kt-form-label">{{ \App\Models\LetterTemplate::placeholderLabel($field) }}</label>
                                        <input type="text" class="kt-input w-full" wire:model="placeholderValues.{{ $field }}"
                                            @if (! empty($placeholderHints[$field]))
                                                placeholder="{{ $placeholderHints[$field] }}"
                                            @endif
                                        />
                                        @if (! empty($placeholderHints[$field]))
                                            <p class="mt-1 text-xs text-muted-foreground">{{ $placeholderHints[$field] }}</p>
                                        @endif
                                        @error('placeholderValues.'.$field) <div class="kt-form-message">{{ $message }}</div> @enderror
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                @endif

                <div class="kt-card">
                    <div class="kt-card-header">
                        <h3 class="kt-card-title">Tindak Lanjut</h3>
                    </div>
                    <div class="kt-card-content grid gap-5 sm:grid-cols-2">
                        <div>
                            <p class="text-xs text-muted-foreground">Status permohonan</p>
                            <p class="mt-2">
                                <span class="kt-badge kt-badge-sm {{ $sourceRequest->statusBadgeClass() }} kt-badge-outline">
                                    {{ $sourceRequest->statusLabel() }}
                                </span>
                            </p>
                            <p class="mt-2 text-xs text-muted-foreground">
                                Status menjadi Selesai otomatis setelah surat diterbitkan.
                            </p>
                        </div>
                        <div class="kt-form-item">
                            <label class="kt-form-label">Status surat</label>
                            <select class="kt-input w-full" wire:model="status">
                                @foreach ($statuses as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('status') <div class="kt-form-message">{{ $message }}</div> @enderror
                        </div>
                        <div class="kt-form-item sm:col-span-2">
                            <label class="kt-form-label">Catatan petugas</label>
                            <textarea class="kt-textarea w-full min-h-28" wire:model="notes"
                                placeholder="Opsional, tampil di halaman cek status warga"></textarea>
                            @error('notes') <div class="kt-form-message">{{ $message }}</div> @enderror
                        </div>
                        <div class="sm:col-span-2 flex flex-wrap gap-2">
                            <button type="button" class="kt-btn kt-btn-primary" wire:click="save" wire:loading.attr="disabled">
                                <i class="ki-filled ki-exit-right"></i>
                                <span wire:loading.remove wire:target="save">Terbitkan Surat</span>
                                <span wire:loading wire:target="save">Memproses...</span>
                            </button>
                            <a href="{{ route('persuratan.permohonan.index') }}"
                                class="kt-btn kt-btn-outline" wire:navigate>
                                Batal
                            </a>
                        </div>
                    </div>
                </div>
            @else
                <div class="kt-card">
                    <div class="kt-card-header">
                        <h3 class="kt-card-title">Pengaturan Surat</h3>
                    </div>
                    <div class="kt-card-content grid gap-5 lg:grid-cols-2">
                        <div class="kt-form-item">
                            <label class="kt-form-label">Template Surat</label>
                            @if ($this->isEditing)
                                <input type="text" class="kt-input w-full" readonly
                                    value="{{ $selectedTemplate?->name }} ({{ $selectedTemplate?->code }})" />
                                <p class="mt-1 text-xs text-muted-foreground">Template tidak bisa diganti saat edit.</p>
                            @else
                                <div wire:ignore>
                                    <select
                                        id="outgoing-letter-template"
                                        class="kt-select"
                                        data-kt-select="true"
                                        data-kt-select-enable-search="true"
                                        data-kt-select-search-placeholder="Cari template..."
                                        data-kt-select-placeholder="Pilih template surat..."
                                        data-kt-select-config='{"optionsClass":"kt-scrollable overflow-auto max-h-[250px]"}'
                                    >
                                        <option value="">Pilih template surat...</option>
                                        @foreach ($templates as $template)
                                            <option value="{{ $template->id }}">{{ $template->name }} ({{ $template->code }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                @if ($templates->isEmpty())
                                    <p class="mt-1 text-xs text-muted-foreground">Belum ada template aktif. Tambah dulu di menu Template Surat.</p>
                                @endif
                            @endif
                            @error('letter_template_id') <div class="kt-form-message">{{ $message }}</div> @enderror
                        </div>

                        <div class="kt-form-item">
                            <label class="kt-form-label">Status</label>
                            <select class="kt-select w-full" wire:model="status">
                                @foreach ($statuses as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('status') <div class="kt-form-message">{{ $message }}</div> @enderror
                        </div>

                        <div class="kt-form-item lg:col-span-2">
                            <label class="kt-form-label">Catatan</label>
                            <input type="text" class="kt-input w-full" wire:model="notes" placeholder="Opsional" />
                            @error('notes') <div class="kt-form-message">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>

                @if (count($placeholderFields))
                    @php
                        $userFields = collect($placeholderFields)->filter(fn ($f) => ($placeholderRoles[$f] ?? 'admin') === 'user')->values();
                        $adminFields = collect($placeholderFields)->filter(fn ($f) => ($placeholderRoles[$f] ?? 'admin') !== 'user')->values();
                    @endphp

                    @foreach ([
                        ['title' => 'Isian User / Pemohon', 'fields' => $userFields, 'hint' => 'Field yang bisa diisi oleh pemohon.'],
                        ['title' => 'Isian Admin', 'fields' => $adminFields, 'hint' => 'Field yang bisa diisi oleh petugas/admin.'],
                    ] as $section)
                        @continue($section['fields']->isEmpty())
                        <div class="kt-card">
                            <div class="kt-card-header">
                                <h3 class="kt-card-title">{{ $section['title'] }}</h3>
                            </div>
                            <div class="kt-card-content grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                                <p class="sm:col-span-2 lg:col-span-3 text-sm text-muted-foreground">{{ $section['hint'] }}</p>
                                @foreach ($section['fields'] as $field)
                                    <div class="kt-form-item" wire:key="ph-{{ $field }}">
                                        <label class="kt-form-label">{{ \App\Models\LetterTemplate::placeholderLabel($field) }}</label>
                                        <input type="text" class="kt-input w-full" wire:model="placeholderValues.{{ $field }}"
                                            @if (! empty($placeholderHints[$field]))
                                                placeholder="{{ $placeholderHints[$field] }}"
                                            @endif
                                        />
                                        @if (! empty($placeholderHints[$field]))
                                            <p class="mt-1 text-xs text-muted-foreground">{{ $placeholderHints[$field] }}</p>
                                        @endif
                                        @error('placeholderValues.'.$field) <div class="kt-form-message">{{ $message }}</div> @enderror
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                @endif

                <div class="flex justify-end gap-2">
                    <a href="{{ route('persuratan.keluar.index') }}" class="kt-btn kt-btn-outline" wire:navigate>Batal</a>
                    <button type="button" class="kt-btn kt-btn-primary" wire:click="save" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="save">
                            {{ $this->isEditing ? 'Simpan Perubahan' : 'Buat Surat' }}
                        </span>
                        <span wire:loading wire:target="save">Memproses...</span>
                    </button>
                </div>
            @endif
        </form>
    </div>
</div>

@if (! $this->isEditing && ! $letter_request_id)
@script
<script>
    const ensureTemplateSelect = () => {
        const select = document.getElementById('outgoing-letter-template');
        if (!select) {
            return;
        }

        if (typeof window.MetronicCore?.reinitSelects === 'function') {
            window.MetronicCore.reinitSelects();
        } else if (typeof KTSelect !== 'undefined' && typeof KTSelect.init === 'function') {
            KTSelect.init();
        }

        if (select.dataset.livewireBound === '1') {
            return;
        }

        select.dataset.livewireBound = '1';

        select.addEventListener('change', (event) => {
            const raw = event?.detail?.payload?.value ?? select.value;
            const val = Array.isArray(raw) ? (raw[0] ?? null) : (raw === '' ? null : raw);

            window.setTimeout(() => {
                $wire.selectTemplate(val);
            }, 50);
        });
    };

    ensureTemplateSelect();
    queueMicrotask(ensureTemplateSelect);
    setTimeout(ensureTemplateSelect, 100);
    setTimeout(ensureTemplateSelect, 250);
</script>
@endscript
@endif
