<?php

use App\Http\Controllers\LicenseAdminController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/admin/licenses');
});

Route::middleware('admin.auth')->prefix('admin')->group(function () {
    Route::get('/licenses', [LicenseAdminController::class, 'index'])->name('admin.licenses.index');
    Route::post('/licenses', [LicenseAdminController::class, 'store'])->name('admin.licenses.store');
    Route::post('/licenses/{id}/toggle-status', [LicenseAdminController::class, 'toggleStatus'])->name('admin.licenses.toggle-status');
    Route::post('/licenses/{id}/extend-validity', [LicenseAdminController::class, 'extendValidity'])->name('admin.licenses.extend-validity');
    Route::post('/licenses/{id}/revoke', [LicenseAdminController::class, 'revoke'])->name('admin.licenses.revoke');
    Route::post('/licenses/{id}/convert-to-paid', [LicenseAdminController::class, 'convertToPaid'])->name('admin.licenses.convert-to-paid');
    Route::put('/licenses/{id}', [LicenseAdminController::class, 'update'])->name('admin.licenses.update');
    Route::delete('/licenses/{id}', [LicenseAdminController::class, 'destroy'])->name('admin.licenses.destroy');
});
