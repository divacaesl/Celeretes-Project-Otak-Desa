<?php

namespace App\Services;

use App\Models\Document;
use App\Support\Text;

/**
 * Perbandingan dua dokumen desa (mis. RKPDes pada tahun yang berbeda).
 *
 * Pendekatan sengaja DETERMINISTIK dan tidak memakai LLM: setiap dokumen dipecah
 * menjadi kalimat (dari chunk hasil ingestion), lalu setiap kalimat dicocokkan
 * dengan kalimat paling mirip di dokumen lain memakai kemiripan Jaccard atas
 * himpunan token (setelah stopword dibuang dan kata di-stem). Dengan begitu hasil
 * dapat diperiksa ulang dan tidak berisiko menghasilkan perbedaan yang dikarang.
 *
 * Klasifikasi kalimat dokumen A terhadap dokumen B:
 *  - identik   : skor >= SAME_THRESHOLD
 *  - berubah   : CHANGE_THRESHOLD <= skor < SAME_THRESHOLD (angka yang berbeda dilaporkan)
 *  - hanya di A: skor < CHANGE_THRESHOLD
 * Kalimat B yang tidak mirip dengan kalimat A manapun dilaporkan sebagai "hanya di B".
 */
class DocumentComparisonService
{
    public const MAX_UNITS = 400;

    public const SAME_THRESHOLD = 0.85;

    public const CHANGE_THRESHOLD = 0.4;

    public const MAX_ROWS = 30;

    public const MIN_TOKENS = 2;

    /** @return array<string, mixed> */
    public function compare(Document $a, Document $b): array
    {
        $unitsA = $this->units($a);
        $unitsB = $this->units($b);

        $bestA = [];
        $bestB = array_fill(0, count($unitsB), 0.0);

        foreach ($unitsA as $i => $unitA) {
            $best = 0.0;
            $bestIndex = null;

            foreach ($unitsB as $j => $unitB) {
                $score = $this->jaccard($unitA['set'], $unitB['set']);

                if ($score > $best) {
                    $best = $score;
                    $bestIndex = $j;
                }
                if ($score > $bestB[$j]) {
                    $bestB[$j] = $score;
                }
            }

            $bestA[$i] = ['score' => $best, 'index' => $bestIndex];
        }

        $same = 0;
        $changed = [];
        $onlyA = [];
        $sumA = 0.0;

        foreach ($unitsA as $i => $unitA) {
            $score = $bestA[$i]['score'];
            $index = $bestA[$i]['index'];
            $sumA += $score;

            if ($score >= self::SAME_THRESHOLD) {
                $same++;
            } elseif ($score >= self::CHANGE_THRESHOLD && $index !== null) {
                $unitB = $unitsB[$index];
                $changed[] = [
                    'a' => ['text' => $unitA['text'], 'page' => $unitA['page']],
                    'b' => ['text' => $unitB['text'], 'page' => $unitB['page']],
                    'score' => round($score, 2),
                    'removed' => array_values(array_diff($unitA['figures'], $unitB['figures'])),
                    'added' => array_values(array_diff($unitB['figures'], $unitA['figures'])),
                ];
            } else {
                $onlyA[] = ['text' => $unitA['text'], 'page' => $unitA['page']];
            }
        }

        $onlyB = [];
        $sumB = 0.0;

        foreach ($unitsB as $j => $unitB) {
            $sumB += $bestB[$j];

            if ($bestB[$j] < self::CHANGE_THRESHOLD) {
                $onlyB[] = ['text' => $unitB['text'], 'page' => $unitB['page']];
            }
        }

        $simA = count($unitsA) > 0 ? $sumA / count($unitsA) : 0.0;
        $simB = count($unitsB) > 0 ? $sumB / count($unitsB) : 0.0;
        $similarity = round(($simA + $simB) / 2, 4);

        $counts = [
            'same' => $same,
            'changed' => count($changed),
            'only_a' => count($onlyA),
            'only_b' => count($onlyB),
        ];

        $tfA = $this->termFrequency($unitsA);
        $tfB = $this->termFrequency($unitsB);

        $warning = null;
        if (! $unitsA || ! $unitsB) {
            $warning = 'Salah satu dokumen belum memiliki teks yang dapat dibandingkan (ekstraksi teks belum berhasil).';
        }

        return [
            'a' => $this->meta($a, count($unitsA)),
            'b' => $this->meta($b, count($unitsB)),
            'similarity' => $similarity,
            'counts' => $counts,
            'changed' => array_slice($changed, 0, self::MAX_ROWS),
            'only_a' => array_slice($onlyA, 0, self::MAX_ROWS),
            'only_b' => array_slice($onlyB, 0, self::MAX_ROWS),
            'truncated' => count($changed) > self::MAX_ROWS || count($onlyA) > self::MAX_ROWS || count($onlyB) > self::MAX_ROWS,
            'shared_terms' => $this->topTerms($tfA, $tfB, true),
            'distinct_a' => $this->topTerms($tfA, $tfB, false),
            'distinct_b' => $this->topTerms($tfB, $tfA, false),
            'summary' => $this->summary($counts, $similarity, count($unitsA), count($unitsB)),
            'warning' => $warning,
        ];
    }

    /**
     * Kalimat dokumen (chunk_index 0 = metadata, dilewati). Kalimat yang berulang
     * akibat overlap antar-chunk hanya dihitung sekali.
     *
     * @return array<int, array<string, mixed>>
     */
    private function units(Document $document): array
    {
        $chunks = $document->chunks()
            ->where('chunk_index', '>', 0)
            ->orderBy('chunk_index')
            ->get(['page_number', 'content']);

        $units = [];
        $seen = [];

        foreach ($chunks as $chunk) {
            foreach (Text::sentences((string) $chunk->content) as $sentence) {
                $key = mb_strtolower($sentence);
                if (isset($seen[$key])) {
                    continue;
                }

                $tokens = Text::tokens($sentence);
                if (count($tokens) < self::MIN_TOKENS) {
                    continue;
                }

                $seen[$key] = true;
                $units[] = [
                    'text' => $sentence,
                    'page' => $chunk->page_number,
                    'tokens' => $tokens,
                    'set' => array_flip(array_unique($tokens)),
                    'figures' => $this->figures($sentence),
                ];

                if (count($units) >= self::MAX_UNITS) {
                    break 2;
                }
            }
        }

        return $units;
    }

    /** @return array<int, string> angka/nominal yang muncul pada kalimat. */
    private function figures(string $text): array
    {
        preg_match_all('/\d[\d.,]*/u', $text, $matches);

        $figures = [];
        foreach ($matches[0] as $figure) {
            $figure = rtrim($figure, '.,');
            if ($figure !== '') {
                $figures[] = $figure;
            }
        }

        return array_values(array_unique($figures));
    }

    /**
     * @param  array<int|string, int>  $a  himpunan token (token => indeks)
     * @param  array<int|string, int>  $b
     */
    private function jaccard(array $a, array $b): float
    {
        if (! $a || ! $b) {
            return 0.0;
        }

        $intersection = count(array_intersect_key($a, $b));
        $union = count($a) + count($b) - $intersection;

        return $union > 0 ? $intersection / $union : 0.0;
    }

    /**
     * @param  array<int, array<string, mixed>>  $units
     * @return array<string, int>
     */
    private function termFrequency(array $units): array
    {
        $frequency = [];

        foreach ($units as $unit) {
            foreach ($unit['tokens'] as $token) {
                if (mb_strlen($token) < 3 || ctype_digit($token)) {
                    continue;
                }
                $frequency[$token] = ($frequency[$token] ?? 0) + 1;
            }
        }

        return $frequency;
    }

    /**
     * @param  array<string, int>  $primary
     * @param  array<string, int>  $other
     * @return array<int, string>
     */
    private function topTerms(array $primary, array $other, bool $shared): array
    {
        $scores = [];

        foreach ($primary as $term => $count) {
            $term = (string) $term;
            $inOther = isset($other[$term]);

            if ($shared && $inOther) {
                $scores[$term] = min($count, $other[$term]);
            } elseif (! $shared && ! $inOther) {
                $scores[$term] = $count;
            }
        }

        arsort($scores);

        return array_map('strval', array_slice(array_keys($scores), 0, $shared ? 10 : 8));
    }

    /** @return array<string, mixed> */
    private function meta(Document $document, int $units): array
    {
        $document->loadMissing('category');

        return [
            'id' => $document->id,
            'title' => $document->title,
            'category' => $document->category?->name,
            'year' => $document->year,
            'period' => $document->period,
            'version' => $document->version,
            'pages' => $document->page_count,
            'units' => $units,
        ];
    }

    /** @param  array<string, int>  $counts */
    private function summary(array $counts, float $similarity, int $totalA, int $totalB): string
    {
        return sprintf(
            'Kemiripan isi kedua dokumen sekitar %d%%. Dari %d kalimat dokumen A: %d identik, %d berubah (redaksi atau angka), dan %d tidak ditemukan pada dokumen B. Dokumen B memiliki %d kalimat, dan %d di antaranya hanya ada pada dokumen B.',
            (int) round($similarity * 100),
            $totalA,
            $counts['same'],
            $counts['changed'],
            $counts['only_a'],
            $totalB,
            $counts['only_b']
        );
    }
}
