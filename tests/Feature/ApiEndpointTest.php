<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiEndpointTest extends TestCase
{
    /**
     * Uji endpoint Profiling API mengembalikan respon JSON 200 OK.
     */
    public function test_profiling_api_returns_success(): void
    {
        $response = $this->getJson('/api/v1/profiling');

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success');
    }

    /**
     * Uji endpoint Spasial Markers API mengembalikan data titik peta.
     */
    public function test_spatial_markers_api_returns_success(): void
    {
        $response = $this->getJson('/api/v1/spatial/markers');

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success');
    }

    /**
     * Uji endpoint Top Pensiun API mengembalikan proyeksi multi-horizon.
     */
    public function test_pensiun_top_api_returns_success(): void
    {
        $response = $this->getJson('/api/v1/pensiun/top');

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success');
    }

    /**
     * Uji endpoint Satker Directory API mengembalikan daftar satuan kerja.
     */
    public function test_satker_api_returns_success(): void
    {
        $response = $this->getJson('/api/v1/satker');

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success');
    }

    public function test_filters_and_satker_all_api_return_success(): void
    {
        $this->getJson('/api/v1/filters')
            ->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure([
                'status',
                'data' => ['satkers', 'pilihan_unit', 'tahun_skp'],
            ]);

        $this->getJson('/api/v1/satker?scope=all')
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');
    }

    public function test_performance_and_pensiun_list_api_return_success(): void
    {
        $this->getJson('/api/v1/performance')
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->getJson('/api/v1/pensiun/list')
            ->assertStatus(200)
            ->assertJsonPath('status', 'success');
    }
}
