@extends('layouts.public')

@section('title', 'Persuratan Desa — ' . $identity->name)

@section('content')
<section class="py-14 lg:py-16">
    <div class="mx-auto max-w-7xl px-4 lg:px-8">
        <div class="mb-10 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="mb-2 text-sm font-semibold uppercase tracking-wide text-desa-600">Layanan Administrasi</p>
                <h1 class="text-2xl font-bold text-gray-900 lg:text-3xl">Persuratan {{ $identity->name }}</h1>
                <p class="mt-2 max-w-2xl text-gray-600">
                    Ajukan surat keterangan dan dokumen administrasi desa secara online. Pantau status permohonan dengan nomor HP Anda.
                </p>
            </div>
            <a href="{{ route('persuratan.track') }}"
                class="inline-flex items-center gap-2 rounded-lg border border-desa-200 bg-white px-4 py-2.5 text-sm font-semibold text-desa-700 transition hover:bg-desa-50">
                <i class="ki-filled ki-magnifier text-sm"></i>
                Cek Status (No. HP)
            </a>
        </div>

       

        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($templates as $template)
                @php $userCount = count($template->userPlaceholderNames()); @endphp
                <article class="overflow-hidden rounded-2xl border border-gray-100 bg-white p-6 shadow-sm transition hover:border-desa-200 hover:shadow-md">
                    <div class="mb-4 flex items-center gap-3">
                        <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-desa-50 text-desa-600">
                            <i class="ki-filled {{ $template->categoryIcon() }} text-lg"></i>
                        </div>
                        <h2 class="min-w-0 text-base font-bold leading-snug text-gray-900">
                            <a href="{{ route('persuratan.show', $template->code) }}" class="hover:text-desa-600">
                                {{ $template->name }}
                            </a>
                        </h2>
                    </div>
                    <a href="{{ route('persuratan.show', $template->code) }}"
                        class="inline-flex items-center gap-1 text-sm font-semibold text-desa-600 hover:underline">
                        Ajukan sekarang
                        <i class="ki-filled ki-arrow-right text-xs"></i>
                    </a>
                </article>
            @empty
                <div class="col-span-full rounded-2xl bg-white p-12 text-center text-gray-500">
                    Belum ada template surat yang tersedia untuk diajukan.
                </div>
            @endforelse
        </div>

        @if ($templates->hasPages())
            <div class="mt-10">
                {{ $templates->links() }}
            </div>
        @endif
    </div>
</section>
@endsection
