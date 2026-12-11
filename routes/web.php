<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Api\Admin\FieldSurveyController;
use App\Http\Controllers\Web\AdminAuthController;
use App\Http\Controllers\Web\AdminPageController;
use App\Http\Controllers\Web\LandingPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', LandingPageController::class)->name('home');

// Login & Logout Admin Web RODAS
Route::get('/admin/login', [AdminAuthController::class, 'showLoginForm'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->name('admin.login.post');

// Google SSO Web
Route::get('/auth/google', [GoogleAuthController::class, 'redirectToGoogle'])->name('google.login');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'handleGoogleCallback'])->name('google.callback');

Route::middleware(['auth'])->group(function () {
    Route::get('/admin/lengkapi-akun', [GoogleAuthController::class, 'showSetupForm'])->name('account.setup.form');
    Route::post('/admin/lengkapi-akun', [GoogleAuthController::class, 'saveSetup'])->name('account.setup.save');

    Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');
});

Route::middleware(['auth', 'admin.web'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminPageController::class, 'dashboard'])->name('dashboard');
    Route::get('/petugas', [AdminPageController::class, 'module'])->defaults('module', 'petugas')->name('petugas');
    Route::get('/assignments', [AdminPageController::class, 'module'])->defaults('module', 'assignments')->name('assignments');
    Route::get('/survey-results', [AdminPageController::class, 'module'])->defaults('module', 'surveys')->name('survey-results');
    Route::get('/survey-results/export', [FieldSurveyController::class, 'export'])->name('survey-results.export');
    Route::get('/profile', [AdminPageController::class, 'profile'])->name('profile');
});