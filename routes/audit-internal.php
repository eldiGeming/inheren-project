<?php

use App\Http\Controllers\AuditInternal\AuditPdfController;
use App\Http\Controllers\AuditInternal\ChecklistFileController;
use App\Http\Controllers\AuditInternal\HomeController;
use App\Http\Controllers\AuditInternal\LogoutController;
use App\Http\Middleware\SetAuditInternalContext;
use App\Livewire\Admin\AuditorManager;
use App\Livewire\Admin\CorrectiveActionRegister;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Audits\AuditIndex;
use App\Livewire\Audits\Checklist;
use App\Livewire\Audits\Conclusion;
use App\Livewire\Audits\CorrectiveActions;
use App\Livewire\Audits\Identity;
use App\Livewire\Audits\Inspection;
use App\Livewire\Audits\Recap;
use App\Livewire\Auth\Login;
use Illuminate\Support\Facades\Route;

/*
 * Internal audit module, served at /audit-internal next to the certification app.
 * It has its own accounts (audit_users table, "audit" guard), so certification logins and
 * auditor logins never open each other's pages. Route names all start with "audit.".
 */
Route::prefix('audit-internal')
    ->name('audit.')
    ->middleware(SetAuditInternalContext::class)
    ->group(function () {
        Route::middleware('guest:audit')->group(function () {
            Route::livewire('/login', Login::class)->name('login');
        });

        Route::middleware(['auth:audit', 'active'])->group(function () {
            Route::get('/', HomeController::class)->name('home');
            Route::post('/logout', LogoutController::class)->name('logout');

            Route::livewire('/audits', AuditIndex::class)->name('audits.index');
            Route::get('/checklist/template', [ChecklistFileController::class, 'template'])->name('checklist.template');

            // The six audit steps, in the order from the client's Menu.docx.
            Route::prefix('/audits/{audit}')
                ->name('audits.')
                ->middleware('can:view,audit')
                ->scopeBindings()
                ->group(function () {
                    Route::livewire('/identitas', Identity::class)->name('identity');
                    Route::livewire('/checklist', Checklist::class)->name('checklist');
                    Route::livewire('/daftar-periksa', Inspection::class)->name('inspection');
                    Route::livewire('/car', CorrectiveActions::class)->name('car');
                    Route::livewire('/rekap', Recap::class)->name('recap');
                    Route::livewire('/kesimpulan', Conclusion::class)->name('conclusion');

                    Route::get('/departemen/{department}/checklist.xlsx', [ChecklistFileController::class, 'export'])
                        ->name('checklist.export');

                    Route::get('/pdf/auditee', [AuditPdfController::class, 'auditees'])->name('pdf.auditee');
                    Route::get('/pdf/auditor', [AuditPdfController::class, 'auditors'])->name('pdf.auditor');
                    Route::get('/pdf/daftar-periksa/{department}', [AuditPdfController::class, 'inspection'])->name('pdf.inspection');
                    Route::get('/pdf/car', [AuditPdfController::class, 'correctiveActions'])->name('pdf.car');
                    Route::get('/pdf/car/{item}', [AuditPdfController::class, 'correctiveAction'])->name('pdf.car.item');
                    Route::get('/pdf/rekap', [AuditPdfController::class, 'recap'])->name('pdf.recap');
                    Route::get('/pdf/kesimpulan', [AuditPdfController::class, 'conclusion'])->name('pdf.conclusion');
                });

            Route::middleware('role:admin')->prefix('/admin')->name('admin.')->group(function () {
                Route::livewire('/', Dashboard::class)->name('dashboard');
                Route::livewire('/auditor', AuditorManager::class)->name('auditors');
                Route::livewire('/car', CorrectiveActionRegister::class)->name('cars');
            });
        });
    });
