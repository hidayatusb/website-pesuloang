<?php

namespace App\Livewire\Demo1;

use Livewire\Component;

class Sidebar extends Component
{
    public function isActive(string|array $patterns): bool
    {
        return request()->routeIs($patterns);
    }

    public function render()
    {
        return view('livewire.demo1.sidebar', [
            'sections' => [
                [
                    'heading' => 'Menu',
                    'items' => [
                        [
                            'label' => 'Dashboard',
                            'route' => 'dashboard.index',
                            'active' => 'dashboard.index',
                            'icon' => 'ki-element-11',
                        ],
                    ],
                ],
                [
                    'heading' => 'Website Desa',
                    'items' => [
                        [
                            'label' => 'Identitas Desa',
                            'route' => 'desa.identitas.index',
                            'active' => 'desa.identitas.*',
                            'icon' => 'ki-flag',
                        ],
                        [
                            'label' => 'Statistika Desa',
                            'route' => 'desa.statistika.index',
                            'active' => 'desa.statistika.*',
                            'icon' => 'ki-chart-line',
                        ],
                        [
                            'label' => 'Berita & Pengumuman',
                            'route' => 'desa.berita.index',
                            'active' => 'desa.berita.*',
                            'icon' => 'ki-book',
                        ],
                        [
                            'label' => 'UMKM Desa',
                            'route' => 'desa.umkm.index',
                            'active' => 'desa.umkm.*',
                            'icon' => 'ki-shop',
                        ],
                        [
                            'label' => 'Layanan Desa',
                            'route' => 'desa.layanan.index',
                            'active' => 'desa.layanan.*',
                            'icon' => 'ki-clipboard',
                        ],
                        [
                            'label' => 'Infografis',
                            'route' => 'desa.infografis.index',
                            'active' => 'desa.infografis.*',
                            'icon' => 'ki-picture',
                        ],
                        [
                            'label' => 'Dokumen Desa',
                            'route' => 'desa.dokumen.index',
                            'active' => 'desa.dokumen.*',
                            'icon' => 'ki-files',
                        ],
                        [
                            'label' => 'Dokumentasi / Galeri',
                            'route' => 'desa.galeri.index',
                            'active' => 'desa.galeri.*',
                            'icon' => 'ki-picture',
                        ],
                        [
                            'label' => 'Aparatur Desa',
                            'route' => 'desa.aparatur.index',
                            'active' => 'desa.aparatur.*',
                            'icon' => 'ki-people',
                        ],
                    ],
                ],
                [
                    'heading' => 'Persuratan Digital',
                    'items' => [
                        [
                            'label' => 'Permohonan Surat',
                            'route' => 'persuratan.permohonan.index',
                            'active' => 'persuratan.permohonan.*',
                            'icon' => 'ki-questionnaire-tablet',
                        ],
                        [
                            'label' => 'Surat Masuk',
                            'route' => 'persuratan.masuk.index',
                            'active' => 'persuratan.masuk.*',
                            'icon' => 'ki-entrance-left',
                        ],
                        [
                            'label' => 'Surat Keluar',
                            'route' => 'persuratan.keluar.index',
                            'active' => 'persuratan.keluar.*',
                            'icon' => 'ki-exit-right',
                        ],
                        [
                            'label' => 'Template Surat',
                            'route' => 'persuratan.template.index',
                            'active' => 'persuratan.template.*',
                            'icon' => 'ki-document',
                        ],
                    ],
                ],
            ],
        ]);
    }
}
