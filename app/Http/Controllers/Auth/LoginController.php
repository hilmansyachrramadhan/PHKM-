<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function index()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'nip' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'nip.required' => 'Nomor Induk Pegawai (NIP) wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $authenticated = Auth::attempt([
            'nip' => trim($credentials['nip']),
            'password' => $credentials['password'],
            'is_active' => true,
        ], $request->boolean('remember'));

        if ($authenticated) {
            $request->session()->regenerate();

            $user = Auth::user();
            session()->put('idSatker', $user->id_satker);
            session()->put('levelSatker', $user->level_satker);
            session()->put('accesAll', (bool) $user->access_all);

            return redirect()->intended(route('dashboard'));
        }

        return back()
            ->withInput($request->only('nip', 'remember'))
            ->with('loginError', 'NIP atau Password salah, atau akun tidak aktif.');
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        Auth::guard('sso')->logout();

        $request->session()->forget(['idSatker', 'levelSatker', 'accesAll']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
