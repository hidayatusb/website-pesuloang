<?php

use App\Models\LetterRequest;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::demo1.base')] class extends Component {
    public string $filter = 'semua';

    public function with(): array
    {
        return [
            'requests' => LetterRequest::query()
                ->with(['template', 'outgoingLetter'])
                ->when($this->filter !== 'semua', fn ($q) => $q->where('status', $this->filter))
                ->ordered()
                ->get(),
            'statuses' => LetterRequest::statuses(),
        ];
    }
};
?>

<div>
    <div class="kt-container-fixed">
        <div class="flex flex-wrap items-center justify-between gap-5 pb-7.5 lg:items-end">
            <div class="flex flex-col justify-center gap-2">
                <h1 class="text-xl font-medium leading-none text-mono">Permohonan Surat</h1>
                <p class="text-sm font-normal text-secondary-foreground">
                    Permohonan dari warga — dilacak dengan nomor HP
                </p>
            </div>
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
                <h3 class="kt-card-title mt-3">Daftar Permohonan</h3>
                <input type="text" placeholder="Cari kode, nama, atau perihal..." class="kt-input sm:w-64 mb-3"
                    data-kt-datatable-search="#permohonan_datatable" />
            </div>

            <div id="permohonan_datatable" class="kt-card-table" data-kt-datatable="true" data-kt-datatable-page-size="10"
                wire:key="permohonan-table-{{ $filter }}">
                <div class="kt-table-wrapper kt-scrollable max-w-full overflow-auto">
                    <table class="kt-table kt-table-border min-w-[1080px]" data-kt-datatable-table="true">
                        <thead>
                            <tr>
                                <th scope="col" class="min-w-[140px]" data-kt-datatable-column="phone">
                                    <span class="kt-table-col">
                                        <span class="kt-table-col-label">No. HP</span>
                                        <span class="kt-table-col-sort"></span>
                                    </span>
                                </th>
                                <th scope="col" class="min-w-[180px]" data-kt-datatable-column="applicant">
                                    <span class="kt-table-col">
                                        <span class="kt-table-col-label">Pemohon</span>
                                        <span class="kt-table-col-sort"></span>
                                    </span>
                                </th>
                                <th scope="col" class="min-w-[200px]" data-kt-datatable-column="template">
                                    <span class="kt-table-col">
                                        <span class="kt-table-col-label">Jenis Surat</span>
                                        <span class="kt-table-col-sort"></span>
                                    </span>
                                </th>
                                <th scope="col" class="min-w-[140px]" data-kt-datatable-column="date">
                                    <span class="kt-table-col">
                                        <span class="kt-table-col-label">Diajukan</span>
                                        <span class="kt-table-col-sort"></span>
                                    </span>
                                </th>
                                <th scope="col" class="min-w-[140px]" data-kt-datatable-column="status"
                                    data-kt-datatable-column-sort="false">
                                    <span class="kt-table-col">
                                        <span class="kt-table-col-label">Status</span>
                                    </span>
                                </th>
                                <th scope="col" class="text-end" data-kt-datatable-column="actions"
                                    data-kt-datatable-column-sort="false"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($requests as $item)
                                <tr wire:key="permohonan-{{ $item->id }}">
                                    <td>
                                        @if ($item->whatsappUrl())
                                            <a href="{{ $item->whatsappUrl() }}" target="_blank" rel="noopener noreferrer"
                                                class="kt-badge kt-badge-sm kt-badge-success kt-badge-outline gap-1.5 font-mono">
                                                <i class="ki-filled ki-whatsapp text-sm"></i>
                                                {{ $item->applicant_phone }}
                                            </a>
                                        @else
                                            <span class="text-sm text-muted-foreground">-</span>
                                        @endif
                                        
                                    </td>
                                    <td>
                                        <p class="font-medium text-foreground">{{ $item->applicant_name }}</p>
                                        @if ($item->applicant_nik)
                                            <p class="mt-1 text-xs text-muted-foreground">NIK {{ $item->applicant_nik }}</p>
                                        @endif
                                    </td>
                                    <td>
                                        <p class="font-medium text-foreground">{{ $item->template?->name ?? '-' }}</p>
                                        <p class="mt-1 text-xs text-muted-foreground">{{ $item->template?->code }}</p>
                                    </td>
                                    <td class="text-muted-foreground text-sm">{{ $item->formattedDate() }}</td>
                                    <td>
                                        <span class="kt-badge kt-badge-sm {{ $item->statusBadgeClass() }} kt-badge-outline">
                                            {{ $item->statusLabel() }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <div class="flex justify-end gap-1">
                                            @if ($item->hasIssuedLetter())
                                                <a href="{{ route('persuratan.keluar.download', $item->outgoingLetter) }}"
                                                    class="kt-btn kt-btn-sm kt-btn-icon kt-btn-ghost" title="Unduh Surat">
                                                    <i class="ki-filled ki-file-down"></i>
                                                </a>
                                            @elseif ($item->letter_template_id && $item->status === 'diproses')
                                                <a href="{{ route('persuratan.keluar.create', ['permohonan' => $item->id]) }}"
                                                    class="kt-btn kt-btn-sm kt-btn-icon kt-btn-ghost" wire:navigate title="Terbitkan Surat">
                                                    <i class="ki-filled ki-exit-right"></i>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-10 text-center text-muted-foreground">
                                        Belum ada permohonan surat dari website.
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
