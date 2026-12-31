<?php

use App\Http\Controllers\Admin\CampaignController;
use App\Http\Controllers\Admin\CheckinController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DocumentExportController;
use App\Http\Controllers\Admin\MailSettingsController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\RegistrationController;
use App\Http\Controllers\Admin\TemplateController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PublicRegistrationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicRegistrationController::class, 'campaigns'])->name('public.home');
Route::get('/dang-ky/{campaign:slug}', [PublicRegistrationController::class, 'show'])->name('public.register');
Route::post('/dang-ky/{campaign:slug}', [PublicRegistrationController::class, 'store'])->middleware('throttle:public-register')->name('public.register.store');
Route::get('/tra-cuu', [PublicRegistrationController::class, 'lookup'])->middleware('throttle:public-lookup')->name('public.lookup');
Route::get('/xac-nhan/{regCode}', [PublicRegistrationController::class, 'confirmation'])->name('public.confirmation');
Route::get('/phieu-xac-nhan/{regCode}/pdf', [PublicRegistrationController::class, 'individualPdf'])->name('public.individual.pdf');
Route::get('/ma-qr/{regCode}.svg', [PublicRegistrationController::class, 'qr'])->name('public.qr');

$adminLoginPath = config('app.admin_login_path', 'cong-quan-tri-79');
Route::get('/'.$adminLoginPath, [AuthController::class, 'showLogin'])->name('login');
Route::post('/'.$adminLoginPath, [AuthController::class, 'login'])->middleware('throttle:login')->name('login.post');
Route::post('/dang-xuat', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/campaigns/{campaign}/report', [DashboardController::class, 'campaignReport'])->name('campaigns.report');
    Route::get('/campaigns/{campaign}/checkin', [CheckinController::class, 'index'])->name('campaigns.checkin');
    Route::post('/campaigns/{campaign}/checkin', [CheckinController::class, 'store'])->name('campaigns.checkin.store');
    Route::delete('/registrations/{registration}/checkin', [CheckinController::class, 'destroy'])->name('registrations.checkin.destroy');

    Route::get('/campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
    Route::post('/campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
    Route::patch('/campaigns/{campaign}', [CampaignController::class, 'update'])->name('campaigns.update');
    Route::delete('/campaigns/{campaign}', [CampaignController::class, 'destroy'])->name('campaigns.destroy');
    Route::get('/campaigns/{campaign}/qr.svg', [CampaignController::class, 'qr'])->name('campaigns.qr');
    Route::post('/campaigns/{campaign}/duplicate', [CampaignController::class, 'duplicate'])->name('campaigns.duplicate');
    Route::get('/campaigns-trash', [CampaignController::class, 'trash'])->name('campaigns.trash');
    Route::post('/campaigns/{id}/restore', [CampaignController::class, 'restore'])->name('campaigns.restore');

    Route::get('/campaigns/{campaign}/registrations', [RegistrationController::class, 'index'])->name('campaigns.registrations');
    Route::post('/campaigns/{campaign}/registrations', [RegistrationController::class, 'store'])->name('campaigns.registrations.store');
    Route::post('/campaigns/{campaign}/registrations/bulk', [RegistrationController::class, 'bulk'])->name('campaigns.registrations.bulk');
    Route::get('/campaigns/{campaign}/registrations/import-template', [RegistrationController::class, 'importTemplate'])->name('campaigns.registrations.import-template');
    Route::post('/campaigns/{campaign}/registrations/import', [RegistrationController::class, 'import'])->name('campaigns.registrations.import');
    Route::post('/campaigns/{campaign}/registrations/remind', [RegistrationController::class, 'remind'])->name('campaigns.registrations.remind');
    Route::get('/registrations/{registration}', [RegistrationController::class, 'show'])->name('registrations.show');
    Route::patch('/registrations/{registration}', [RegistrationController::class, 'update'])->name('registrations.update');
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

    Route::get('/mail-settings', [MailSettingsController::class, 'edit'])->name('mail-settings.edit');
    Route::patch('/mail-settings', [MailSettingsController::class, 'update'])->name('mail-settings.update');
    Route::post('/mail-settings/test', [MailSettingsController::class, 'sendTest'])->name('mail-settings.test');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::middleware('super_admin')->group(function () {
        Route::delete('/campaigns/{id}/force', [CampaignController::class, 'forceDestroy'])->name('campaigns.force-destroy');
        Route::delete('/registrations/{id}/force', [RegistrationController::class, 'forceDestroy'])->name('registrations.force-destroy');

        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});
