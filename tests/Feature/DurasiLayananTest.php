<?php

namespace Tests\Feature;

use App\Services\LayananDurationService;
use App\Services\SatkerService;
use Tests\TestCase;

class DurasiLayananTest extends TestCase
{
    public function test_durasi_layanan_requires_authentication(): void
    {
        $this->get('/durasi-layanan')->assertRedirect(route('login'));
    }

    public function test_durasi_layanan_renders_gold_insights(): void
    {
        $this->mock(SatkerService::class, function ($mock) {
            $mock->shouldReceive('getSatkerById')->andReturn(null);
            $mock->shouldReceive('getListSatker')->andReturn(collect());
        });

        $this->mock(LayananDurationService::class, function ($mock) {
            $mock->shouldReceive('getDurationInsights')->andReturn([
                'summary' => (object) [
                    'total_layanan' => 100,
                    'avg_sk_pelantikan' => 36.9,
                    'avg_sk_spmt' => 47.5,
                    'avg_sk_spmj' => 47.2,
                    'avg_sk_tmt' => 18.8,
                    'sla_lte_14' => 25,
                    'sla_15_30' => 25,
                    'sla_31_60' => 25,
                    'sla_gt_60' => 25,
                ],
                'yearly_trend' => collect(),
                'slowest_satkers' => collect(),
                'fastest_satkers' => collect(),
                'available_years' => collect([2025, 2024]),
            ]);
        });

        $response = $this->withoutMiddleware()->get('/durasi-layanan');

        $response->assertStatus(200);
        $response->assertSee('Durasi Administrasi Pelayanan Kepegawaian');
        $response->assertSee('47.5');
    }

    public function test_durasi_layanan_normalizes_and_passes_year_range(): void
    {
        $this->mock(SatkerService::class, function ($mock) {
            $mock->shouldReceive('getSatkerById')->andReturn(null);
            $mock->shouldReceive('getListSatker')->andReturn(collect());
        });

        $this->mock(LayananDurationService::class, function ($mock) {
            $mock->shouldReceive('getDurationInsights')
                ->once()
                ->with(null, null, '2022', '2025', 2)
                ->andReturn([
                    'summary' => (object) [
                        'total_layanan' => 50,
                        'avg_sk_pelantikan' => 10.0,
                        'avg_sk_spmt' => 12.0,
                        'avg_sk_spmj' => 11.0,
                        'avg_sk_tmt' => 5.0,
                        'sla_lte_14' => 30,
                        'sla_15_30' => 10,
                        'sla_31_60' => 5,
                        'sla_gt_60' => 5,
                    ],
                    'yearly_trend' => collect(),
                    'slowest_satkers' => collect(),
                    'fastest_satkers' => collect(),
                    'available_years' => collect([2025, 2024, 2023, 2022]),
                ]);
        });

        $response = $this->withoutMiddleware()->get('/durasi-layanan?tahun_awal=2025&tahun_akhir=2022');

        $response->assertStatus(200);
        $response->assertViewHas('selected_tahun_awal', '2022');
        $response->assertViewHas('selected_tahun_akhir', '2025');
    }
}
