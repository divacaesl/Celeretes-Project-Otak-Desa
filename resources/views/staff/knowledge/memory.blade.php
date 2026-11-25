{{--
    Desa Memory: riwayat sebuah program/topik lintas dokumen desa.
    $query  - kata kunci yang dicari (string)
    $result - keluaran DesaMemoryService::trace() atau null
--}}
@extends('layouts.app', ['title' => 'Desa Memory'])

@section('content')
<div class="max-w-4xl">
    <a href="{{ route('staff.knowledge.index') }}" class="text-sm text-gray-500 hover:text-gray-800 dark:hover:text-gray-200 flex items-center gap-1 mb-4">
        <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Knowledge Desa
    </a>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-5 mb-6">
        <h1 class="text-lg font-bold text-gray-800 dark:text-gray-100 mb-1">Desa Memory</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
            Telusuri riwayat sebuah program desa lintas dokumen, dari usulan, perencanaan, penganggaran, hingga laporan realisasi.
            Hanya dokumen terbit yang boleh Anda akses yang ditelusuri.
        </p>
        <form method="GET" action="{{ route('staff.knowledge.memory') }}" class="flex flex-wrap gap-3 items-start">
            <div class="flex-1 min-w-[16rem]">
                <input type="text" name="q" value="{{ $query }}" required minlength="3" maxlength="200"
                       placeholder="Contoh: pembangunan jalan Dusun A"
                       class="w-full text-sm rounded-lg border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 px-3 py-2">
                @error('q')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
                <i data-lucide="history" class="w-4 h-4"></i> Telusuri
            </button>
        </form>
    </div>

    @if($result)
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-5 mb-6">
            <p class="text-sm text-gray-700 dark:text-gray-200 leading-relaxed mb-4">{{ $result['summary'] }}</p>

            @if($result['found'])
                <div class="flex flex-wrap gap-2">
                    @foreach($result['stages'] as $stage)
                        <span class="text-xs font-medium px-3 py-1 rounded-full {{ $stage['covered'] ? 'bg-green-50 text-green-700 border border-green-200' : 'bg-gray-50 text-gray-400 border border-gray-200' }}">
                            {{ $stage['label'] }}: {{ $stage['covered'] ? $stage['count'].' dokumen' : 'belum ditemukan' }}
                        </span>
                    @endforeach
                </div>
            @endif
        </div>

        @foreach($result['timeline'] as $group)
            <div class="mb-6">
                <h2 class="text-base font-bold text-gray-800 dark:text-gray-100 mb-3">{{ $group['year'] ?? 'Tanpa keterangan tahun' }}</h2>
                <div class="space-y-3 border-l-2 border-blue-200 pl-4">
                    @foreach($group['entries'] as $entry)
                        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-4">
                            <div class="flex flex-wrap items-center gap-2 mb-1">
                                <span class="text-xs font-semibold text-blue-600 bg-blue-50 dark:bg-blue-900/30 dark:text-blue-300 px-2.5 py-1 rounded-full">{{ $entry['stage_label'] }}</span>
                                <span class="text-xs text-gray-400">{{ $entry['document']->category->name ?? '-' }}</span>
                            </div>
                            <a href="{{ route('staff.knowledge.show', $entry['document']) }}" class="font-semibold text-gray-800 dark:text-gray-100 hover:text-blue-600">{{ $entry['document']->title }}</a>
                            @foreach($entry['snippets'] as $snippet)
                                <p class="text-sm text-gray-600 dark:text-gray-300 mt-2">
                                    “{{ $snippet['text'] }}”
                                    @if($snippet['page'])<span class="text-xs text-gray-400">(hal. {{ $snippet['page'] }})</span>@endif
                                </p>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    @endif
</div>
@endsection
