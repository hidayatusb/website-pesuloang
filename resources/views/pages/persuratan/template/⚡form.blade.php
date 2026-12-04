<?php

use App\Models\LetterTemplate;
use App\Services\DocxPlaceholderExtractor;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts::demo1.base')] class extends Component {
    use WithFileUploads;

    public ?LetterTemplate $template = null;

    public string $name = '';
    public string $code = '';
    public string $placeholders = '';
    public bool $is_active = true;
    public int $sort_order = 1;
    public ?string $current_file_path = null;
    public ?string $current_file_name = null;

    /** @var list<string> */
    public array $detectedPlaceholders = [];

    /** @var array<string, string> */
    public array $placeholderHints = [];

    /** @var array<string, string> */
    public array $placeholderRoles = [];

    public $file;

    public function mount(?LetterTemplate $template = null): void
    {
        $this->template = $template;

        if ($template?->exists) {
            $this->fill($template->only([
                'name', 'code',
                'placeholders', 'is_active', 'sort_order',
            ]));
            $this->placeholders = $template->placeholders ?? '';
            $this->current_file_path = $template->file_path;
            $this->current_file_name = $template->file_name;
            $this->detectedPlaceholders = $template->placeholderNames();
            $this->syncPlaceholderMeta(
                $this->detectedPlaceholders,
                is_array($template->placeholder_hints) ? $template->placeholder_hints : [],
                is_array($template->placeholder_roles) ? $template->placeholder_roles : [],
            );
        } else {
            $this->sort_order = (int) LetterTemplate::query()->max('sort_order') + 1;
        }
    }

    public function updatedFile(): void
    {
        $this->validateOnly('file', [
            'file' => 'required|file|extensions:docx|max:10240',
        ], [
            'file.extensions' => 'File harus berformat Word (.docx).',
            'file.max' => 'Ukuran file maksimal 10MB.',
        ]);

        try {
            $extractor = app(DocxPlaceholderExtractor::class);
            $this->detectedPlaceholders = $extractor->extract($this->file->getRealPath());
            $this->placeholders = $extractor->formatList($this->detectedPlaceholders);
            $this->syncPlaceholderMeta(
                $this->detectedPlaceholders,
                $this->placeholderHints,
                $this->placeholderRoles,
            );

            if ($this->name === '' && $this->file->getClientOriginalName()) {
                $this->name = pathinfo($this->file->getClientOriginalName(), PATHINFO_FILENAME);
            }
        } catch (\Throwable $e) {
            $this->detectedPlaceholders = [];
            $this->placeholders = '';
            $this->placeholderHints = [];
            $this->placeholderRoles = [];
            $this->addError('file', $e->getMessage());
        }
    }

    /**
     * @param  list<string>  $names
     * @param  array<string, mixed>  $existingHints
     * @param  array<string, mixed>  $existingRoles
     */
    private function syncPlaceholderMeta(array $names, array $existingHints = [], array $existingRoles = []): void
    {
        $hints = [];

        foreach ($names as $name) {
            $hints[$name] = trim((string) ($existingHints[$name] ?? ($this->placeholderHints[$name] ?? '')));
        }

        $this->placeholderHints = $hints;
        $this->placeholderRoles = LetterTemplate::syncRoles($names, $existingRoles ?: $this->placeholderRoles);
    }

    /**
     * @return array<string, string>
     */
    private function sanitizedPlaceholderHints(): array
    {
        $hints = [];

        foreach ($this->detectedPlaceholders as $name) {
            $hint = trim((string) ($this->placeholderHints[$name] ?? ''));

            if ($hint !== '') {
                $hints[$name] = $hint;
            }
        }

        return $hints;
    }

    /**
     * @return array<string, string>
     */
    private function sanitizedPlaceholderRoles(): array
    {
        $roles = [];

        foreach ($this->detectedPlaceholders as $name) {
            if (LetterTemplate::isPhonePlaceholder($name)) {
                $roles[$name] = 'user';
                continue;
            }

            $role = (string) ($this->placeholderRoles[$name] ?? LetterTemplate::defaultFilledBy($name));
            if (! array_key_exists($role, LetterTemplate::filledByOptions())) {
                $role = LetterTemplate::defaultFilledBy($name);
            }
            $roles[$name] = $role;
        }

        return $roles;
    }

    public function with(): array
    {
        return [
            'filledByOptions' => LetterTemplate::filledByOptions(),
        ];
    }

    public function save(): void
    {
        $this->validate([
            'name' => 'required|string|max:150',
            'code' => 'required|string|max:50',
            'placeholders' => 'nullable|string|max:2000',
            'placeholderHints' => 'array',
            'placeholderHints.*' => 'nullable|string|max:255',
            'placeholderRoles' => 'array',
            'placeholderRoles.*' => 'required|in:'.implode(',', array_keys(LetterTemplate::filledByOptions())),
            'is_active' => 'boolean',
            'sort_order' => 'required|integer|min:0',
            'file' => ($this->template?->exists && $this->current_file_path ? 'nullable' : 'required').'|file|extensions:docx|max:10240',
        ], [
            'name.required' => 'Nama template wajib diisi.',
            'code.required' => 'Kode template wajib diisi.',
            'file.required' => 'File template Word (.docx) wajib diunggah.',
            'file.extensions' => 'File harus berformat Word (.docx).',
            'file.max' => 'Ukuran file maksimal 10MB.',
        ]);

        $data = [
            'name' => $this->name,
            'code' => LetterTemplate::generateUniqueCode($this->code, $this->template?->id),
            'category' => $this->template?->category ?: 'lainnya',
            'placeholders' => $this->placeholders !== '' ? $this->placeholders : null,
            'placeholder_hints' => $this->sanitizedPlaceholderHints() ?: null,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
            'body' => null,
        ];

        if ($this->file) {
            $extractor = app(DocxPlaceholderExtractor::class);
            $detected = $extractor->extract($this->file->getRealPath());
            $this->detectedPlaceholders = $detected;
            $this->syncPlaceholderMeta($detected, $this->placeholderHints, $this->placeholderRoles);
            $data['placeholders'] = $extractor->formatList($detected);
            $data['placeholder_hints'] = $this->sanitizedPlaceholderHints() ?: null;

            if ($this->template?->file_path) {
                Storage::disk('public')->delete($this->template->file_path);
            }

            $data['file_path'] = $this->file->store('persuratan/templates', 'public');
            $data['file_name'] = $this->file->getClientOriginalName();
            $data['file_size'] = $this->file->getSize();
            $this->current_file_path = $data['file_path'];
            $this->current_file_name = $data['file_name'];
            $this->placeholders = $data['placeholders'];
            $this->file = null;
        }

        $data['placeholder_roles'] = $this->sanitizedPlaceholderRoles() ?: null;

        if ($this->template?->exists) {
            $this->template->update($data);
            $message = 'Template surat berhasil diperbarui.';
        } else {
            $this->template = LetterTemplate::query()->create($data);
            $message = 'Template surat berhasil ditambahkan.';
        }

        $this->js('sessionStorage.setItem("ktPendingToast", '.json_encode(['message' => $message, 'type' => 'success']).')');
        $this->redirect(route('persuratan.template.index'), navigate: true);
    }
};
?>

<div>
    <div class="kt-container-fixed">
        <div class="flex flex-wrap items-center justify-between gap-5 pb-7.5 lg:items-end">
            <div class="flex flex-col justify-center gap-2">
                <h1 class="text-xl font-medium leading-none text-mono">
                    {{ $template?->exists ? 'Edit Template Surat' : 'Tambah Template Surat' }}
                </h1>
                <p class="text-sm font-normal text-secondary-foreground">
                    Unggah file Word (.docx). Sistem akan membaca placeholder seperti {{ \App\Models\LetterTemplate::placeholderExample('nama') }}.
                </p>
            </div>
            <a href="{{ route('persuratan.template.index') }}" class="kt-btn kt-btn-outline" wire:navigate>
                <i class="ki-filled ki-left"></i>
                Kembali
            </a>
        </div>
    </div>

    <div class="kt-container-fixed">
        <form wire:submit.prevent="save" class="grid gap-5 lg:gap-7.5">
            <div class="kt-card">
                <div class="kt-card-header">
                    <h3 class="kt-card-title">File Template Word</h3>
                </div>
                <div class="kt-card-content grid gap-5">
                    <div class="kt-form-item">
                        <label class="kt-form-label">File .docx</label>
                        <div class="grid gap-3">
                            @if ($current_file_path && ! $file)
                                <div class="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                                    <i class="ki-filled ki-file text-base"></i>
                                    <span>File saat ini: {{ $current_file_name ?: basename($current_file_path) }}</span>
                                    @if ($template?->file_path)
                                        <a href="{{ route('persuratan.template.download', $template) }}" class="text-primary hover:underline">Unduh</a>
                                    @endif
                                </div>
                            @endif
                            @if ($file)
                                <div class="flex items-center gap-2 text-sm text-muted-foreground">
                                    <i class="ki-filled ki-file-up text-base"></i>
                                    <span>File baru: {{ $file->getClientOriginalName() }}</span>
                                </div>
                            @endif
                            <input type="file" wire:model="file" accept=".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document" class="text-sm kt-input" />
                            <p class="text-xs text-muted-foreground">
                                Format .docx. Maksimal 10MB. Tulis variabel di Word dengan format
                                {{ \App\Models\LetterTemplate::placeholderExample('nama') }},
                                {{ \App\Models\LetterTemplate::placeholderExample('nik') }},
                                {{ \App\Models\LetterTemplate::placeholderExample('alamat') }}.
                            </p>
                            <div wire:loading wire:target="file" class="text-xs text-muted-foreground">Membaca file dan placeholder...</div>
                        </div>
                        @error('file') <div class="kt-form-message">{{ $message }}</div> @enderror
                    </div>

                </div>
            </div>

            @if ($file || $current_file_path)
                <div class="kt-card">
                    <div class="kt-card-header">
                        <h3 class="kt-card-title">Placeholder Template</h3>
                    </div>

                    <div id="template_placeholder_datatable" class="kt-card-table" data-kt-datatable="true"
                        data-kt-datatable-page-size="10"
                        wire:key="template-placeholders-{{ md5(implode('|', $detectedPlaceholders)) }}">
                        <div class="kt-table-wrapper kt-scrollable max-w-full overflow-auto">
                            <table class="kt-table kt-table-border min-w-[820px]" data-kt-datatable-table="true">
                                <thead>
                                    <tr>
                                        <th scope="col" class="min-w-[180px]" data-kt-datatable-column="name">
                                            <span class="kt-table-col">
                                                <span class="kt-table-col-label">Placeholder</span>
                                                <span class="kt-table-col-sort"></span>
                                            </span>
                                        </th>
                                        <th scope="col" class="min-w-[200px]" data-kt-datatable-column="filled_by"
                                            data-kt-datatable-column-sort="false">
                                            <span class="kt-table-col">
                                                <span class="kt-table-col-label">Diisi oleh</span>
                                            </span>
                                        </th>
                                        <th scope="col" class="min-w-[280px]" data-kt-datatable-column="hint"
                                            data-kt-datatable-column-sort="false">
                                            <span class="kt-table-col">
                                                <span class="kt-table-col-label">Petunjuk</span>
                                            </span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($detectedPlaceholders as $name)
                                        @php
                                            $isPhone = \App\Models\LetterTemplate::isPhonePlaceholder($name);
                                        @endphp
                                        <tr wire:key="form-placeholder-{{ $name }}">
                                            <td>
                                                <p class="font-medium text-foreground">
                                                    {{ \App\Models\LetterTemplate::placeholderLabel($name) }}
                                                </p>
                                                @if ($isPhone)
                                                    <p class="mt-1 text-xs text-muted-foreground">Wajib diisi pemohon untuk pelacakan</p>
                                                @endif
                                            </td>
                                            <td>
                                                @if ($isPhone)
                                                    <select class="kt-input w-full" disabled>
                                                        <option value="user" selected>User / Pemohon</option>
                                                    </select>
                                                @else
                                                    <select class="kt-input w-full" wire:model="placeholderRoles.{{ $name }}">
                                                        @foreach ($filledByOptions as $key => $label)
                                                            <option value="{{ $key }}">{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                @endif
                                                @error('placeholderRoles.'.$name) <div class="kt-form-message">{{ $message }}</div> @enderror
                                            </td>
                                            <td>
                                                <input type="text" class="kt-input w-full"
                                                    wire:model="placeholderHints.{{ $name }}"
                                                    placeholder="{{ $isPhone ? 'Contoh: 08xxxxxxxxxx' : 'Opsional, contoh: Nama lengkap sesuai KTP' }}" />
                                                @error('placeholderHints.'.$name) <div class="kt-form-message">{{ $message }}</div> @enderror
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="py-10 text-center text-muted-foreground">
                                                Belum ada placeholder. Unggah file Word yang memakai format
                                                {{ \App\Models\LetterTemplate::placeholderExample('nama') }}.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="kt-card">
                    <div class="kt-card-header">
                        <h3 class="kt-card-title">Informasi Template</h3>
                    </div>
                    <div class="kt-card-content grid gap-5 lg:grid-cols-2">
                        <div class="kt-form-item lg:col-span-2">
                            <label class="kt-form-label">Nama Template</label>
                            <input type="text" class="kt-input w-full" wire:model="name"
                                placeholder="Contoh: Surat Keterangan Domisili" />
                            @error('name') <div class="kt-form-message">{{ $message }}</div> @enderror
                        </div>

                        <div class="kt-form-item">
                            <label class="kt-form-label">Kode</label>
                            <input type="text" class="kt-input w-full" wire:model="code"
                                placeholder="Contoh: SKD" />
                            <p class="mt-1 text-xs text-muted-foreground">Kode singkat untuk penomoran surat.</p>
                            @error('code') <div class="kt-form-message">{{ $message }}</div> @enderror
                        </div>

                        <div class="kt-form-item">
                            <label class="kt-form-label">Urutan</label>
                            <input type="number" min="0" class="kt-input w-full" wire:model="sort_order" />
                            @error('sort_order') <div class="kt-form-message">{{ $message }}</div> @enderror
                        </div>

                        <div class="kt-form-item flex flex-col justify-end gap-3">
                            <label class="kt-label">
                                <input class="kt-checkbox kt-checkbox-sm" type="checkbox" wire:model="is_active" />
                                <span class="kt-checkbox-label">Aktifkan template</span>
                            </label>
                        </div>
                    </div>
                </div>
            @endif

            <div class="flex justify-end gap-2">
                <a href="{{ route('persuratan.template.index') }}" class="kt-btn kt-btn-outline" wire:navigate>Batal</a>
                @if ($file || $current_file_path)
                    <button type="submit" class="kt-btn kt-btn-primary" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="save">Simpan</span>
                        <span wire:loading wire:target="save">Menyimpan...</span>
                    </button>
                @endif
            </div>
        </form>
    </div>
</div>
