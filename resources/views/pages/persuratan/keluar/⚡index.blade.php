<?php

use App\Models\OutgoingLetter;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::demo1.base')] class extends Component {
    public string $filter = 'semua';

    public function with(): array
    {
        return [
            'letters' => OutgoingLetter::query()
                ->with(['template', 'numberSetting'])
                ->when($this->filter !== 'semua', fn ($q) => $q->where('status', $this->filter))
                ->ordered()
                ->get(),
            'statuses' => OutgoingLetter::statuses(),
        ];
    }
};
?>

<div>
    <div class="kt-container-fixed">
        <div class="flex flex-wrap items-center justify-between gap-5 pb-7.5 lg:items-end">
            <div class="flex flex-col justify-center gap-2">
                <h1 class="text-xl font-medium leading-none text-mono">Surat Keluar</h1>
                <p class="text-sm font-normal text-secondary-foreground">
                    Buat dan kelola surat keluar dari template Word
                </p>
            </div>
            <a href="{{ route('persuratan.keluar.create') }}" class="kt-btn kt-btn-primary" wire:navigate>
                <i class="ki-filled ki-plus"></i>
                Buat Surat
            </a>
        </div>
    </div>

    <div class="kt-container-fixed">
        <div class="mb-5 flex flex-wrap gap-2">
            <button type="button" wire:click="$set('filter', 'semua')"
                class="kt-btn kt-btn-sm {{ $filter === 'semua' ? 'kt-btn-primary' : 'kt-btn-outline' }}">
                Semua
            </button>
            @foreach ($statuses as $key => $label)
                <button type="button" wire:click="$set('filter', '{{ $key }}')"
                    class="kt-btn kt-btn-sm {{ $filter === $key ? 'kt-btn-primary' : 'kt-btn-outline' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <div class="kt-card">
            <div class="kt-card-header flex-wrap gap-3">
                <h3 class="kt-card-title mt-3">Daftar Surat Keluar</h3>
                <input type="text" placeholder="Cari nomor atau perihal..." class="kt-input sm:w-56 mb-3"
                    data-kt-datatable-search="#keluar_datatable" />
            </div>

            <div id="keluar_datatable" class="kt-card-table" data-kt-datatable="true" data-kt-datatable-page-size="10"
                wire:key="keluar-table-{{ $filter }}">
                <div class="kt-table-wrapper kt-scrollable max-w-full overflow-auto">
                    <table class="kt-table kt-table-border min-w-[960px]" data-kt-datatable-table="true">
                        <thead>
                            <tr>
                                <th scope="col" class="min-w-[180px]" data-kt-datatable-column="number">
                                    <span class="kt-table-col">
                                        <span class="kt-table-col-label">Nomor Surat</span>
                                        <span class="kt-table-col-sort"></span>
                                    </span>
                                </th>
                                <th scope="col" class="min-w-[240px]" data-kt-datatable-column="subject">
                                    <span class="kt-table-col">
                                        <span class="kt-table-col-label">Perihal</span>
                                        <span class="kt-table-col-sort"></span>
                                    </span>
                                </th>
                                <th scope="col" class="min-w-[140px]" data-kt-datatable-column="date">
                                    <span class="kt-table-col">
                                        <span class="kt-table-col-label">Tanggal</span>
                                        <span class="kt-table-col-sort"></span>
                                    </span>
                                </th>
                                <th scope="col" class="min-w-[160px]" data-kt-datatable-column="template">
                                    <span class="kt-table-col">
                                        <span class="kt-table-col-label">Template</span>
                                        <span class="kt-table-col-sort"></span>
                                    </span>
                                </th>
                                <th scope="col" class="min-w-[100px]" data-kt-datatable-column="status">
                                    <span class="kt-table-col">
                                        <span class="kt-table-col-label">Status</span>
                                        <span class="kt-table-col-sort"></span>
                                    </span>
                                </th>
                                <th scope="col" class="text-end" data-kt-datatable-column="actions"
                                    data-kt-datatable-column-sort="false"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($letters as $letter)
                                <tr wire:key="keluar-{{ $letter->id }}">
                                    <td>
                                        <p class="font-medium text-foreground font-mono text-sm">{{ $letter->number_formatted }}</p>
                                        @if ($letter->recipient)
                                            <p class="mt-1 text-xs text-muted-foreground line-clamp-1">Kepada: {{ $letter->recipient }}</p>
                                        @endif
                                    </td>
                                    <td>
                                        <p class="font-medium text-foreground">{{ $letter->subject }}</p>
                                    </td>
                                    <td class="text-muted-foreground">{{ $letter->formattedDate() }}</td>
                                    <td>
                                        <span class="kt-badge kt-badge-sm kt-badge-outline">
                                            {{ $letter->template?->code ?: ($letter->template?->name ?? '-') }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="kt-badge kt-badge-sm {{ $letter->status === 'terbit' ? 'kt-badge-success' : 'kt-badge-secondary' }} kt-badge-outline">
                                            {{ $letter->statusLabel() }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <div class="flex justify-end gap-1">
                                            @if ($letter->file_path)
                                                <a href="{{ route('persuratan.keluar.download', $letter) }}"
                                                    class="kt-btn kt-btn-sm kt-btn-icon kt-btn-ghost" title="Unduh">
                                                    <i class="ki-filled ki-file-down"></i>
                                                </a>
                                            @endif
                                            <a href="{{ route('persuratan.keluar.edit', $letter) }}"
                                                class="kt-btn kt-btn-sm kt-btn-icon kt-btn-ghost" wire:navigate title="Edit">
                                                <i class="ki-filled ki-notepad-edit"></i>
                                            </a>
                                            <form method="POST" action="{{ route('persuratan.keluar.destroy', $letter) }}" class="inline"
                                                onsubmit="return confirm('Yakin ingin menghapus surat ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="kt-btn kt-btn-sm kt-btn-icon kt-btn-ghost text-red-500" title="Hapus">
                                                    <i class="ki-filled ki-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-10 text-center text-muted-foreground">
                                        Belum ada surat keluar.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="kt-datatable-toolbar">
                    <div class="kt-datatable-length">
                        Tampilkan
                        <select class="kt-select kt-select-sm w-16" name="perpage" data-kt-datatable-size="true"></select>
                        per halaman
                    </div>
                    <div class="kt-datatable-info">
                        <span data-kt-datatable-info="true"></span>
                        <div class="kt-datatable-pagination" data-kt-datatable-pagination="true"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
