<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PensiunController;
use App\Http\Controllers\SSOController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes (Bisa diakses langsung tanpa login)
|--------------------------------------------------------------------------
*/

// Redirect halaman utama langsung ke Dashboard
Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::get('/sso/login', [SSOController::class, 'login']);

// Dashboard & Insights
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/performance', [DashboardController::class, 'performance'])->name('performance');
Route::get('/performance/export', [DashboardController::class, 'exportExcel'])->name('performance.export');

// Page Baru: Top 5
Route::get('/top-pensiun', [PensiunController::class, 'topPensiun'])->name('pensiun.top');

// route AJAX untuk detail pensiun per satker (dipanggil dari Modal)
Route::get('/get-pensiun-detail', [PensiunController::class, 'getDetailSatker'])->name('pensiun.ajax');

// Page Lama: Tabel Detail (Nanti di-hide dari Sidebar/Navbar)
Route::get('/prediksi-pensiun', [PensiunController::class, 'index'])->name('pensiun.index');
Route::get('/prediksi-pensiun/export', [PensiunController::class, 'exportExcel'])->name('pensiun.export');




/*
|--------------------------------------------------------------------------
| Auth Routes (Opsional / Tetap ada jika sewaktu-waktu dibutuhkan)
|--------------------------------------------------------------------------
*/
Route::get('/login', [LoginController::class, 'index'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
