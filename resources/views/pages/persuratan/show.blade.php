@extends('layouts.public')

@section('title', 'Ajukan ' . $template->name . ' — ' . $identity->name)

@section('content')
<section class="py-14 lg:py-16">
    <div class="mx-auto max-w-3xl px-4 lg:px-8">
        <div class="mb-8">
            <a href="{{ route('persuratan.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm font-medium text-desa-600 hover:underline">
                <i class="ki-filled ki-left text-xs"></i>
                Kembali ke daftar surat
            </a>
            <p class="mb-2 text-sm font-semibold uppercase tracking-wide text-desa-600">{{ $template->categoryLabel() }}</p>
            <h1 class="text-2xl font-bold text-gray-900 lg:text-3xl">{{ $template->name }}</h1>
            <p class="mt-2 text-gray-600">
                Lengkapi data pemohon. Nomor HP wajib diisi dan dipakai untuk cek status permohonan.
            </p>
        </div>

        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <p class="font-semibold">Periksa kembali isian Anda:</p>
                <ul class="mt-2 list-disc space-y-1 ps-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('persuratan.store', $template->code) }}" class="space-y-6">
            @csrf

            <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
                <h2 class="mb-1 text-base font-bold text-gray-900">Data Pemohon</h2>
                
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($userFields as $field)
                        @php $isPhone = strtolower($field) === strtolower($phoneField); @endphp
                        <div @class(['sm:col-span-2' => $isPhone || count($userFields) === 1])>
                            <label class="mb-1.5 block text-sm font-medium text-gray-700">
                                {{ \App\Models\LetterTemplate::placeholderLabel($field) }}
                                @if ($isPhone)
                                    <span class="text-red-500">*</span>
                                @endif
                            </label>
                            <input type="{{ $isPhone ? 'tel' : 'text' }}"
                                name="placeholders[{{ $field }}]"
                                value="{{ old('placeholders.'.$field) }}"
                                required
                                @if ($isPhone) inputmode="numeric" @endif
                                class="w-full rounded-lg border border-gray-200 px-3 py-2.5 text-sm outline-none ring-desa-500 focus:ring-2"
                                @if (! empty($hints[$field])) placeholder="{{ $hints[$field] }}" @endif
                            />
                            @if (! empty($hints[$field]))
                                <p class="mt-1 text-xs text-gray-500">{{ $hints[$field] }}</p>
                            @elseif ($isPhone)
                                <p class="mt-1 text-xs text-gray-500">Dipakai untuk cek status permohonan.</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 mt-4">
                <a href="{{ route('persuratan.index') }}" class="text-sm font-medium text-gray-600 hover:text-desa-600">Batal</a>
                <button type="submit"
                    class="inline-flex items-center gap-2 rounded-lg bg-desa-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-desa-700">
                    Kirim Permohonan
                    <i class="ki-filled ki-arrow-right text-xs"></i>
                </button>
            </div>
        </form>
    </div>
</section>
@endsection
