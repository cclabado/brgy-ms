<?php

use App\Livewire\Blotters;
use App\Livewire\BusinessPermits;
use App\Livewire\Certificates;
use App\Livewire\Clearances;
use App\Livewire\Complaints;
use App\Livewire\Dashboard;
use App\Livewire\HealthRecords;
use App\Livewire\Households;
use App\Livewire\IncidentReports;
use App\Livewire\Login;
use App\Livewire\Officials;
use App\Livewire\Residents;
use App\Livewire\Treasury;
use App\Livewire\AuditLog;
use App\Livewire\AccessControl;
use App\Livewire\DropdownLibraries;
use App\Livewire\Profile;
use App\Livewire\Analytics;
use App\Livewire\AiInsights;
use App\Livewire\Forecasting;
use App\Livewire\AiSettings;
use App\Http\Controllers\CertificateDocumentController;
use App\Http\Controllers\BusinessPermitDocumentController;
use App\Http\Controllers\AnalyticsReportController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->get('/login', Login::class)->name('login');
Route::post('/logout', function () { auth()->logout(); request()->session()->invalidate(); request()->session()->regenerateToken(); return redirect()->route('login'); })->middleware('auth')->name('logout');

Route::get('/verify/{certificate:verification_token}', [CertificateDocumentController::class, 'verify'])->name('certificates.verify');
Route::get('/verify-business-permit/{permit:verification_token}', [BusinessPermitDocumentController::class, 'verify'])->name('business-permits.verify');

Route::middleware('auth')->group(function () {
    Route::get('/profile', Profile::class)->name('profile');
    Route::get('/', Dashboard::class)->middleware('permission:dashboard.view')->name('dashboard');
    Route::get('/residents', Residents::class)->middleware('permission:residents.view')->name('residents');
    Route::get('/households', Households::class)->middleware('permission:households.view')->name('households');
    Route::get('/officials', Officials::class)->middleware('permission:officials.view')->name('officials');
    Route::get('/blotters', Blotters::class)->middleware('permission:blotters.view')->name('blotters');
    Route::get('/incident-reports', IncidentReports::class)->middleware('permission:incidents.view')->name('incidents');
    Route::get('/complaints', Complaints::class)->middleware('permission:complaints.view')->name('complaints');
    Route::get('/certificates', Certificates::class)->middleware('permission:certificates.view')->name('certificates');
    Route::get('/clearances', Clearances::class)->middleware('permission:clearances.view')->name('clearances');
    Route::get('/business-permits', BusinessPermits::class)->middleware('permission:permits.view')->name('business-permits');
    Route::get('/business-permits/{permit}/pdf', [BusinessPermitDocumentController::class, 'pdf'])->middleware('permission:permits.view')->name('business-permits.pdf');
    Route::get('/certificates/{certificate}/pdf', [CertificateDocumentController::class, 'pdf'])->middleware('permission:certificates.view|clearances.view')->name('certificates.pdf');
    Route::get('/treasury', Treasury::class)->middleware('permission:treasury.view')->name('treasury');
    Route::get('/health-records', HealthRecords::class)->middleware('permission:health.view')->name('health');
    Route::get('/audit-log', AuditLog::class)->middleware('permission:audit.view')->name('audit');
    Route::get('/analytics', Analytics::class)->middleware('permission:analytics.view')->name('analytics');
    Route::get('/ai-insights', AiInsights::class)->middleware('permission:ai.view')->name('ai-insights');
    Route::get('/forecasting', Forecasting::class)->middleware('permission:forecast.view')->name('forecasting');
    Route::get('/analytics/export/csv', [AnalyticsReportController::class, 'csv'])->middleware('permission:analytics.export')->name('analytics.csv');
    Route::get('/analytics/export/pdf', [AnalyticsReportController::class, 'pdf'])->middleware('permission:analytics.export')->name('analytics.pdf');
    Route::get('/access-control', AccessControl::class)->middleware('permission:roles.manage')->name('access-control');
    Route::get('/dropdown-libraries', DropdownLibraries::class)->middleware('permission:libraries.manage')->name('dropdown-libraries');
    Route::get('/ai-settings', AiSettings::class)->middleware('role:Admin')->name('ai-settings');
});
