<?php

namespace App\Services;

use App\Models\Satker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SatkerService
{
    /**
     * Mengambil ID Satker efektif milik user aktif (jika terbatas pada 1 satker).
     */
    public function effectiveSatkerId()
    {
        $sessionSatker = session('idSatker');
        if ($sessionSatker !== null && $sessionSatker !== '') {
            return $sessionSatker;
        }

        if (Auth::guard('web')->check()) {
            return Auth::guard('web')->user()->id_satker;
        }

        return null;
    }

    /**
     * Memeriksa apakah user aktif berhak mengakses seluruh satuan kerja nasional.
     */
    public function canAccessAllSatker(): bool
    {
        if (Auth::guard('web')->check()) {
            $user = Auth::guard('web')->user();

            return session()->has('accesAll')
                ? (bool) session('accesAll')
                : (bool) $user->access_all;
        }

        if ((bool) session('accesAll')) {
            return true;
        }

        if (Auth::guard('sso')->check()) {
            $idSatker = session('idSatker');
            $levelSatker = session('levelSatker');

            return $levelSatker == 1 && in_array($idSatker, [
                config('sikep.idSatkerBUA'),
                config('sikep.idSatkerBawas'),
                config('sikep.idSatkerMA'),
            ]);
        }

        return false;
    }

    /**
     * Menentukan pilihan unit (1 = beserta bawahan, 2 = hanya satker ini saja).
     */
    public function resolveUnitScope(Request $request): int
    {
        if (!$this->canAccessAllSatker() && $this->effectiveSatkerId()) {
            return 2;
        }

        return (int) $request->input('pilihanUnitRingkas', 2);
    }

    /**
     * Menyelesaikan filter satker dari request atau session secara konsisten.
     *
     * @return array{filterSatker: mixed, satkerData: ?Satker}
     */
    public function resolveSatkerFilter(Request $request): array
    {
        $canAll = $this->canAccessAllSatker();
        $effectiveSatker = $this->effectiveSatkerId();

        if (!$canAll) {
            if (!$effectiveSatker) {
                return ['filterSatker' => 'all', 'satkerData' => null];
            }

            return [
                'filterSatker' => $effectiveSatker,
                'satkerData' => $this->getSatkerById($effectiveSatker),
            ];
        }

        if ($request->has('satker')) {
            $raw = trim((string) $request->input('satker'));

            if ($raw === 'all' || $raw === '') {
                return ['filterSatker' => 'all', 'satkerData' => null];
            }

            return [
                'filterSatker' => $raw,
                'satkerData' => $this->getSatkerById($raw),
            ];
        }

        return ['filterSatker' => 'all', 'satkerData' => null];
    }

    /**
     * Mengambil daftar satuan kerja dengan filter akses.
     */
    public function getListSatker()
    {
        $list = Satker::filterSatker()
            ->select('IdSatker', 'NamaSatker')
            ->orderBy('NamaSatker', 'asc')
            ->get();

        if ($list->isEmpty() && !session('idSatker')) {
            $list = Satker::select('IdSatker', 'NamaSatker')
                ->orderBy('NamaSatker', 'asc')
                ->get();
        }

        return $list;
    }

    /**
     * Mengambil data satu Satker berdasarkan ID.
     */
    public function getSatkerById($idSatker)
    {
        if (!$idSatker || $idSatker === 'all') {
            return null;
        }

        return Satker::where('IdSatker', $idSatker)->first();
    }
}
