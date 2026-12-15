<?php

namespace Tests\Feature;

use App\Models\AppUser;
use App\Models\Satker;
use App\Services\GovBotContextService;
use App\Services\LayananDurationService;
use App\Services\PensiunService;
use App\Services\ProfilingService;
use App\Services\SatkerService;
use App\Services\SkpService;
use App\Services\SpatialService;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    protected function makeTestUser(bool $accessAll = true, ?int $idSatker = null): AppUser
    {
        $user = new AppUser([
            'nip' => '199001012020011001',
            'nama' => 'Penguji GovBOT',
            'role' => $accessAll ? 'superadmin' : 'staff_admin',
            'id_satker' => $idSatker,
            'level_satker' => $accessAll ? 1 : 2,
            'access_all' => $accessAll,
            'is_active' => true,
        ]);
        $user->id = 1;

        return $user;
    }

    protected function mockGovBotContext(string $instruction = 'DATA SIKEP MOCK'): void
    {
        $mock = Mockery::mock(GovBotContextService::class)->makePartial();
        $mock->shouldReceive('buildSystemInstruction')
            ->andReturn($instruction);
        $this->app->instance(GovBotContextService::class, $mock);
    }

    public function test_guest_cannot_access_chatbot_endpoint(): void
    {
        $this->postJson('/chatbot/send', ['message' => 'Halo'])
            ->assertStatus(401);
    }

    public function test_authenticated_user_must_provide_valid_message(): void
    {
        $this->actingAs($this->makeTestUser(), 'web')
            ->postJson('/chatbot/send', ['message' => ''])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['message']);
    }

    public function test_authenticated_user_receives_ai_reply_from_responses_api(): void
    {
        $this->mockGovBotContext('KONTEKS SIKEP OPENAI');

        config([
            'services.ai.provider' => 'openai',
            'services.openai.api_key' => 'sk-test-fake-key',
            'services.openai.model' => 'gpt-6.2-sol',
            'services.openai.endpoint' => 'https://api.openai.com/v1/responses',
        ]);

        Http::fake([
            'https://api.openai.com/v1/responses' => Http::response([
                'id' => 'resp_123',
                'output' => [
                    [
                        'type' => 'message',
                        'content' => [
                            [
                                'type' => 'output_text',
                                'text' => 'Halo, ada yang bisa dibantu?',
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($this->makeTestUser(), 'web')
            ->postJson('/chatbot/send', ['message' => 'Halo AI']);

        $response->assertOk()
            ->assertJson([
                'status' => 'success',
                'reply' => 'Halo, ada yang bisa dibantu?',
            ]);

        Http::assertSent(function (HttpClientRequest $request) {
            return $request->url() === 'https://api.openai.com/v1/responses'
                && $request->hasHeader('Authorization', 'Bearer sk-test-fake-key')
                && $request['model'] === 'gpt-6.2-sol'
                && $request['instructions'] === 'KONTEKS SIKEP OPENAI'
                && $request['input'] === 'Halo AI';
        });
    }

    public function test_upstream_failure_returns_safe_error_without_leaking_secrets(): void
    {
        $this->mockGovBotContext('KONTEKS SIKEP');

        config([
            'services.ai.provider' => 'openai',
            'services.openai.api_key' => 'sk-test-secret-do-not-leak',
            'services.openai.model' => 'gpt-6.2-sol',
            'services.openai.endpoint' => 'https://api.openai.com/v1/responses',
        ]);

        Http::fake([
            'https://api.openai.com/v1/responses' => Http::response([
                'error' => ['message' => 'Upstream failure with sensitive details'],
            ], 500),
        ]);

        $response = $this->actingAs($this->makeTestUser(), 'web')
            ->postJson('/chatbot/send', ['message' => 'Tes error']);

        $response->assertStatus(502)
            ->assertJson([
                'status' => 'error',
                'message' => 'Layanan AI sedang tidak tersedia. Silakan coba lagi nanti.',
            ]);

        $this->assertStringNotContainsString('sk-test-secret-do-not-leak', $response->getContent());
        $this->assertStringNotContainsString('Upstream failure', $response->getContent());
    }

    public function test_authenticated_user_receives_ai_reply_from_gemini_api_with_sikep_system_instruction(): void
    {
        $this->mockGovBotContext('DATA AKTUAL SIKEP: total_aktif=58000');

        config([
            'services.ai.provider' => 'gemini',
            'services.gemini.api_key' => 'gem-test-fake-key',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
            'services.gemini.endpoint' => 'https://generativelanguage.googleapis.com/v1beta',
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => 'Jumlah pegawai aktif saat ini adalah 58.000 orang.'],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->actingAs($this->makeTestUser(), 'web')
            ->postJson('/chatbot/send', ['message' => 'Berapa jumlah pegawai aktif?']);

        $response->assertOk()
            ->assertJson([
                'status' => 'success',
                'reply' => 'Jumlah pegawai aktif saat ini adalah 58.000 orang.',
            ]);

        Http::assertSent(function (HttpClientRequest $request) {
            return $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent'
                && $request->hasHeader('x-goog-api-key', 'gem-test-fake-key')
                && ($request['system_instruction']['parts'][0]['text'] ?? null) === 'DATA AKTUAL SIKEP: total_aktif=58000'
                && ($request['contents'][0]['parts'][0]['text'] ?? null) === 'Berapa jumlah pegawai aktif?';
        });
    }

    public function test_gemini_upstream_failure_returns_safe_error_without_leaking_secrets(): void
    {
        $this->mockGovBotContext('KONTEKS SIKEP');

        config([
            'services.ai.provider' => 'gemini',
            'services.gemini.api_key' => 'gem-secret-do-not-leak',
            'services.gemini.model' => 'gemini-3.5-flash-lite',
            'services.gemini.endpoint' => 'https://generativelanguage.googleapis.com/v1beta',
        ]);

        Http::fake([
            'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response([
                'error' => ['message' => 'Gemini internal error details'],
            ], 500),
        ]);

        $response = $this->actingAs($this->makeTestUser(), 'web')
            ->postJson('/chatbot/send', ['message' => 'Tes error gemini']);

        $response->assertStatus(502)
            ->assertJson([
                'status' => 'error',
                'message' => 'Layanan AI sedang tidak tersedia. Silakan coba lagi nanti.',
            ]);

        $this->assertStringNotContainsString('gem-secret-do-not-leak', $response->getContent());
        $this->assertStringNotContainsString('Gemini internal error', $response->getContent());
    }

    public function test_govbot_blade_component_renders_rebranded_ui_and_provider_status(): void
    {
        config([
            'services.ai.provider' => 'gemini',
            'services.gemini.api_key' => 'gem-test-fake-key',
        ]);
        $onlineView = view('components.govbot')->render();

        $this->assertStringContainsString('id="govbot-trigger"', $onlineView);
        $this->assertStringContainsString('id="govbot-panel"', $onlineView);
        $this->assertStringContainsString("Hello! I'm GovBOT", $onlineView);
        $this->assertStringContainsString('Ask GovBOT anything...', $onlineView);
        $this->assertStringContainsString('>GovBOT<', $onlineView);
        $this->assertStringContainsString('>Online<', $onlineView);
        $this->assertStringNotContainsString('GenBOT', $onlineView);
        $this->assertStringNotContainsString('gem-test-fake-key', $onlineView);

        config(['services.gemini.api_key' => '']);
        $offlineView = view('components.govbot')->render();
        $this->assertStringContainsString('>Offline<', $offlineView);
    }

    public function test_govbot_context_service_enforces_satker_scope_for_restricted_user(): void
    {
        $satker = new Satker();
        $satker->IdSatker = 7;
        $satker->NamaSatker = 'Pengadilan Tinggi Contoh';

        $satkerService = Mockery::mock(SatkerService::class);
        $satkerService->shouldReceive('resolveSatkerFilter')->once()->andReturn([
            'filterSatker' => 7,
            'satkerData' => $satker,
        ]);
        $satkerService->shouldReceive('canAccessAllSatker')->once()->andReturn(false);
        $satkerService->shouldReceive('resolveUnitScope')->once()->andReturn(2);

        $baseQueryMock = Mockery::mock();
        $baseQueryMock->shouldReceive('count')->once()->andReturn(42);

        $profilingService = Mockery::mock(ProfilingService::class);
        $profilingService->shouldReceive('getBaseQuery')->once()->with(7, $satker, 2)->andReturn($baseQueryMock);
        $profilingService->shouldReceive('getProfilingData')->once()->with(7, $satker, 2)->andReturn([
            'total_nasional' => 99999,
            'card_atas' => ['total_aktif' => 42],
        ]);

        $service = new GovBotContextService(
            $satkerService,
            $profilingService,
            Mockery::mock(SpatialService::class),
            Mockery::mock(SkpService::class),
            Mockery::mock(PensiunService::class),
            Mockery::mock(LayananDurationService::class),
        );

        $instruction = $service->buildSystemInstruction(Request::create('/chatbot/send', 'POST'), 'Berapa jumlah pegawai aktif?');

        $this->assertStringContainsString('Pengadilan Tinggi Contoh', $instruction);
        $this->assertStringContainsString('"total_aktif":42', $instruction);
        $this->assertStringNotContainsString('99999', $instruction);
        $this->assertStringNotContainsString('/top-pensiun', $instruction);
        $this->assertStringNotContainsString('/dashboard', $instruction);
        $this->assertSame(
            "Halo GovBOT\n- Jumlah pegawai: 44.949",
            $service->sanitizeReply("### Halo **GovBOT**\n* Jumlah pegawai: `44.949`")
        );
    }
}
