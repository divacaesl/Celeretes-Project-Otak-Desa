<?php

namespace Tests\Feature;

use App\Services\DocumentComparisonService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentComparisonTest extends TestCase
{
    use RefreshDatabase;

    private string $textA = "=== Halaman 1 ===\nAnggaran pembangunan jalan Dusun A sebesar Rp 350.000.000. Penanggung jawab kegiatan adalah Dewi Lestari. Pelatihan kader posyandu dilaksanakan setiap bulan.";

    private string $textB = "=== Halaman 1 ===\nAnggaran pembangunan jalan Dusun A sebesar Rp 450.000.000. Penanggung jawab kegiatan adalah Dewi Lestari. Pembangunan saluran drainase Dusun B dianggarkan tersendiri.";

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBasics();
    }

    public function test_service_classifies_identical_changed_and_unique_sentences(): void
    {
        $a = $this->makeDocument(['title' => 'RKPDes Uji 2025', 'year' => 2025], $this->textA);
        $b = $this->makeDocument(['title' => 'RKPDes Uji 2026', 'year' => 2026], $this->textB);

        $result = app(DocumentComparisonService::class)->compare($a, $b);

        $this->assertSame(1, $result['counts']['same']);
        $this->assertGreaterThanOrEqual(1, $result['counts']['changed']);
        $this->assertGreaterThanOrEqual(1, $result['counts']['only_a']);
        $this->assertGreaterThanOrEqual(1, $result['counts']['only_b']);
        $this->assertGreaterThan(0.0, $result['similarity']);
        $this->assertLessThan(1.0, $result['similarity']);
    }

    public function test_changed_sentence_reports_the_figures_that_differ(): void
    {
        $a = $this->makeDocument(['title' => 'RKPDes Uji 2025', 'year' => 2025], $this->textA);
        $b = $this->makeDocument(['title' => 'RKPDes Uji 2026', 'year' => 2026], $this->textB);

        $result = app(DocumentComparisonService::class)->compare($a, $b);

        $removed = array_merge(...array_column($result['changed'], 'removed'));
        $added = array_merge(...array_column($result['changed'], 'added'));

        $this->assertContains('350.000.000', $removed);
        $this->assertContains('450.000.000', $added);
    }

    public function test_identical_documents_have_full_similarity(): void
    {
        $a = $this->makeDocument(['title' => 'Dokumen Kembar 1'], $this->textA);
        $b = $this->makeDocument(['title' => 'Dokumen Kembar 2'], $this->textA);

        $result = app(DocumentComparisonService::class)->compare($a, $b);

        $this->assertEquals(1.0, $result['similarity']);
        $this->assertSame(0, $result['counts']['changed']);
        $this->assertSame(0, $result['counts']['only_a']);
        $this->assertSame(0, $result['counts']['only_b']);
    }

    public function test_staff_can_open_the_comparison_page(): void
    {
        $a = $this->makeDocument(['title' => 'RKPDes Uji 2025', 'year' => 2025], $this->textA);
        $b = $this->makeDocument(['title' => 'RKPDes Uji 2026', 'year' => 2026], $this->textB);

        $this->loginAs('administrasi@penambangan.test');

        $this->get(route('staff.knowledge.compare', ['a' => $a->id, 'b' => $b->id]))
            ->assertOk()
            ->assertSee('RKPDes Uji 2025')
            ->assertSee('RKPDes Uji 2026')
            ->assertSee('350.000.000')
            ->assertSee('450.000.000');
    }

    public function test_comparing_a_document_with_itself_is_rejected(): void
    {
        $a = $this->makeDocument(['title' => 'RKPDes Uji 2025'], $this->textA);

        $this->loginAs('administrasi@penambangan.test');

        $this->get(route('staff.knowledge.compare', ['a' => $a->id, 'b' => $a->id]))
            ->assertSessionHasErrors('b');
    }

    public function test_kades_only_document_cannot_be_compared_by_regular_staff(): void
    {
        $open = $this->makeDocument(['title' => 'Dokumen Terbuka'], $this->textA);
        $secret = $this->makeDocument(['title' => 'Dokumen Rahasia Kades', 'access_level' => 'kades'], $this->textB);

        $this->loginAs('administrasi@penambangan.test');

        $this->get(route('staff.knowledge.compare', ['a' => $open->id, 'b' => $secret->id]))
            ->assertForbidden();
    }

    public function test_guests_are_redirected_away(): void
    {
        $this->get(route('staff.knowledge.compare'))->assertRedirect(route('public.home'));
    }
}
