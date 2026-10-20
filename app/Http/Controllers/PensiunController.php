<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use App\Models\Satker;

class PensiunController extends Controller
{
    /**
     * Page Utama: Menampilkan Top 5 Satker dengan jumlah pensiun terbanyak.
     * Mendukung preview cepat via Modal AJAX.
     */
    public function topPensiun()
    {
        $tahunIni = date('Y');

        // ponytail: cache top pensiun calculations (<10ms load)
        $viewData = Cache::remember('pensiun_top_summary_' . $tahunIni, 3600, function () use ($tahunIni) {
            $tahun3 = $tahunIni + 3;
            $tahun5 = $tahunIni + 5;

            $getTop5 = function ($tahun) {
                return DB::connection('mysql_eksternal')->table('tmst_pegawai as tp')
                    ->leftJoin('tref_jabatan as tj', 'tp.IdJabatan', '=', 'tj.IdNamaJabatan')
                    ->leftJoin('tmst_struktur_organisasi as tso', 'tp.IdStrukturOrganisasi', '=', 'tso.IdRefStrukturOrganisasi')
                    ->leftJoin('tmst_satker as ts', 'tso.IdSatker', '=', 'ts.IdSatker')
                    ->select(
                        'ts.IdSatker',
                        'ts.NamaSatker',
                        DB::raw('COUNT(tp.IdPegawai) as total')
                    )
                    ->whereNotIn('tp.StatusPegawai', [4, 7, 8, 10, 11, 12, 13, 999])
                    ->whereRaw('YEAR(DATE_ADD(tp.TanggalLahir, INTERVAL tj.UsiaPensiunJabatan YEAR)) = ?', [$tahun])
                    ->groupBy('ts.IdSatker', 'ts.NamaSatker')
                    ->orderBy('total', 'desc')
                    ->limit(5)
                    ->get();
            };

            // Query untuk Chart Sebaran Kelompok Jabatan (Tahun Ini)
            $statsJabatan = DB::connection('mysql_eksternal')->table('tmst_pegawai as tp')
                ->leftJoin('tref_jabatan as tj', 'tp.IdJabatan', '=', 'tj.IdNamaJabatan')
                ->leftJoin('tref_kelompok_jabatan as tkj', 'tj.IdKelompokJabatan', '=', 'tkj.IdKelompokJabatan')
                ->select('tkj.NamaKelompokJabatan as label', DB::raw('COUNT(tp.IdPegawai) as jumlah'))
                ->whereNotNull('tkj.NamaKelompokJabatan')
                ->whereNotIn('tp.StatusPegawai', [4, 7, 8, 10, 11, 12, 13, 999])
                ->whereRaw('YEAR(DATE_ADD(tp.TanggalLahir, INTERVAL tj.UsiaPensiunJabatan YEAR)) = ?', [$tahunIni])
                ->groupBy('label')->orderBy('jumlah', 'desc')->get();

            return [
                'tahun_ini' => $tahunIni,
                'tahun_3' => $tahun3,
                'tahun_5' => $tahun5,
                'top_ini' => $getTop5($tahunIni),
                'top_3' => $getTop5($tahun3),
                'top_5' => $getTop5($tahun5),
                'stats_labels' => $statsJabatan->pluck('label'),
                'stats_values' => $statsJabatan->pluck('jumlah'),
            ];
        });

        return view('pegawai.top_pensiun', $viewData);
    }

    /**
     * AJAX Method: Mengambil data rincian pegawai untuk Modal Pop-up di halaman Top 5.
     * Agar user bisa melihat detail tanpa pindah page.
     */
    public function getDetailSatker(Request $request)
    {
        $idSatker = $request->input('id');
        $tahun = $request->input('tahun');

        $data = DB::connection('mysql_eksternal')->table('tmst_pegawai as tp')
            ->leftJoin('tref_jabatan as tj', 'tp.IdJabatan', '=', 'tj.IdNamaJabatan')
            ->leftJoin('tmst_struktur_organisasi as tso', 'tp.IdStrukturOrganisasi', '=', 'tso.IdRefStrukturOrganisasi')
            ->select(
                'tp.NamaLengkap',
                'tp.NIPBaru',
                'tj.NamaJabatan',
                DB::raw("DATE_FORMAT(DATE_ADD(tp.TanggalLahir, INTERVAL tj.UsiaPensiunJabatan YEAR), '%d-%m-%Y') as TglPensiun")
            )
            ->where('tso.IdSatker', $idSatker)
            ->whereNotIn('tp.StatusPegawai', [4, 7, 8, 10, 11, 12, 13, 999])
            ->whereRaw('YEAR(DATE_ADD(tp.TanggalLahir, INTERVAL tj.UsiaPensiunJabatan YEAR)) = ?', [$tahun])
            ->orderBy('TglPensiun', 'asc')
            ->get();

        return response()->json($data);
    }

    /**
     * Page Detail: Menampilkan rincian individu (Halaman Tabel Lengkap).
     */
    public function index(Request $request)
    {
        $filterSatker = $request->filled('satker') ? $request->input('satker') : session('idSatker');
        $filterSearch = $request->input('search');
        $filterJabatan = $request->input('jabatan');
        $tahunTarget = $request->input('tahun_target', date('Y'));
        $pilihanUnitRingkas = $request->input('pilihanUnitRingkas', 2);

        $satkerData = null;
        if ($filterSatker) {
            $satkerData = Satker::where('IdSatker', $filterSatker)->first();
        }

        $listSatker = Satker::filterSatker()
            ->select('IdSatker', 'NamaSatker')
            ->orderBy('NamaSatker', 'asc')
            ->get();

        // --- QUERY DATA TABEL PEGAWAI ---
        $query = DB::connection('mysql_eksternal')->table('tmst_pegawai as tp')
            ->leftJoin('tref_jabatan as tj', 'tp.IdJabatan', '=', 'tj.IdNamaJabatan')
            ->leftJoin('tref_kelompok_jabatan as tkj', 'tj.IdKelompokJabatan', '=', 'tkj.IdKelompokJabatan')
            ->leftJoin('tmst_struktur_organisasi as tso', 'tp.IdStrukturOrganisasi', '=', 'tso.IdRefStrukturOrganisasi')
            ->leftJoin('tmst_satker as ts', 'tso.IdSatker', '=', 'ts.IdSatker')
            ->select(
                'tp.NIPBaru',
                'tp.NamaLengkap',
                'tj.NamaJabatan',
                'tp.TanggalLahir',
                'tj.UsiaPensiunJabatan',
                'ts.NamaSatker',
                DB::raw('DATE_ADD(tp.TanggalLahir, INTERVAL tj.UsiaPensiunJabatan YEAR) as TanggalPensiun')
            )
            ->whereNotIn('tp.StatusPegawai', [4, 7, 8, 10, 11, 12, 13, 999])
            ->whereRaw('YEAR(DATE_ADD(tp.TanggalLahir, INTERVAL tj.UsiaPensiunJabatan YEAR)) = ?', [$tahunTarget]);

        if ($filterJabatan) {
            $query->where('tkj.NamaKelompokJabatan', $filterJabatan);
        }

        if ($filterSearch) {
            $query->where(function ($q) use ($filterSearch) {
                $q->where('tp.NamaLengkap', 'like', "%{$filterSearch}%")
                    ->orWhere('tp.NIPBaru', 'like', "%{$filterSearch}%");
            });
        }

        if ($filterSatker && $satkerData) {
            if ($pilihanUnitRingkas == 1) {
                \App\Helpers\QueryHelper::applyWhereByTingkatPeradilan($query, $satkerData, 'ts.IdSatker', 'ts');
            } else {
                \App\Helpers\QueryHelper::applyWhereBySatker($query, $satkerData, 'ts.IdSatker');
            }
        }

        $dataPensiun = $query->orderBy('TanggalPensiun', 'asc')->paginate(20)->withQueryString();

        // --- QUERY STATISTIK (Untuk Chart di bawah tabel) ---
        $statsQuery = DB::connection('mysql_eksternal')->table('tmst_pegawai as tp')
            ->leftJoin('tref_jabatan as tj', 'tp.IdJabatan', '=', 'tj.IdNamaJabatan')
            ->leftJoin('tref_kelompok_jabatan as tkj', 'tj.IdKelompokJabatan', '=', 'tkj.IdKelompokJabatan')
            ->leftJoin('tmst_struktur_organisasi as tso', 'tp.IdStrukturOrganisasi', '=', 'tso.IdRefStrukturOrganisasi')
            ->select(
                'tkj.NamaKelompokJabatan as label',
                DB::raw('COUNT(tp.IdPegawai) as jumlah')
            )
            ->whereNotNull('tkj.NamaKelompokJabatan')
            ->whereNotIn('tp.StatusPegawai', [4, 7, 8, 10, 11, 12, 13, 999])
            ->whereRaw('YEAR(DATE_ADD(tp.TanggalLahir, INTERVAL tj.UsiaPensiunJabatan YEAR)) = ?', [$tahunTarget]);

        if ($filterSatker && $satkerData) {
            $statsQuery->leftJoin('tmst_satker as ts_stats', 'tso.IdSatker', '=', 'ts_stats.IdSatker');
            if ($pilihanUnitRingkas == 1) {
                \App\Helpers\QueryHelper::applyWhereByTingkatPeradilan($statsQuery, $satkerData, 'ts_stats.IdSatker', 'ts_stats');
            } else {
                \App\Helpers\QueryHelper::applyWhereBySatker($statsQuery, $satkerData, 'ts_stats.IdSatker');
            }
        }

        $statsData = $statsQuery->groupBy('label')->orderBy('jumlah', 'desc')->get();

        return view('pegawai.prediksi_pensiun', [
            'data_pensiun' => $dataPensiun,
            'list_satker' => $listSatker,
            'selected_satker' => $filterSatker,
            'selected_tahun' => $tahunTarget,
            'filter_search' => $filterSearch,
            'stats_labels' => $statsData->pluck('label'),
            'stats_values' => $statsData->pluck('jumlah'),
        ]);
    }

    public function exportExcel(Request $request)
    {
        $filterSatker = $request->filled('satker') ? $request->input('satker') : session('idSatker');
        $filterSearch = $request->input('search');
        $filterJabatan = $request->input('jabatan');
        $tahunTarget = $request->input('tahun_target', date('Y'));
        $pilihanUnitRingkas = $request->input('pilihanUnitRingkas', 2);

        $satkerData = null;
        if ($filterSatker) {
            $satkerData = Satker::where('IdSatker', $filterSatker)->first();
        }

        $query = DB::connection('mysql_eksternal')->table('tmst_pegawai as tp')
            ->leftJoin('tref_jabatan as tj', 'tp.IdJabatan', '=', 'tj.IdNamaJabatan')
            ->leftJoin('tref_kelompok_jabatan as tkj', 'tj.IdKelompokJabatan', '=', 'tkj.IdKelompokJabatan')
            ->leftJoin('tmst_struktur_organisasi as tso', 'tp.IdStrukturOrganisasi', '=', 'tso.IdRefStrukturOrganisasi')
            ->leftJoin('tmst_satker as ts', 'tso.IdSatker', '=', 'ts.IdSatker')
            ->select(
                'tp.NIPBaru',
                'tp.NamaLengkap',
                'tj.NamaJabatan',
                'tp.TanggalLahir',
                'tj.UsiaPensiunJabatan',
                'ts.NamaSatker',
                DB::raw('DATE_ADD(tp.TanggalLahir, INTERVAL tj.UsiaPensiunJabatan YEAR) as TanggalPensiun')
            )
            ->whereNotIn('tp.StatusPegawai', [4, 7, 8, 10, 11, 12, 13, 999])
            ->whereRaw('YEAR(DATE_ADD(tp.TanggalLahir, INTERVAL tj.UsiaPensiunJabatan YEAR)) = ?', [$tahunTarget]);

        if ($filterJabatan) {
            $query->where('tkj.NamaKelompokJabatan', $filterJabatan);
        }

        if ($filterSearch) {
            $query->where(function ($q) use ($filterSearch) {
                $q->where('tp.NamaLengkap', 'like', "%{$filterSearch}%")
                    ->orWhere('tp.NIPBaru', 'like', "%{$filterSearch}%");
            });
        }

        if ($filterSatker && $satkerData) {
            if ($pilihanUnitRingkas == 1) {
                \App\Helpers\QueryHelper::applyWhereByTingkatPeradilan($query, $satkerData, 'ts.IdSatker', 'ts');
            } else {
                \App\Helpers\QueryHelper::applyWhereBySatker($query, $satkerData, 'ts.IdSatker');
            }
        }

        $data = $query->orderBy('TanggalPensiun', 'asc')->get();

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Prediksi Pensiun');

        $headers = ['No', 'NIP Baru', 'Nama Lengkap', 'Jabatan', 'Satuan Kerja', 'Tanggal Lahir', 'TMT Pensiun', 'Usia Pensiun'];
        $sheet->fromArray([$headers], null, 'A1');

        $rows = [];
        foreach ($data as $index => $item) {
            $tglLahir = !empty($item->TanggalLahir) ? \Carbon\Carbon::parse($item->TanggalLahir)->format('d-m-Y') : '-';
            $tglPensiun = !empty($item->TanggalPensiun) ? \Carbon\Carbon::parse($item->TanggalPensiun)->format('d-m-Y') : '-';

            $rows[] = [
                $index + 1,
                (string) $item->NIPBaru,
                $item->NamaLengkap,
                $item->NamaJabatan ?? '-',
                $item->NamaSatker ?? '-',
                $tglLahir,
                $tglPensiun,
                $item->UsiaPensiunJabatan ? $item->UsiaPensiunJabatan . ' Tahun' : '-',
            ];
        }

        if (!empty($rows)) {
            $sheet->fromArray($rows, null, 'A2');
        }

        $highestRow = count($rows) + 1;
        for ($r = 2; $r <= $highestRow; $r++) {
            $sheet->getCell("B{$r}")->setValueExplicit($rows[$r - 2][1], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        }

        $sheet->getStyle('A1:H1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '047857']
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            ]
        ]);

        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $satkerLabel = $satkerData ? preg_replace('/[^a-zA-Z0-9_-]/', '_', $satkerData->NamaSatker) : 'Nasional';
        $fileName = 'Prediksi_Pensiun_' . $satkerLabel . '_' . $tahunTarget . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
