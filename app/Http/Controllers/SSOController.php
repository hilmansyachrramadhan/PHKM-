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


        if ($user) {
            Auth::guard('sso')->login($user, true);

            $request->session()->regenerate();

            session()->put('idSatker', $payload['idSatker'] ?? null);
            session()->put('levelSatker', $payload['levelSatker'] ?? null);
            session()->put('accesAll', $payload['accesAll'] ?? null);

            session()->save();
        } else {
            abort(403, 'User not found');
        }

        return redirect('/dashboard');
    }
}
