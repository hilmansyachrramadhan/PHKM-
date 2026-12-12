<?php

namespace Tests\Feature;

use App\Models\AppUser;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiEndpointTest extends TestCase
{
    private array $testNips = [
        '199801012025011088',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        AppUser::whereIn('nip', $this->testNips)->delete();
    }

    protected function tearDown(): void
    {
        AppUser::whereIn('nip', $this->testNips)->delete();
        parent::tearDown();
    }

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

    public function test_superadmin_gets_all_satker_option_and_multi_marker_map_while_staff_is_scoped(): void
    {
        $superadmin = AppUser::updateOrCreate(
            ['nip' => '199001012020011001'],
            [
                'nama' => 'Superadmin SIKEP',
                'role' => 'superadmin',
                'password' => Hash::make('superadmin123'),
                'id_satker' => 1,
                'level_satker' => 1,
                'access_all' => true,
                'is_active' => true,
            ]
        );

        $staff = AppUser::updateOrCreate(
            ['nip' => '199505052022012002'],
            [
                'nama' => 'Staff Admin SIKEP',
                'role' => 'staff_admin',
                'password' => Hash::make('staffadmin123'),
                'id_satker' => 7,
                'level_satker' => 2,
                'access_all' => false,
                'is_active' => true,
            ]
        );

        $this->actingAs($superadmin, 'web')
            ->withSession(['idSatker' => 1, 'levelSatker' => 1, 'accesAll' => true])
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Semua Satuan Kerja');

        $this->actingAs($superadmin, 'web')
            ->withSession(['idSatker' => 1, 'levelSatker' => 1, 'accesAll' => true])
            ->getJson('/api/v1/filters')
            ->assertStatus(200)
            ->assertJsonPath('data.allow_all_satker', true);

        $allMarkersRes = $this->actingAs($superadmin, 'web')
            ->withSession(['idSatker' => 1, 'levelSatker' => 1, 'accesAll' => true])
            ->getJson('/api/v1/spatial/markers?satker=all')
            ->assertStatus(200);
        $this->assertGreaterThan(1, $allMarkersRes->json('total_points'));

        $singleMarkerRes = $this->actingAs($superadmin, 'web')
            ->withSession(['idSatker' => 1, 'levelSatker' => 1, 'accesAll' => true])
            ->getJson('/api/v1/spatial/markers?satker=1&pilihanUnitRingkas=2')
            ->assertStatus(200);
        $this->assertSame(1, $singleMarkerRes->json('total_points'));

        $this->actingAs($staff, 'web')
            ->withSession(['idSatker' => 7, 'levelSatker' => 2, 'accesAll' => false])
            ->getJson('/api/v1/filters')
            ->assertStatus(200)
            ->assertJsonPath('data.allow_all_satker', false)
            ->assertJsonCount(1, 'data.satkers')
            ->assertJsonPath('data.satkers.0.IdSatker', '7')
            ->assertJsonCount(1, 'data.pilihan_unit');

        $this->actingAs($staff, 'web')
            ->withSession(['idSatker' => 7, 'levelSatker' => 2, 'accesAll' => false])
            ->getJson('/api/v1/satker')
            ->assertStatus(200)
            ->assertJsonPath('total', 1);

        $staffMarkersRes = $this->actingAs($staff, 'web')
            ->withSession(['idSatker' => 7, 'levelSatker' => 2, 'accesAll' => false])
            ->getJson('/api/v1/spatial/markers?satker=all&pilihanUnitRingkas=1')
            ->assertStatus(200);
        $this->assertSame(1, $staffMarkersRes->json('total_points'));
        $this->assertSame(7, (int) $staffMarkersRes->json('data.0.IdSatker'));

        $this->actingAs($staff, 'web')
            ->withSession(['idSatker' => 7, 'levelSatker' => 2, 'accesAll' => false])
            ->getJson('/api/v1/performance?satker=all&pilihanUnitRingkas=1')
            ->assertStatus(200)
            ->assertJsonPath('filter.satker_id', 7)
            ->assertJsonPath('filter.pilihan_unit_ringkas', 2);

        // Superadmin assigned to only 1 satker (access_all = false) is also strictly scoped to 1 satker across web & API
        $singleSatkerSuperadmin = AppUser::create([
            'nip' => '199801012025011088',
            'nama' => 'Superadmin 1 Satker',
            'role' => 'superadmin',
            'password' => Hash::make('rahasia123'),
            'id_satker' => 7,
            'level_satker' => 2,
            'access_all' => false,
            'is_active' => true,
        ]);

        $this->actingAs($singleSatkerSuperadmin, 'web')
            ->withSession(['idSatker' => 7, 'levelSatker' => 2, 'accesAll' => false])
            ->getJson('/api/v1/filters')
            ->assertStatus(200)
            ->assertJsonPath('data.allow_all_satker', false)
            ->assertJsonCount(1, 'data.satkers')
            ->assertJsonPath('data.satkers.0.IdSatker', '7');

        $this->actingAs($singleSatkerSuperadmin, 'web')
            ->withSession(['idSatker' => 7, 'levelSatker' => 2, 'accesAll' => false])
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertDontSee('<option value="all"', false)
            ->assertDontSee('Beserta satker di bawahnya');

        $topPensiunRes = $this->actingAs($singleSatkerSuperadmin, 'web')
            ->withSession(['idSatker' => 7, 'levelSatker' => 2, 'accesAll' => false])
            ->getJson('/api/v1/pensiun/top')
            ->assertStatus(200);
        foreach ($topPensiunRes->json('data.top_ini') ?? [] as $item) {
            $this->assertSame(7, (int) $item['IdSatker']);
        }
    }
}
