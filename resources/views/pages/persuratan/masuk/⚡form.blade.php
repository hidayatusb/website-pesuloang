<?php

use App\Models\IncomingLetter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts::demo1.base')] class extends Component {
    use WithFileUploads;

    public ?IncomingLetter $letter = null;

    public string $sender = '';
    public string $subject = '';
    public string $sender_number = '';
    public string $letter_date = '';
    public string $received_date = '';
    public string $notes = '';
    public string $status = 'baru';
    public string $number_formatted = '';
    public ?string $current_file_path = null;
    public ?string $current_file_name = null;

    public $file;

    public function mount(?IncomingLetter $letter = null): void
    {
        $this->letter = $letter?->exists ? $letter : null;
        $this->letter_date = now()->toDateString();
        $this->received_date = now()->toDateString();

        if (! $this->letter) {
            return;
        }

        $this->sender = $this->letter->sender;
        $this->subject = $this->letter->subject;
        $this->sender_number = $this->letter->sender_number ?? '';
        $this->letter_date = $this->letter->letter_date?->toDateString() ?? now()->toDateString();
        $this->received_date = $this->letter->received_date?->toDateString() ?? now()->toDateString();
        $this->notes = $this->letter->notes ?? '';
        $this->status = $this->letter->status;
        $this->number_formatted = $this->letter->number_formatted;
        $this->current_file_path = $this->letter->file_path;
        $this->current_file_name = $this->letter->file_name;
    }

    public function getIsEditingProperty(): bool
    {
        return (bool) $this->letter?->exists;
    }

    public function with(): array
    {
        return [
            'statuses' => IncomingLetter::statuses(),
        ];
    }

    public function save(): void
    {
        $this->validate([
            'number_formatted' => 'required|string|max:100',
            'sender' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'sender_number' => 'nullable|string|max:100',
            'letter_date' => 'required|date',
            'received_date' => 'required|date',
            'notes' => 'nullable|string|max:2000',
            'status' => 'required|in:'.implode(',', array_keys(IncomingLetter::statuses())),
            'file' => 'nullable|file|extensions:pdf,doc,docx,jpg,jpeg,png,webp|max:10240',
        ], [
            'number_formatted.required' => 'Nomor surat/agenda wajib diisi.',
            'sender.required' => 'Pengirim wajib diisi.',
            'subject.required' => 'Perihal surat wajib diisi.',
            'letter_date.required' => 'Tanggal surat wajib diisi.',
            'received_date.required' => 'Tanggal diterima wajib diisi.',
            'file.extensions' => 'File harus PDF, Word, atau gambar.',
            'file.max' => 'Ukuran file maksimal 10MB.',
        ]);

        $letterDate = Carbon::parse($this->letter_date);
        $receivedDate = Carbon::parse($this->received_date);
        $numberFormatted = trim($this->number_formatted);

        $payload = [
            'letter_number_setting_id' => null,
            'number_formatted' => $numberFormatted,
            'number_sequence' => $this->isEditing ? ($this->letter->number_sequence ?: 0) : 0,
            'sender' => $this->sender,
            'subject' => $this->subject,
            'sender_number' => $this->sender_number !== '' ? $this->sender_number : null,
            'letter_date' => $letterDate->toDateString(),
            'received_date' => $receivedDate->toDateString(),
            'status' => $this->status,
            'notes' => $this->notes !== '' ? $this->notes : null,
        ];

        if ($this->file) {
            if ($this->letter?->file_path) {
                Storage::disk('public')->delete($this->letter->file_path);
            }

            $relativeDir = 'persuratan/masuk/'.$receivedDate->format('Y/m');
            $payload['file_path'] = $this->file->store($relativeDir, 'public');
            $payload['file_name'] = $this->file->getClientOriginalName();
            $payload['file_size'] = $this->file->getSize();
            $this->current_file_path = $payload['file_path'];
            $this->current_file_name = $payload['file_name'];
            $this->file = null;
        }

        if ($this->isEditing) {
            $this->letter->update($payload);
            $message = 'Surat masuk berhasil diperbarui.';
        } else {
            IncomingLetter::query()->create([
                ...$payload,
                'created_by' => Auth::id(),
            ]);

            $message = 'Surat masuk berhasil dicatat dengan nomor '.$numberFormatted.'.';
        }

        $this->js('sessionStorage.setItem("ktPendingToast", '.json_encode(['message' => $message, 'type' => 'success']).')');
        $this->redirect(route('persuratan.masuk.index'), navigate: true);
    }
};
?>

<div>
    <div class="kt-container-fixed">
        <div class="flex flex-wrap items-center justify-between gap-5 pb-7.5 lg:items-end">
            <div class="flex flex-col justify-center gap-2">
                <h1 class="text-xl font-medium leading-none text-mono">
                    {{ $this->isEditing ? 'Edit Surat Masuk' : 'Catat Surat Masuk' }}
                </h1>
                <p class="text-sm font-normal text-secondary-foreground">
                    {{ $this->isEditing
                        ? 'Perbarui data surat masuk.'
                        : 'Isi nomor dan data surat yang diterima' }}
                </p>
            </div>
            <a href="{{ route('persuratan.masuk.index') }}" class="kt-btn kt-btn-outline" wire:navigate>
                <i class="ki-filled ki-left"></i>
                Kembali
            </a>
        </div>
    </div>

    <div class="kt-container-fixed">
        <form wire:submit="save" class="grid gap-5 lg:gap-7.5">
            <div class="kt-card">
                <div class="kt-card-header">
                    <h3 class="kt-card-title">Data Surat</h3>
                </div>
                <div class="kt-card-content grid gap-5 lg:grid-cols-2">
                    <div class="kt-form-item">
                        <label class="kt-form-label">Nomor Surat / Agenda</label>
                        <input type="text" class="kt-input w-full font-mono" wire:model="number_formatted"
                            placeholder="Contoh: 001/PEM/2026" />
                        @error('number_formatted') <div class="kt-form-message">{{ $message }}</div> @enderror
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

                    <div class="kt-form-item">
                        <label class="kt-form-label">Pengirim</label>
                        <input type="text" class="kt-input w-full" wire:model="sender"
                            placeholder="Contoh: Dinas Pendidikan Kabupaten" />
                        @error('sender') <div class="kt-form-message">{{ $message }}</div> @enderror
                    </div>

                    <div class="kt-form-item">
                        <label class="kt-form-label">Nomor Surat Pengirim</label>
                        <input type="text" class="kt-input w-full" wire:model="sender_number"
                            placeholder="Opsional" />
                        @error('sender_number') <div class="kt-form-message">{{ $message }}</div> @enderror
                    </div>

                    <div class="kt-form-item lg:col-span-2">
                        <label class="kt-form-label">Perihal</label>
                        <input type="text" class="kt-input w-full" wire:model="subject"
                            placeholder="Contoh: Undangan Rapat Koordinasi" />
                        @error('subject') <div class="kt-form-message">{{ $message }}</div> @enderror
                    </div>

                    <div class="kt-form-item">
                        <label class="kt-form-label">Tanggal Surat</label>
                        <input type="date" class="kt-input w-full" wire:model="letter_date" />
                        @error('letter_date') <div class="kt-form-message">{{ $message }}</div> @enderror
                    </div>

                    <div class="kt-form-item">
                        <label class="kt-form-label">Tanggal Diterima</label>
                        <input type="date" class="kt-input w-full" wire:model="received_date" />
                        @error('received_date') <div class="kt-form-message">{{ $message }}</div> @enderror
                    </div>

                    <div class="kt-form-item lg:col-span-2">
                        <label class="kt-form-label">Catatan</label>
                        <input type="text" class="kt-input w-full" wire:model="notes" placeholder="Opsional" />
                        @error('notes') <div class="kt-form-message">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            <div class="kt-card">
                <div class="kt-card-header">
                    <h3 class="kt-card-title">Lampiran File</h3>
                </div>
                <div class="kt-card-content grid gap-5">
                    <div class="kt-form-item">
                        <label class="kt-form-label">File surat (opsional)</label>
                        <div class="grid gap-3">
                            @if ($current_file_path && ! $file)
                                <div class="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                                    <i class="ki-filled ki-file text-base"></i>
                                    <span>File saat ini: {{ $current_file_name ?: basename($current_file_path) }}</span>
                                    @if ($letter?->file_path)
                                        <a href="{{ route('persuratan.masuk.download', $letter) }}" class="text-primary hover:underline">Unduh</a>
                                    @endif
                                </div>
                            @endif
                            @if ($file)
                                <div class="flex items-center gap-2 text-sm text-muted-foreground">
                                    <i class="ki-filled ki-file-up text-base"></i>
                                    <span>File baru: {{ $file->getClientOriginalName() }}</span>
                                </div>
                            @endif
                            <input type="file" wire:model="file"
                                accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.webp,application/pdf"
                                class="text-sm kt-input" />
                            <p class="text-xs text-muted-foreground">PDF, Word, atau gambar. Maksimal 10MB.</p>
                            <div wire:loading wire:target="file" class="text-xs text-muted-foreground">Mengunggah file...</div>
                        </div>
                        @error('file') <div class="kt-form-message">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <a href="{{ route('persuratan.masuk.index') }}" class="kt-btn kt-btn-outline" wire:navigate>Batal</a>
                <button type="submit" class="kt-btn kt-btn-primary" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="save">
                        {{ $this->isEditing ? 'Simpan Perubahan' : 'Catat Surat' }}
                    </span>
                    <span wire:loading wire:target="save">Memproses...</span>
                </button>
            </div>
        </form>
    </div>
</div>
