<?php

namespace App\Services;

use App\Models\Satker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Builds grounded system instructions and factual SIKEP context for GovBOT
 * while enforcing the active user's Satker data scope.
 */
class GovBotContextService
{
    public function __construct(
        protected SatkerService $satkerService,
        protected ProfilingService $profilingService,
        protected SpatialService $spatialService,
        protected SkpService $skpService,
        protected PensiunService $pensiunService,
        protected LayananDurationService $layananDurationService,
    ) {
    }

    /**
     * Build the Gemini/OpenAI system instruction with live SIKEP facts for the question.
     */
    public function buildSystemInstruction(Request $request, string $message): string
    {
        $resolved = $this->satkerService->resolveSatkerFilter($request);
        $filterSatker = $resolved['filterSatker'];
        $satkerData = $resolved['satkerData'];
        $canAll = $this->satkerService->canAccessAllSatker();
        $unitScope = $this->satkerService->resolveUnitScope($request);

        $scopeLabel = ($canAll && $filterSatker === 'all')
            ? 'Semua Satuan Kerja (Nasional)'
            : ($satkerData?->NamaSatker ? "{$satkerData->NamaSatker} (IdSatker: {$filterSatker})" : "Satker {$filterSatker}");

        $context = [
            'scope_akses_user' => $scopeLabel,
            'dapat_akses_nasional' => $canAll,
            'ringkasan_cepat' => $this->buildQuickSummary($filterSatker, $satkerData, $unitScope, $canAll),
        ];

        $q = mb_strtolower($message);

        if ($this->matchesAny($q, ['pegawai', 'karyawan', 'employee', 'jumlah', 'total', 'profil', 'demograf', 'gender', 'kelamin', 'usia', 'umur', 'generasi', 'pendidikan', 'golongan', 'pangkat', 'teknis', 'masa kerja', 'status', 'pns', 'pppk', 'tni', 'polri', 'nik', 'hobi', 'overview', 'ringkasan', 'statistik', 'statistics'])) {
            $context['profiling_kepegawaian'] = $this->formatProfiling(
                $this->profilingService->getProfilingData($filterSatker, $satkerData, $unitScope),
                $canAll
            );
        }

        if ($this->matchesAny($q, ['pulau', 'spasial', 'spatial', 'wilayah', 'lokasi', 'pusat', 'kanwil', 'kantor', 'peta', 'gis', 'sebaran', 'satker', 'unit kerja', 'overview'])) {
            $context['sebaran_spasial'] = [
                'per_pulau' => $this->spatialService->getSebaranPulau($filterSatker, $satkerData, $unitScope)->toArray(),
                'pusat_vs_kantor' => $this->spatialService->getSebaranPusatKantor($filterSatker, $satkerData, $unitScope)->toArray(),
            ];
        }

        if ($this->matchesAny($q, ['skp', 'kinerja', 'performance', 'predikat', 'rating', 'evaluasi', 'evaluation', 'overview'])) {
            $context['kinerja_skp'] = $this->skpService->getPerformanceMetrics($filterSatker, $satkerData, null, $unitScope);
        }

        if ($this->matchesAny($q, ['pensiun', 'retire', 'retirement', 'tmt', 'eligibility', 'usia pensiun', 'overview'])) {
            $context['proyeksi_pensiun'] = $this->pensiunService->getTopPensiunMultiHorizon($filterSatker, $satkerData, $unitScope);
        }

        if ($this->matchesAny($q, ['durasi', 'layanan', 'sla', 'spmt', 'spmj', 'pelantikan', 'administrasi', 'overview'])) {
            $layanan = $this->layananDurationService->getDurationInsights($filterSatker, $satkerData, null, null, $unitScope);
            $context['durasi_layanan'] = [
                'summary' => $layanan['summary'],
                'yearly_trend' => $layanan['yearly_trend'],
                'available_years' => $layanan['available_years'],
            ];
        }

        $jsonContext = json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return implode("\n\n", [
            'Kamu adalah GovBOT, asisten AI resmi untuk aplikasi analitik kepegawaian SIKEP pada Mahkamah Agung.',
            "ATURAN WAJIB:\n"
            . "1. Jawab HANYA pertanyaan yang berkaitan dengan data kepegawaian SIKEP atau panduan menu aplikasi.\n"
            . "2. TOLAK dengan sopan pertanyaan umum atau di luar konteks kepegawaian dan aplikasi (misalnya berita umum, hiburan, resep, coding umum, pengetahuan umum).\n"
            . "3. Gunakan HANYA angka dan fakta dari DATA AKTUAL SIKEP di bawah ini sesuai scope akses pengguna. Jangan pernah mengatakan kamu tidak memiliki akses ke database, dan jangan pernah mengarang angka yang tidak ada di data.\n"
            . "4. Jelaskan perbedaan angka dengan jelas bila relevan menggunakan bahasa alami (misalnya jumlah pegawai berstatus aktif dibandingkan total seluruh catatan data pegawai di sistem).\n"
            . "5. Gunakan HANYA teks biasa (plain text). Dilarang keras memakai format Markdown atau simbol seperti **, *, `, #, atau menuliskan path URL/route internal maupun nama tabel/kolom teknis database.\n"
            . "6. Gunakan bahasa yang sama dengan pertanyaan pengguna (Indonesia atau Inggris) secara ringkas, rapi, profesional, dan mudah dipahami.",
            "FITUR MENU APLIKASI:\n"
            . "- Menu Dashboard Utama: Profiling demografi pegawai (aktif, teknis dan non-teknis, generasi, umur, jenis pegawai PNS/PPPK/TNI/POLRI, golongan, pendidikan, masa kerja, audit kelengkapan data) serta peta sebaran wilayah per pulau dan lokasi.\n"
            . "- Menu Kinerja SKP: Evaluasi kinerja SKP 4 tahun (2022 sampai 2025) mencakup total riwayat, jumlah pegawai unik, predikat kinerja, rating hasil kerja, dan rating perilaku kerja.\n"
            . "- Menu Durasi Layanan: Analisis durasi administrasi layanan kepegawaian (SK ke Pelantikan, SPMT, SPMJ, dan TMT) serta kepatuhan SLA.\n"
            . "- Menu Proyeksi Pensiun: Daftar 5 satuan kerja dengan proyeksi pensiun terbanyak pada tahun berjalan, 3 tahun ke depan, dan 5 tahun ke depan beserta rincian pegawai.\n"
            . "- Menu Manajemen User (khusus Superadmin): Pengelolaan akun pengguna dan pembatasan akses per Satuan Kerja.",
            "DATA AKTUAL SIKEP (SUMBER KEBENARAN BACKEND):\n" . $jsonContext,
        ]);
    }

    /**
     * Strip accidental Markdown formatting so UI receives clean plain text.
     */
    public function sanitizeReply(string $reply): string
    {
        $clean = str_replace(["\r\n", "\r"], "\n", $reply);
        $clean = preg_replace('/```[a-zA-Z0-9_-]*\n?/', '', $clean) ?? $clean;
        $clean = str_replace('`', '', $clean);
        $clean = preg_replace('/\*\*(.+?)\*\*/s', '$1', $clean) ?? $clean;
        $clean = preg_replace('/__(.+?)__/s', '$1', $clean) ?? $clean;
        $clean = preg_replace('/(?<!\w)\*([^\n*]+?)\*(?!\w)/', '$1', $clean) ?? $clean;
        $clean = preg_replace('/^[ \t]*#{1,6}[ \t]+/m', '', $clean) ?? $clean;
        $clean = preg_replace('/^[ \t]*[\*\•][ \t]+/m', '- ', $clean) ?? $clean;

        return trim($clean);
    }

    /**
     * Gather fast baseline counts bounded to the user's satker scope.
     */
    protected function buildQuickSummary(mixed $filterSatker, ?Satker $satkerData, int $unitScope, bool $canAll): array
    {
        $summary = [
            'total_pegawai_aktif_scope' => $this->profilingService->getBaseQuery($filterSatker, $satkerData, $unitScope)->count(),
        ];

        if ($canAll) {
            $summary['total_semua_rekam_tmst_pegawai'] = DB::connection('mysql_eksternal')->table('tmst_pegawai')->count();
            $summary['total_satuan_kerja'] = DB::connection('mysql_eksternal')->table('tmst_satker')->count();
        }

        return $summary;
    }

    /**
     * Format profiling output and strip national-level totals when the user is satker-restricted.
     */
    protected function formatProfiling(array $data, bool $canAll): array
    {
        if (!$canAll) {
            unset($data['total_nasional']);
        }

        return $data;
    }

    /**
     * Check if the normalized user prompt contains any domain keyword.
     */
    protected function matchesAny(string $text, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if (str_contains($text, $keyword)) {
                return true;
            }
        }

        return false;
    }
}
