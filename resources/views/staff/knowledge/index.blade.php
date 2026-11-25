{{--
    Daftar dokumen Knowledge Desa (Modul 1) - gaya tabel terinspirasi
    referensi Knowledge Base/Document Management System.
    $documents - paginator Document (with('category','summary','uploader'))
    $categories - koleksi DocumentCategory untuk filter
    $stats - array ringkas (total, published, draft, categories)
--}}
@extends('layouts.app', ['title' => 'Knowledge Desa'])

@section('content')

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-ui.stat-card :value="$stats['total'] ?? 0" label="Total Dokumen" icon="library-big" color="#605ca8" />
        <x-ui.stat-card :value="$stats['published'] ?? 0" label="Diterbitkan" icon="check-circle-2" color="#00a65a" />
        <x-ui.stat-card :value="$stats['draft'] ?? 0" label="Draf" icon="pencil-line" color="#d2d6de" textClass="text-gray-700" />
        <x-ui.stat-card :value="$stats['categories'] ?? 0" label="Kategori" icon="tags" color="#00c0ef" />
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700">
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex flex-wrap items-center justify-between gap-3">
            <form method="GET" class="flex flex-wrap items-center gap-2">
                <div class="relative">
                    <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari dokumen..."
                           class="pl-9 pr-3 py-2 text-sm rounded-lg border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 focus:ring-2 focus:ring-blue-500 outline-none w-56">
                </div>
                <select name="category" onchange="this.form.submit()" class="text-sm rounded-lg border border-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 px-3 py-2 focus:ring-2 focus:ring-blue-500 outline-none">
                    <option value="">Semua Kategori</option>
                    @foreach($categories ?? [] as $category)
                        <option value="{{ $category->slug }}" @selected(request('category') === $category->slug)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </form>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('staff.knowledge.compare') }}" class="inline-flex items-center gap-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-sm font-medium px-4 py-2 rounded-lg transition">
                    <i data-lucide="git-compare" class="w-4 h-4"></i> Bandingkan
                </a>
                <a href="{{ route('staff.knowledge.memory') }}" class="inline-flex items-center gap-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-sm font-medium px-4 py-2 rounded-lg transition">
                    <i data-lucide="history" class="w-4 h-4"></i> Desa Memory
                </a>
                <a href="{{ route('staff.knowledge.create') }}" class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg transition">
                <i data-lucide="plus" class="w-4 h-4"></i> Tambah Dokumen
            </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50 text-gray-500 dark:text-gray-400 text-xs uppercase tracking-wide">
                    <tr>
                        <th class="text-left px-5 py-3 font-semibold">Judul Dokumen</th>
                        <th class="text-left px-5 py-3 font-semibold">Kategori</th>
                        <th class="text-left px-5 py-3 font-semibold">Akses</th>
                        <th class="text-left px-5 py-3 font-semibold">Status</th>
                        <th class="text-left px-5 py-3 font-semibold">Dilihat</th>
                        <th class="text-right px-5 py-3 font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50 dark:divide-gray-700">
                    @forelse($documents ?? [] as $document)
                        <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-700/30">
                            <td class="px-5 py-3.5">
                                <p class="font-medium text-gray-800 dark:text-gray-100">{{ $document->title }}</p>
                                <p class="text-xs text-gray-400">{{ $document->period }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-gray-600 dark:text-gray-300">{{ $document->category->name ?? '-' }}</td>
                            <td class="px-5 py-3.5 text-gray-600 dark:text-gray-300 capitalize">{{ $document->access_level }}</td>
                            <td class="px-5 py-3.5"><x-ui.status-badge :status="$document->status" /></td>
                            <td class="px-5 py-3.5 text-gray-500 dark:text-gray-400">{{ $document->views_count }}</td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <a href="{{ route('staff.knowledge.show', $document) }}" class="text-gray-400 hover:text-blue-600 inline-block p-1"><i data-lucide="eye" class="w-4 h-4"></i></a>
                                <a href="{{ route('staff.knowledge.edit', $document) }}" class="text-gray-400 hover:text-amber-600 inline-block p-1"><i data-lucide="pencil" class="w-4 h-4"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-ui.empty-state icon="library-big" title="Belum ada dokumen" description="Klik &quot;Tambah Dokumen&quot; untuk mengunggah dokumen pertama." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(isset($documents) && method_exists($documents, 'links'))
            <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-700">{{ $documents->links() }}</div>
        @endif
    </div>

@endsection
