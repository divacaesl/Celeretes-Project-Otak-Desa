<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Services\AuditLogger;
use App\Services\DocumentComparisonService;
use Illuminate\Http\Request;

/**
 * Perbandingan dua dokumen desa (mis. RKPDes tahun berbeda). Hanya staf berizin
 * document.view; setiap dokumen tetap diperiksa hak aksesnya satu per satu.
 */
class DocumentComparisonController extends Controller
{
    public function __construct(private DocumentComparisonService $comparison)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'a' => ['nullable', 'integer'],
            'b' => ['nullable', 'integer', 'different:a'],
        ], [
            'b.different' => 'Pilih dua dokumen yang berbeda untuk dibandingkan.',
        ]);

        $documents = Document::query()
            ->when(! $user->isKades(), fn ($q) => $q->where('access_level', '!=', 'kades'))
            ->orderBy('title')
            ->get(['id', 'title', 'year', 'period']);

        $result = null;

        if (! empty($data['a']) && ! empty($data['b'])) {
            $a = Document::with('category')->findOrFail($data['a']);
            $b = Document::with('category')->findOrFail($data['b']);

            abort_unless($a->canBeAccessedBy($user) && $b->canBeAccessedBy($user), 403);

            $result = $this->comparison->compare($a, $b);

            AuditLogger::log('view', 'dokumen', 'perbandingan', 'Bandingkan dokumen: '.$a->title.' dengan '.$b->title, [
                'a' => $a->id,
                'b' => $b->id,
            ]);
        }

        return view('staff.knowledge.compare', [
            'documents' => $documents,
            'result' => $result,
            'selected' => ['a' => $data['a'] ?? null, 'b' => $data['b'] ?? null],
        ]);
    }
}
