<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PublicRegistrationController;
use App\Http\Controllers\Admin\CampaignController;
use App\Http\Controllers\Admin\RegistrationController;
use App\Http\Controllers\Admin\TemplateController;
use App\Http\Controllers\Admin\DocumentExportController;

Route::get('/', [PublicRegistrationController::class, 'campaigns'])->name('public.home');
Route::get('/dang-ky/{campaign:slug}', [PublicRegistrationController::class, 'show'])->name('public.register');
Route::post('/dang-ky/{campaign:slug}', [PublicRegistrationController::class, 'store'])->name('public.register.store');
Route::get('/tra-cuu', [PublicRegistrationController::class, 'lookup'])->name('public.lookup');
Route::get('/xac-nhan/{regCode}', [PublicRegistrationController::class, 'confirmation'])->name('public.confirmation');
Route::get('/phieu-xac-nhan/{regCode}/pdf', [PublicRegistrationController::class, 'individualPdf'])->name('public.individual.pdf');
Route::get('/ma-qr/{regCode}.svg', [PublicRegistrationController::class, 'qr'])->name('public.qr');

Route::get('/dang-nhap', [AuthController::class, 'showLogin'])->name('login');
Route::post('/dang-nhap', [AuthController::class, 'login'])->name('login.post');
Route::post('/dang-xuat', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
    Route::post('/campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
    Route::patch('/campaigns/{campaign}', [CampaignController::class, 'update'])->name('campaigns.update');
    Route::delete('/campaigns/{campaign}', [CampaignController::class, 'destroy'])->name('campaigns.destroy');
    Route::get('/campaigns-trash', [CampaignController::class, 'trash'])->name('campaigns.trash');
    Route::post('/campaigns/{id}/restore', [CampaignController::class, 'restore'])->name('campaigns.restore');

    Route::get('/campaigns/{campaign}/registrations', [RegistrationController::class, 'index'])->name('campaigns.registrations');
    Route::patch('/registrations/{registration}/status', [RegistrationController::class, 'status'])->name('registrations.status');
    Route::delete('/registrations/{registration}', [RegistrationController::class, 'destroy'])->name('registrations.destroy');
    Route::post('/registrations/{id}/restore', [RegistrationController::class, 'restore'])->name('registrations.restore');

    Route::get('/templates', [TemplateController::class, 'index'])->name('templates.index');
    Route::post('/templates', [TemplateController::class, 'store'])->name('templates.store');
    Route::patch('/templates/{template}', [TemplateController::class, 'update'])->name('templates.update');
    Route::delete('/templates/{template}', [TemplateController::class, 'destroy'])->name('templates.destroy');

    Route::get('/campaigns/{campaign}/preview/{template}', [DocumentExportController::class, 'preview'])->name('campaigns.preview');
    Route::get('/campaigns/{campaign}/export/pdf', [DocumentExportController::class, 'pdf'])->name('campaigns.export.pdf');
    Route::get('/campaigns/{campaign}/export/docx', [DocumentExportController::class, 'docx'])->name('campaigns.export.docx');
    Route::get('/campaigns/{campaign}/export/xlsx', [DocumentExportController::class, 'xlsx'])->name('campaigns.export.xlsx');
    Route::get('/export-logs', [DocumentExportController::class, 'logs'])->name('export-logs');
});
