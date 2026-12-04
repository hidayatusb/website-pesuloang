<?php

use App\Models\LetterTemplate;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('layouts::demo1.base')] class extends Component {
    public function with(): array
    {
        return [
            'templates' => LetterTemplate::query()
                ->ordered()
                ->orderByDesc('created_at')
                ->get(),
        ];
    }
};
?>

<div>
    <div class="kt-container-fixed">
        <div class="flex flex-wrap items-center justify-between gap-5 pb-7.5 lg:items-end">
            <div class="flex flex-col justify-center gap-2">
                <h1 class="text-xl font-medium leading-none text-mono">Template Surat</h1>
                <p class="text-sm font-normal text-secondary-foreground">
                    Kelola template surat Word (.docx) beserta placeholdernya
                </p>
            </div>
            <a href="{{ route('persuratan.template.create') }}" class="kt-btn kt-btn-primary" wire:navigate>
                <i class="ki-filled ki-plus"></i>
                Tambah Template
            </a>
        </div>
    </div>

    <div class="kt-container-fixed">
        <div class="kt-card">
            <div class="kt-card-header flex-wrap gap-3">
                <h3 class="kt-card-title mt-3">Daftar Template</h3>
                <input type="text" placeholder="Cari nama atau kode..." class="kt-input sm:w-48 mb-3"
                    data-kt-datatable-search="#template_datatable" />
            </div>

            <div id="template_datatable" class="kt-card-table" data-kt-datatable="true" data-kt-datatable-page-size="10"
                wire:key="template-table">
                <div class="kt-table-wrapper kt-scrollable max-w-full overflow-auto">
                    <table class="kt-table kt-table-border min-w-[900px]" data-kt-datatable-table="true">
                        <thead>
                            <tr>
                                <th scope="col" class="min-w-[240px]" data-kt-datatable-column="name">
                                    <span class="kt-table-col">
                                        <span class="kt-table-col-label">Nama Template</span>
                                        <span class="kt-table-col-sort"></span>
                                    </span>
                                </th>
                                <th scope="col" class="w-[110px]" data-kt-datatable-column="code">
                                    <span class="kt-table-col">
                                        <span class="kt-table-col-label">Kode</span>
                                        <span class="kt-table-col-sort"></span>
                                    </span>
                                </th>
                                <th scope="col" class="min-w-[140px]" data-kt-datatable-column="placeholders">
                                    <span class="kt-table-col">
                                        <span class="kt-table-col-label">Placeholder</span>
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
                            @forelse ($templates as $template)
                                <tr wire:key="template-{{ $template->id }}">
                                    <td>
                                        <p class="font-medium text-foreground">{{ $template->name }}</p>
                                       
                                    </td>
                                    <td>
                                        <span class="kt-badge kt-badge-sm kt-badge-outline">{{ $template->code }}</span>
                                    </td>
                                    <td>
                                        @php
                                            $roles = $template->placeholderRoles();
                                            $userCount = collect($roles)->filter(fn ($role) => $role === 'user')->count();
                                            $adminCount = collect($roles)->filter(fn ($role) => $role === 'admin')->count();
                                        @endphp
                                        <div class="flex flex-wrap gap-1">
                                            <span class="kt-badge kt-badge-sm kt-badge-outline">{{ count($roles) }} field</span>
                                            @if ($userCount)
                                                <span class="kt-badge kt-badge-sm kt-badge-success kt-badge-outline">{{ $userCount }} user</span>
                                            @endif
                                            @if ($adminCount)
                                                <span class="kt-badge kt-badge-sm kt-badge-warning kt-badge-outline">{{ $adminCount }} admin</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <form method="POST" action="{{ route('persuratan.template.toggle', $template) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                class="kt-badge kt-badge-sm {{ $template->is_active ? 'kt-badge-success' : 'kt-badge-secondary' }} kt-badge-outline cursor-pointer">
                                                {{ $template->is_active ? 'Aktif' : 'Nonaktif' }}
                                            </button>
                                        </form>
                                    </td>
                                    <td class="text-end">
                                        <div class="flex justify-end gap-1">
                                            @if ($template->file_path)
                                                <a href="{{ route('persuratan.template.download', $template) }}"
                                                    class="kt-btn kt-btn-sm kt-btn-icon kt-btn-ghost" title="Unduh Word">
                                                    <i class="ki-filled ki-file-down"></i>
                                                </a>
                                            @endif
                                            <a href="{{ route('persuratan.template.edit', $template) }}"
                                                class="kt-btn kt-btn-sm kt-btn-icon kt-btn-ghost" wire:navigate title="Edit">
                                                <i class="ki-filled ki-notepad-edit"></i>
                                            </a>
                                            <form method="POST" action="{{ route('persuratan.template.destroy', $template) }}" class="inline"
                                                onsubmit="return confirm('Yakin ingin menghapus template ini?')">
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
                                    <td colspan="5" class="py-10 text-center text-muted-foreground">
                                        Belum ada template surat.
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
