<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SSOController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->data;
        $sig = $request->sig;

        $expectedSig = hash_hmac(
            'sha256',
            $data,
            env('KEY_LARAVEL_DSS')
        );

        if (!hash_equals($expectedSig, $sig)) {
            abort(403, 'Invalid signature');
        }

        $payload = json_decode(base64_decode($data), true);

        // cek expired token (1 jam)
        if (time() - $payload['timestamp'] > 3600) {
            abort(403, 'Token expired');
        }

        $user = User::where('IdPegawai', $payload['idPegawai'])->first();

        $satkerInfo = DB::connection('mysql_eksternal')->table('tmst_pegawai as tp')
            ->leftJoin('tmst_struktur_organisasi as tso', 'tp.IdStrukturOrganisasi', '=', 'tso.IdRefStrukturOrganisasi')
            ->where('tp.IdPegawai', $payload['idPegawai'])
            ->select('tso.IdSatker')
            ->first();

        session(['idSatker' => $satkerInfo ? $satkerInfo->IdSatker : null]);

        if ($user) {
            Auth::login($user);
        } else {
            abort(403, 'User not found');
        }

        return redirect('/dashboard');
    }
}
