<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PetugasFieldController;
use App\Http\Controllers\Api\Admin\AssignmentController;
use App\Http\Controllers\Api\Admin\DamageReportController;
use App\Http\Controllers\Api\Admin\FieldSurveyController;
use App\Http\Controllers\Api\Admin\GisController;
use App\Http\Controllers\Api\Admin\HandlingDocumentController;
use App\Http\Controllers\Api\Admin\PetugasController;
use App\Http\Controllers\Api\Admin\PetugasActivityController;
use App\Http\Controllers\Api\Admin\PetugasMonitoringController;
use App\Http\Controllers\Api\Admin\RoadHandlingController;
use App\Http\Controllers\Api\PetugasRoadHandlingController;
use App\Http\Controllers\Api\UserProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\GoogleAuthController;
use Illuminate\Http\Request;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
});

Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard/stats', [GisController::class, 'stats']);
    Route::get('/gis/roads', [GisController::class, 'roads']);
    Route::get('/gis/reports', [GisController::class, 'reports']);
    Route::get('/gis/reports/{damageReport}/road-candidates', [GisController::class, 'roadCandidates']);
    Route::patch('/gis/reports/{damageReport}/road', [GisController::class, 'confirmRoad']);

    Route::get('/petugas/monitoring', [PetugasMonitoringController::class, 'index']);
    Route::get('/petugas/{petugas}/activity', [PetugasActivityController::class, 'index']);
    Route::get('/petugas/{petugas}/records/{section}', [PetugasController::class, 'records']);
    Route::patch('/petugas/{petugas}/password', [PetugasController::class, 'updatePassword']);
    Route::apiResource('/petugas', PetugasController::class)->parameters(['petugas' => 'petugas']);
    Route::post('/reports', [DamageReportController::class, 'store']);
    Route::get('/reports/{damageReport}', [DamageReportController::class, 'show']);
    Route::get('/reports/{damageReport}/photo', [DamageReportController::class, 'photo']);
    Route::put('/reports/{damageReport}', [DamageReportController::class, 'update']);
    Route::patch('/reports/{damageReport}/verification', [DamageReportController::class, 'verify']);
    Route::delete('/reports/{damageReport}', [DamageReportController::class, 'destroy']);
    Route::apiResource('/assignments', AssignmentController::class);
    Route::patch('/assignments/{assignment}/cancel', [AssignmentController::class, 'cancel']);
    Route::get('/field-surveys', [FieldSurveyController::class, 'index']);
    Route::get('/field-surveys/{fieldSurvey}', [FieldSurveyController::class, 'show']);
    Route::get('/field-surveys/{fieldSurvey}/photo', [FieldSurveyController::class, 'photo']);
    Route::patch('/field-surveys/{fieldSurvey}/verification', [FieldSurveyController::class, 'verify']);
    Route::apiResource('/road-handlings', RoadHandlingController::class);
    Route::post('/road-handlings/{roadHandling}/documents', [HandlingDocumentController::class, 'store']);
    Route::get('/handling-documents/{handlingDocument}', [HandlingDocumentController::class, 'show']);
    Route::delete('/handling-documents/{handlingDocument}', [HandlingDocumentController::class, 'destroy']);
});

Route::middleware(['auth:sanctum', 'petugas'])->prefix('petugas')->group(function () {
    Route::get('/assignments', [PetugasFieldController::class, 'assignments']);
    Route::get('/assignments/{assignment}', [PetugasFieldController::class, 'showAssignment']);
    Route::post('/assignments/{assignment}/start', [PetugasFieldController::class, 'start']);
    Route::post('/assignments/{assignment}/surveys', [PetugasFieldController::class, 'storeSurvey']);
    Route::post('/assignments/{assignment}/complete', [PetugasFieldController::class, 'complete']);
    Route::get('/reports', [PetugasFieldController::class, 'reports']);
    Route::post('/reports', [PetugasFieldController::class, 'storeReport']);
    Route::apiResource('/road-handlings', PetugasRoadHandlingController::class)->only(['index', 'show']);
    Route::post('/road-handlings/{roadHandling}/documents', [HandlingDocumentController::class, 'storeForPetugas']);
    Route::get('/road-handlings/{roadHandling}/documents/{handlingDocument}', [HandlingDocumentController::class, 'showForPetugas']);
});

Route::post('/auth/google', [GoogleAuthController::class, 'mobileGoogleLogin']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/profile', function (Request $request) {
        return response()->json([
            'status' => true,
            'user' => $request->user()->loadMissing('role'),
        ]);
    });
    Route::patch('/profile', [UserProfileController::class, 'update']);
});