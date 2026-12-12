<?php

namespace App\Http\Controllers;

use App\Services\PensiunService;
use App\Services\SatkerService;
use Illuminate\Http\Request;

class PensiunController extends Controller
{
    protected PensiunService $pensiunService;
    protected SatkerService $satkerService;

    public function __construct(PensiunService $pensiunService, SatkerService $satkerService)
    {
        $this->pensiunService = $pensiunService;
        $this->satkerService = $satkerService;
    }

    /**
     * Page Utama: Menampilkan Top 5 Satker dengan jumlah pensiun terbanyak.
     */
    public function topPensiun()
    {
        $data = $this->pensiunService->getTopPensiunMultiHorizon();

        return view('pegawai.top_pensiun', $data);
    }

    /**
     * AJAX Method: Mengambil data rincian pegawai untuk Modal Pop-up di halaman Top 5.
     */
    public function getDetailSatker(Request $request)
    {
        $idSatker = $request->input('id');
        $tahun = (int) $request->input('tahun');

        $data = $this->pensiunService->getDetailSatker($idSatker, $tahun);

        return response()->json($data);
    }

    /**
     * Page Detail: Menampilkan rincian individu (Halaman Tabel Lengkap).
     */
    public function index(Request $request)
    {
        $filterSatker = $request->has('satker') ? $request->input('satker') : session('idSatker');
        $satkerData = $this->satkerService->getSatkerById($filterSatker);

        $filters = [
            'satker' => $filterSatker,
            'satkerData' => $satkerData,
            'search' => $request->input('search'),
            'jabatan' => $request->input('jabatan'),
            'tahun_target' => $request->input('tahun_target', date('Y')),
            'pilihanUnitRingkas' => (int) $request->input('pilihanUnitRingkas', 2),
        ];

        $dataPensiun = $this->pensiunService->getPrediksiPensiunPaginated($filters, 20);
        $listSatker = $this->satkerService->getListSatker();

        return view('pegawai.prediksi_pensiun', [
            'data_pensiun' => $dataPensiun,
            'list_satker' => $listSatker,
            'selected_satker' => $filterSatker,
            'selected_tahun' => $filters['tahun_target'],
            'filter_search' => $filters['search'] ?? '',
            'search_keyword' => $filters['search'] ?? '',
            'filter_jabatan' => $filters['jabatan'] ?? '',
            'total_pensiun' => $dataPensiun->total(),
            'pilihan_unit_ringkas' => $filters['pilihanUnitRingkas'],
        ]);
    }
}
