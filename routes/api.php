<?php

use App\Http\Controllers\Api\DashboardApiController;
use App\Http\Controllers\Api\PegawaiApiController;
use App\Http\Controllers\Api\PensiunApiController;
use App\Http\Controllers\Api\PerformanceApiController;
use App\Http\Controllers\Api\SatkerApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (RESTful API v1)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // 1. Employee Profiling & Demographics
    Route::get('/profiling', [DashboardApiController::class, 'profiling'])->name('api.v1.profiling');

    // 2. Spatial & Geographic Data
    Route::get('/spatial/markers', [DashboardApiController::class, 'spatialMarkers'])->name('api.v1.spatial.markers');
    Route::get('/spatial/islands', [DashboardApiController::class, 'spatialIslands'])->name('api.v1.spatial.islands');
    Route::get('/spatial/offices', [DashboardApiController::class, 'spatialOffices'])->name('api.v1.spatial.offices');

    // 3. Pensiun Engine (Multi-Horizon Projections & Details)
    Route::get('/pensiun/top', [PensiunApiController::class, 'top'])->name('api.v1.pensiun.top');
    Route::get('/pensiun/detail', [PensiunApiController::class, 'detail'])->name('api.v1.pensiun.detail');
    Route::get('/pensiun/list', [PensiunApiController::class, 'list'])->name('api.v1.pensiun.list');

    // 4. Performance SKP 4-Tahun Engine
    Route::get('/performance', [PerformanceApiController::class, 'index'])->name('api.v1.performance');

    // 5. Reference / Satker Directory
    Route::get('/satker', [SatkerApiController::class, 'index'])->name('api.v1.satker.index');

    // 6. Pegawai Resource CRUD
    Route::apiResource('pegawai', PegawaiApiController::class);
});
