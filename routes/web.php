<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PegawaiController;
use App\Http\Controllers\PensiunController;
use App\Http\Controllers\SSOController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Redirect halaman utama ke Dashboard (diarahkan ke /login jika belum login)
Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::get('/sso/login', [SSOController::class, 'login'])->name('sso.login');

// Auth Routes (Guest Only)
Route::middleware('guest:web,sso')->group(function () {
    Route::get('/login', [LoginController::class, 'index'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

// Protected Routes (Wajib Login via app_users atau SSO)
Route::middleware('auth:web,sso')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Dashboard & Insights
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/performance', [DashboardController::class, 'performance'])->name('performance');
    Route::get('/durasi-layanan', [DashboardController::class, 'durasiLayanan'])->name('durasi.layanan');

    // Page Baru: Top 5
    Route::get('/top-pensiun', [PensiunController::class, 'topPensiun'])->name('pensiun.top');

    // route AJAX untuk detail pensiun per satker (dipanggil dari Modal)
    Route::get('/get-pensiun-detail', [PensiunController::class, 'getDetailSatker'])->name('pensiun.ajax');

    // Page Lama: Tabel Detail (Nanti di-hide dari Sidebar/Navbar)
    Route::get('/prediksi-pensiun', [PensiunController::class, 'index'])->name('pensiun.index');

    // Chatbot OpenAI
    Route::post('/chatbot/send', [ChatbotController::class, 'send'])
        ->middleware('throttle:20,1')
        ->name('chatbot.send');

    // Manajemen Pegawai
    Route::prefix('pegawai')->group(function () {
        Route::get('/', [PegawaiController::class, 'index'])->name('pegawai.index');
        Route::get('/tambah', [PegawaiController::class, 'create'])->name('pegawai.create');
        Route::post('/simpan', [PegawaiController::class, 'store'])->name('pegawai.store');
        Route::get('/edit/{id}', [PegawaiController::class, 'edit'])->name('pegawai.edit');
        Route::put('/update/{id}', [PegawaiController::class, 'update'])->name('pegawai.update');
    });

    // Manajemen User (Khusus Superadmin)
    Route::middleware('superadmin')->prefix('users')->name('users.')->group(function () {
        Route::get('/', [UserManagementController::class, 'index'])->name('index');
        Route::get('/tambah', [UserManagementController::class, 'create'])->name('create');
        Route::post('/', [UserManagementController::class, 'store'])->name('store');
        Route::get('/{user}/edit', [UserManagementController::class, 'edit'])->name('edit');
        Route::put('/{user}', [UserManagementController::class, 'update'])->name('update');
        Route::patch('/{user}/toggle-status', [UserManagementController::class, 'toggleStatus'])->name('toggle-status');
        Route::delete('/{user}', [UserManagementController::class, 'destroy'])->name('destroy');
    });
});
