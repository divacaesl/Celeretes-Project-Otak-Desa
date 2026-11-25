{{--
    Perbandingan dua dokumen desa (Knowledge Desa).
    $documents - koleksi Document (id, title, year, period) yang boleh dipilih
    $selected  - ['a' => id|null, 'b' => id|null]
    $result    - keluaran DocumentComparisonService::compare() atau null
--}}
@extends('layouts.app', ['title' => 'Bandingkan Dokumen'])

@section('content')
<div class="max-w-5xl">
    <a href="{{ route('staff.knowledge.index') }}" class="text-sm text-gray-500 hover:text-gray-800 dark:hover:text-gray-200 flex items-center gap-1 mb-4">
        <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Knowledge Desa
    </a>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-5 mb-6">
        <h1 class="text-lg font-bold text-gray-800 dark:text-gray-100 mb-1">Bandingkan Dokumen</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
            Pilih dua dokumen, misalnya RKPDes tahun berbeda, untuk melihat kalimat yang identik, berubah, atau hanya ada di salah satu dokumen.
        </p>

        <form method="GET" action="{{ route('staff.knowledge.compare') }}" class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
            <div>
                <label for="doc-a" class="block text-xs font-semibold text-gray-500 mb-1">Dokumen A</label>
                <select id="doc-a" name="a" required class="w-full text-sm rounded-lg border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 px-3 py-2">
                    <option value="">Pilih dokumen...</option>
                    @foreach($documents as $doc)
                        <option value="{{ $doc->id }}" @selected((int) ($selected['a'] ?? 0) === $doc->id)>{{ $doc->title }}{{ $doc->year ? ' ('.$doc->year.')' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="doc-b" class="block text-xs font-semibold text-gray-500 mb-1">Dokumen B</label>
                <select id="doc-b" name="b" required class="w-full text-sm rounded-lg border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 px-3 py-2">
                    <option value="">Pilih dokumen...</option>
                    @foreach($documents as $doc)
                        <option value="{{ $doc->id }}" @selected((int) ($selected['b'] ?? 0) === $doc->id)>{{ $doc->title }}{{ $doc->year ? ' ('.$doc->year.')' : '' }}</option>
                    @endforeach
                </select>
                @error('b')
                    <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="inline-flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
                <i data-lucide="git-compare" class="w-4 h-4"></i> Bandingkan
            </button>
        </form>
    </div>

    @if($result)
        @if(! empty($result['warning']))
            <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 text-amber-800 text-sm px-4 py-3">{{ $result['warning'] }}</div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            @foreach(['a' => 'Dokumen A', 'b' => 'Dokumen B'] as $key => $label)
                @php $meta = $result[$key]; @endphp
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-4">
                    <p class="text-xs font-semibold text-gray-400 uppercase mb-1">{{ $label }}</p>
                    <p class="font-semibold text-gray-800 dark:text-gray-100">{{ $meta['title'] }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                        {{ $meta['category'] ?? '-' }}
                        &middot; Tahun {{ $meta['year'] ?? '-' }}
                        @if($meta['period']) &middot; {{ $meta['period'] }} @endif
                        &middot; Versi {{ $meta['version'] ?? 1 }}
                        &middot; {{ $meta['pages'] ?? '-' }} halaman
                        &middot; {{ $meta['units'] }} kalimat dianalisis
                    </p>
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-4">
            <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-100 dark:border-gray-700 p-4">
                <p class="text-2xl font-bold text-gray-800 dark:text-gray-100">{{ (int) round($result['similarity'] * 100) }}%</p>
                <p class="text-xs text-gray-500">Kemiripan isi</p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-100 dark:border-gray-700 p-4">
                <p class="text-2xl font-bold text-green-600">{{ $result['counts']['same'] }}</p>
                <p class="text-xs text-gray-500">Kalimat identik</p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-100 dark:border-gray-700 p-4">
                <p class="text-2xl font-bold text-amber-600">{{ $result['counts']['changed'] }}</p>
                <p class="text-xs text-gray-500">Kalimat berubah</p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-100 dark:border-gray-700 p-4">
                <p class="text-2xl font-bold text-red-600">{{ $result['counts']['only_a'] }}</p>
                <p class="text-xs text-gray-500">Hanya di dokumen A</p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-100 dark:border-gray-700 p-4">
                <p class="text-2xl font-bold text-blue-600">{{ $result['counts']['only_b'] }}</p>
                <p class="text-xs text-gray-500">Hanya di dokumen B</p>
            </div>
        </div>

        <p class="text-sm text-gray-600 dark:text-gray-300 mb-6 leading-relaxed">{{ $result['summary'] }}</p>

        @if($result['changed'])
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 mb-6 overflow-x-auto">
                <h2 class="px-5 py-3 font-semibold text-gray-800 dark:text-gray-100 border-b border-gray-100 dark:border-gray-700">Kalimat yang berubah</h2>
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500 text-xs uppercase">
                        <tr>
                            <th class="text-left px-5 py-2">Dokumen A</th>
                            <th class="text-left px-5 py-2">Dokumen B</th>
                            <th class="text-left px-5 py-2">Angka</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50 dark:divide-gray-700">
                        @foreach($result['changed'] as $row)
                            <tr class="align-top">
                                <td class="px-5 py-3 text-gray-700 dark:text-gray-200">{{ $row['a']['text'] }} @if($row['a']['page'])<span class="text-xs text-gray-400">(hal. {{ $row['a']['page'] }})</span>@endif</td>
                                <td class="px-5 py-3 text-gray-700 dark:text-gray-200">{{ $row['b']['text'] }} @if($row['b']['page'])<span class="text-xs text-gray-400">(hal. {{ $row['b']['page'] }})</span>@endif</td>
                                <td class="px-5 py-3 text-xs text-gray-600 dark:text-gray-300">
                                    @if($row['removed'] || $row['added'])
                                        A: {{ $row['removed'] ? implode(', ', $row['removed']) : '-' }}<br>
                                        B: {{ $row['added'] ? implode(', ', $row['added']) : '-' }}
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-4">
                <h2 class="font-semibold text-gray-800 dark:text-gray-100 mb-2">Hanya ada di dokumen A</h2>
                @forelse($result['only_a'] as $row)
                    <p class="text-sm text-gray-700 dark:text-gray-200 mb-2">{{ $row['text'] }} @if($row['page'])<span class="text-xs text-gray-400">(hal. {{ $row['page'] }})</span>@endif</p>
                @empty
                    <p class="text-sm text-gray-400">Tidak ada.</p>
                @endforelse
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-4">
                <h2 class="font-semibold text-gray-800 dark:text-gray-100 mb-2">Hanya ada di dokumen B</h2>
                @forelse($result['only_b'] as $row)
                    <p class="text-sm text-gray-700 dark:text-gray-200 mb-2">{{ $row['text'] }} @if($row['page'])<span class="text-xs text-gray-400">(hal. {{ $row['page'] }})</span>@endif</p>
                @empty
                    <p class="text-sm text-gray-400">Tidak ada.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-4 mb-4 text-sm">
            <p class="mb-2"><span class="font-semibold">Istilah bersama:</span> {{ $result['shared_terms'] ? implode(', ', $result['shared_terms']) : '-' }}</p>
            <p class="mb-2"><span class="font-semibold">Istilah khas dokumen A:</span> {{ $result['distinct_a'] ? implode(', ', $result['distinct_a']) : '-' }}</p>
            <p><span class="font-semibold">Istilah khas dokumen B:</span> {{ $result['distinct_b'] ? implode(', ', $result['distinct_b']) : '-' }}</p>
        </div>

        <p class="text-xs text-gray-400">
            Perbandingan dihitung otomatis dari kemiripan kata per kalimat (tanpa AI generatif); periksa kembali pada dokumen asli sebelum dijadikan dasar keputusan.
            @if($result['truncated']) Daftar dipangkas pada {{ \App\Services\DocumentComparisonService::MAX_ROWS }} baris per bagian. @endif
        </p>
    @endif
</div>
@endsection
