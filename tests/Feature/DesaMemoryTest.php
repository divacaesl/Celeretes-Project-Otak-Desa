<?php

namespace Tests\Feature;

use App\Models\DocumentCategory;
use App\Services\DesaMemoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DesaMemoryTest extends TestCase
{
    use RefreshDatabase;

    private string $topic = 'pembangunan jalan Dusun A';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
    }

    private function make(string $title, string $slug, int $year, string $text, array $extra = [])
    {
        return $this->makeDocument($extra + [
            'title' => $title,
            'category_id' => DocumentCategory::where('slug', $slug)->value('id'),
            'year' => $year,
            'period' => 'Tahun '.$year,
        ], "=== Halaman 1 ===\n".$text);
    }

    private function seedProgramHistory(): void
    {
        $this->make('Proposal Jalan Dusun A 2024', 'proposal', 2024, 'Usulan pembangunan jalan Dusun A disampaikan warga dalam musyawarah dusun.');
        $this->make('RKPDes Uji 2025', 'rkpdes', 2025, 'Program pembangunan jalan Dusun A masuk rencana kerja pemerintah desa.');
        $this->make('APBDes Uji 2025', 'apbdes', 2025, 'Anggaran pembangunan jalan Dusun A sebesar Rp 350.000.000.');
        $this->make('Laporan Realisasi Uji 2026', 'laporan', 2026, 'Realisasi pembangunan jalan Dusun A selesai seratus persen.');
        $this->make('SOP Pelayanan Surat Uji', 'sop', 2026, 'Pemohon membawa kartu keluarga dan fotokopi identitas untuk pengajuan surat.');
    }

    public function test_timeline_is_ordered_by_year_and_excludes_unrelated_documents(): void
    {
        $this->seedProgramHistory();

        $result = app(DesaMemoryService::class)->trace($this->topic, 'staff');

        $this->assertTrue($result['found']);
        $this->assertSame([2024, 2025, 2026], array_column($result['timeline'], 'year'));

        $titles = [];
        foreach ($result['timeline'] as $group) {
            foreach ($group['entries'] as $entry) {
                $titles[] = $entry['document']->title;
            }
        }

        $this->assertContains('Proposal Jalan Dusun A 2024', $titles);
        $this->assertContains('Laporan Realisasi Uji 2026', $titles);
        $this->assertNotContains('SOP Pelayanan Surat Uji', $titles);
    }

    public function test_stage_coverage_reports_which_stages_have_documents(): void
    {
        $this->seedProgramHistory();

        $result = app(DesaMemoryService::class)->trace($this->topic, 'staff');
        $covered = array_column($result['stages'], 'covered', 'key');

        $this->assertTrue($covered['usulan']);
        $this->assertTrue($covered['perencanaan']);
        $this->assertTrue($covered['anggaran']);
        $this->assertTrue($covered['realisasi']);
        $this->assertFalse($covered['pelaksanaan']);
        $this->assertStringContainsString('Belum ditemukan dokumen untuk tahap', $result['summary']);
    }

    public function test_entries_carry_a_sentence_snippet_with_page(): void
    {
        $this->seedProgramHistory();

        $result = app(DesaMemoryService::class)->trace($this->topic, 'staff');
        $snippets = [];

        foreach ($result['timeline'] as $group) {
            foreach ($group['entries'] as $entry) {
                foreach ($entry['snippets'] as $snippet) {
                    $snippets[] = $snippet;
                }
            }
        }

        $this->assertNotEmpty($snippets);
        $this->assertSame(1, $snippets[0]['page']);
    }

    public function test_unrelated_topic_returns_nothing(): void
    {
        $this->seedProgramHistory();

        $result = app(DesaMemoryService::class)->trace('Siapa presiden Amerika Serikat', 'staff');

        $this->assertFalse($result['found']);
        $this->assertSame(DesaMemoryService::NOT_FOUND_MESSAGE, $result['summary']);
    }

    public function test_kades_only_documents_are_hidden_from_regular_staff(): void
    {
        $this->make('Notulen Rahasia Kades 2025', 'notulen', 2025, 'Pembahasan pembangunan jalan Dusun A bersifat rahasia.', ['access_level' => 'kades']);

        $service = app(DesaMemoryService::class);

        $this->assertFalse($service->trace($this->topic, 'staff')['found']);
        $this->assertTrue($service->trace($this->topic, 'kades')['found']);
    }

    public function test_staff_can_open_the_memory_page_and_see_the_history(): void
    {
        $this->seedProgramHistory();
        $this->loginAs('administrasi@penambangan.test');

        $this->get(route('staff.knowledge.memory', ['q' => $this->topic]))
            ->assertOk()
            ->assertSee('Proposal Jalan Dusun A 2024')
            ->assertSee('Laporan Realisasi Uji 2026');
    }

    public function test_guests_are_redirected_away(): void
    {
        $this->get(route('staff.knowledge.memory'))->assertRedirect(route('public.home'));
    }
}
