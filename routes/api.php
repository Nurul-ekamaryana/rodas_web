<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PetugasFieldController;
use App\Http\Controllers\Api\Admin\AssignmentController;
use App\Http\Controllers\Api\Admin\FieldSurveyController;
use App\Http\Controllers\Api\Admin\GisController;
use App\Http\Controllers\Api\Admin\PetugasController;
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

    Route::patch('/petugas/{petugas}/password', [PetugasController::class, 'updatePassword']);
    Route::apiResource('/petugas', PetugasController::class)->parameters(['petugas' => 'petugas']);
    Route::apiResource('/assignments', AssignmentController::class);
    Route::patch('/assignments/{assignment}/cancel', [AssignmentController::class, 'cancel']);
    Route::get('/field-surveys', [FieldSurveyController::class, 'index']);
    Route::get('/field-surveys/{fieldSurvey}', [FieldSurveyController::class, 'show']);
    Route::get('/field-surveys/{fieldSurvey}/photo', [FieldSurveyController::class, 'photo']);
});

Route::middleware(['auth:sanctum', 'petugas'])->prefix('petugas')->group(function () {
    Route::get('/roads', [GisController::class, 'roads']);
    Route::get('/assignments', [PetugasFieldController::class, 'assignments']);
    Route::get('/assignments/{assignment}', [PetugasFieldController::class, 'showAssignment']);
    Route::post('/assignments/{assignment}/start', [PetugasFieldController::class, 'start']);
    Route::post('/assignments/{assignment}/surveys', [PetugasFieldController::class, 'storeSurvey']);
    Route::post('/assignments/{assignment}/complete', [PetugasFieldController::class, 'complete']);
    Route::get('/reports', [PetugasFieldController::class, 'reports']);
    Route::delete('/reports/{fieldSurvey}', [PetugasFieldController::class, 'destroyReport']);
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