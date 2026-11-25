<?php

namespace App\Services;

use App\Models\Document;
use App\Support\Text;

/**
 * Desa Memory: menelusuri riwayat sebuah program/topik (mis. "pembangunan jalan
 * Dusun A") lintas dokumen desa, dari usulan sampai laporan realisasi.
 *
 * Mesin pencarinya adalah RagService::retrieve() yang sama dengan DESA AI, sehingga
 * (1) hak akses per role tetap ditegakkan (AI/Desa Memory tidak pernah membaca
 * dokumen di luar hak akses penanya) dan (2) relevansi memakai gerbang yang sama.
 * Hasilnya disusun sebagai linimasa per tahun. Tiap dokumen dipetakan ke satu
 * tahap siklus program berdasarkan kategorinya, lalu dilaporkan tahap mana yang
 * sudah memiliki dokumen pendukung dan tahap mana yang belum ditemukan.
 *
 * Tidak memakai LLM generatif: ringkasan disusun dari data hasil retrieval saja.
 */
class DesaMemoryService
{
    public const LIMIT = 60;

    public const SNIPPETS_PER_DOCUMENT = 2;

    /** Tahap siklus program (urutan = urutan tampil). */
    public const STAGES = [
        'usulan' => 'Usulan & musyawarah',
        'perencanaan' => 'Perencanaan',
        'anggaran' => 'Penganggaran',
        'regulasi' => 'Penetapan / regulasi',
        'pelaksanaan' => 'Pelaksanaan',
        'realisasi' => 'Laporan realisasi',
    ];

    /** Slug kategori dokumen => tahap siklus program. */
    public const CATEGORY_STAGE = [
        'proposal' => 'usulan',
        'notulen' => 'usulan',
        'rpjmdes' => 'perencanaan',
        'rkpdes' => 'perencanaan',
        'apbdes' => 'anggaran',
        'perdes' => 'regulasi',
        'perkades' => 'regulasi',
        'sk-desa' => 'regulasi',
        'dokumentasi-pembangunan' => 'pelaksanaan',
        'laporan' => 'realisasi',
    ];

    public const NOT_FOUND_MESSAGE = 'Tidak ditemukan dokumen yang memuat topik tersebut pada dokumen yang dapat Anda akses.';

    public function __construct(private RagService $rag)
    {
    }

    /**
     * @param  string  $role  staff | kades (public tidak memakai fitur ini)
     * @return array<string, mixed>
     */
    public function trace(string $query, string $role): array
    {
        $query = trim($query);
        $terms = Text::keywords($query);
        $hits = $query === '' ? collect() : $this->rag->retrieve($query, $role, self::LIMIT);

        // Kelompokkan hasil per dokumen: skor terbaik + maksimal 2 kutipan kalimat.
        $byDocument = [];

        foreach ($hits as $row) {
            $document = $row['document'];
            $chunk = $row['chunk'];
            $id = $document->id;

            if (! isset($byDocument[$id])) {
                $byDocument[$id] = ['document' => $document, 'score' => 0.0, 'snippets' => []];
            }

            $byDocument[$id]['score'] = max($byDocument[$id]['score'], (float) $row['score']);

            // chunk_index 0 adalah teks metadata (judul/kategori), bukan isi dokumen.
            if ((int) $chunk->chunk_index > 0 && count($byDocument[$id]['snippets']) < self::SNIPPETS_PER_DOCUMENT) {
                $byDocument[$id]['snippets'][] = [
                    'page' => $chunk->page_number,
                    'text' => $this->bestSentence((string) $chunk->content, $terms),
                ];
            }
        }

        $stageOrder = array_flip(array_keys(self::STAGES));
        $entries = [];

        foreach ($byDocument as $item) {
            /** @var Document $document */
            $document = $item['document'];
            $slug = (string) ($document->category?->slug ?? '');
            $stageKey = self::CATEGORY_STAGE[$slug] ?? null;

            $entries[] = [
                'document' => $document,
                'year' => $this->yearOf($document),
                'stage_key' => $stageKey,
                'stage_label' => $stageKey !== null ? self::STAGES[$stageKey] : 'Dokumen terkait',
                'stage_order' => $stageKey !== null ? $stageOrder[$stageKey] : count(self::STAGES),
                'snippets' => $item['snippets'],
                'score' => round($item['score'], 3),
            ];
        }

        usort($entries, function (array $x, array $y): int {
            return [$x['year'] ?? PHP_INT_MAX, $x['stage_order'], $x['document']->title]
                <=> [$y['year'] ?? PHP_INT_MAX, $y['stage_order'], $y['document']->title];
        });

        $timeline = [];
        foreach ($entries as $entry) {
            $key = $entry['year'] ?? 0;
            if (! isset($timeline[$key])) {
                $timeline[$key] = ['year' => $entry['year'], 'entries' => []];
            }
            $timeline[$key]['entries'][] = $entry;
        }

        $stageCount = array_fill_keys(array_keys(self::STAGES), 0);
        foreach ($entries as $entry) {
            if ($entry['stage_key'] !== null) {
                $stageCount[$entry['stage_key']]++;
            }
        }

        $stages = [];
        foreach (self::STAGES as $key => $label) {
            $stages[] = [
                'key' => $key,
                'label' => $label,
                'count' => $stageCount[$key],
                'covered' => $stageCount[$key] > 0,
            ];
        }

        return [
            'query' => $query,
            'role' => $role,
            'found' => count($entries) > 0,
            'total' => count($entries),
            'timeline' => array_values($timeline),
            'stages' => $stages,
            'summary' => $this->summary($query, $entries, $stages),
        ];
    }

    private function yearOf(Document $document): ?int
    {
        if ($document->year) {
            return (int) $document->year;
        }

        if (preg_match('/\b((?:19|20)\d{2})\b/', (string) $document->period, $match)) {
            return (int) $match[1];
        }

        return null;
    }

    /** @param  array<int, string>  $terms */
    private function bestSentence(string $content, array $terms): string
    {
        $best = '';
        $bestScore = -1;

        foreach (Text::sentences($content) as $sentence) {
            $score = count(array_intersect($terms, Text::tokens($sentence)));
            if ($score > $bestScore) {
                $best = $sentence;
                $bestScore = $score;
            }
        }

        return Text::excerpt($best !== '' ? $best : $content, 240);
    }

    /**
     * @param  array<int, array<string, mixed>>  $entries
     * @param  array<int, array<string, mixed>>  $stages
     */
    private function summary(string $query, array $entries, array $stages): string
    {
        if (! $entries) {
            return self::NOT_FOUND_MESSAGE;
        }

        $years = array_values(array_filter(array_column($entries, 'year')));
        $span = $years
            ? (min($years) === max($years) ? (string) min($years) : min($years).'–'.max($years))
            : 'tanpa keterangan tahun';

        $covered = [];
        $missing = [];
        foreach ($stages as $stage) {
            if ($stage['covered']) {
                $covered[] = $stage['label'];
            } else {
                $missing[] = $stage['label'];
            }
        }

        $text = sprintf('Topik “%s” tercatat pada %d dokumen (%s).', $query, count($entries), $span);
        $text .= $covered ? ' Tahap yang terdokumentasi: '.implode(', ', $covered).'.' : '';
        $text .= $missing
            ? ' Belum ditemukan dokumen untuk tahap: '.implode(', ', $missing).'.'
            : ' Seluruh tahap siklus program memiliki dokumen pendukung.';

        return $text;
    }
}
