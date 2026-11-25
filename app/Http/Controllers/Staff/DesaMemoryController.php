<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\DesaMemoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Desa Memory: linimasa riwayat sebuah program desa lintas dokumen.
 * Role penelusuran ditentukan server (staff / kades), bukan dari input pengguna.
 */
class DesaMemoryController extends Controller
{
    public function __construct(private DesaMemoryService $memory)
    {
    }

    public function index(Request $request)
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'min:3', 'max:200'],
        ]);

        $query = trim((string) ($data['q'] ?? ''));
        $result = null;

        if ($query !== '') {
            $role = $request->user()->isKades() ? 'kades' : 'staff';
            $result = $this->memory->trace($query, $role);

            AuditLogger::log('ai_query', 'dokumen', 'desa-memory', 'Desa Memory: '.Str::limit($query, 120, ''), [
                'found' => $result['found'],
                'documents' => $result['total'],
            ]);
        }

        return view('staff.knowledge.memory', [
            'query' => $query,
            'result' => $result,
        ]);
    }
}
