@extends('layouts.public')

@section('title', 'Cek Status Permohonan — ' . $identity->name)

@section('content')
<section class="py-14 lg:py-16">
    <div class="mx-auto max-w-2xl px-4 lg:px-8">
        <div class="mb-8 text-center">
            <p class="mb-2 text-sm font-semibold uppercase tracking-wide text-desa-600">Persuratan Desa</p>
            <h1 class="text-2xl font-bold text-gray-900 lg:text-3xl">Cek Status Permohonan</h1>
            <p class="mt-2 text-gray-600">Masukkan nomor HP yang dipakai saat mengajukan surat.</p>
        </div>

        <form method="GET" action="{{ route('persuratan.track') }}" class="mb-8 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
            <label class="mb-1.5 block text-sm font-medium text-gray-700">Nomor HP</label>
            <div class="flex flex-col gap-3 sm:flex-row">
                <input type="tel" name="hp" value="{{ old('hp', $phone) }}" inputmode="numeric"
                    class="w-full rounded-lg border border-gray-200 px-3 py-2.5 text-sm outline-none ring-desa-500 focus:ring-2"
                    placeholder="08xxxxxxxxxx" />
                <button type="submit"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-desa-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-desa-700">
                    Cari
                </button>
            </div>
        </form>

        @if (session('success'))
            <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @if ($searched)
            @if ($requests->isNotEmpty())
                <div class="mb-4 text-sm text-gray-600">
                    Ditemukan {{ $requests->count() }} permohonan untuk nomor
                    <span class="font-semibold text-gray-900">{{ $normalizedPhone ?: $phone }}</span>.
                </div>

                <div class="flex flex-col gap-4">
                    @foreach ($requests as $letterRequest)
                        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
                            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Jenis surat</p>
                                    <p class="mt-1 text-base font-bold text-gray-900">{{ $letterRequest->template?->name ?? '-' }}</p>
                                </div>
                                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $letterRequest->statusPublicBadgeClass() }}">
                                    {{ $letterRequest->statusLabel() }}
                                </span>
                            </div>

                            <dl class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <dt class="text-xs text-gray-500">Pemohon</dt>
                                    <dd class="mt-1 text-sm font-medium text-gray-900">{{ $letterRequest->applicant_name }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-gray-500">No. HP</dt>
                                    <dd class="mt-1 text-sm font-medium text-gray-900">{{ $letterRequest->applicant_phone }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-gray-500">Diajukan</dt>
                                    <dd class="mt-1 text-sm font-medium text-gray-900">{{ $letterRequest->formattedDate() }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-gray-500">Perihal</dt>
                                    <dd class="mt-1 text-sm font-medium text-gray-900">{{ $letterRequest->subject ?? '-' }}</dd>
                                </div>
                            </dl>

                            @if ($letterRequest->admin_notes)
                                <div class="mt-5 rounded-xl bg-gray-50 px-4 py-3 text-sm text-gray-700">
                                    <p class="font-semibold text-gray-900">Catatan petugas</p>
                                    <p class="mt-1">{{ $letterRequest->admin_notes }}</p>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="mt-6">
                    <a href="{{ route('persuratan.index') }}" class="text-sm font-semibold text-desa-600 hover:underline">
                        Ajukan surat lainnya
                    </a>
                </div>
            @else
                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-center text-sm text-amber-800">
                    Tidak ada permohonan untuk nomor HP
                    <span class="font-semibold">{{ $normalizedPhone ?: $phone }}</span>.
                </div>
            @endif
        @endif
    </div>
</section>
@endsection
