<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\KasbonController;
use App\Http\Controllers\KasbonReturnController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\OfferController;
use App\Http\Controllers\PhotoController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::pattern('id', '[0-9]{1,18}');
Route::pattern('returnId', '[0-9]{1,18}');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/profil', [ProfileController::class, 'update']);
    Route::put('/profil/password', [ProfileController::class, 'password'])->name('profile.password');

    Route::get('/foto/{type}/{id}', PhotoController::class)->whereIn('type', ['kasbon', 'pembelian'])->name('photo');

    // Rute khusus manager didahulukan supaya "/project/baru" tidak terbaca sebagai nomor.
    Route::middleware('manager')->group(function () {
        Route::get('/project/baru', [ProjectController::class, 'create'])->name('projects.create');
        Route::post('/project', [ProjectController::class, 'store'])->name('projects.store');
        Route::get('/project/{id}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
        Route::put('/project/{id}', [ProjectController::class, 'update'])->name('projects.update');
        Route::delete('/project/{id}', [ProjectController::class, 'destroy'])->name('projects.destroy');

        Route::delete('/kasbon/{id}', [KasbonController::class, 'destroy'])->name('kasbons.destroy');
        Route::post('/kasbon/{id}/pengembalian', [KasbonReturnController::class, 'store'])->name('kasbons.returns.store');
        Route::delete('/kasbon/{id}/pengembalian/{returnId}', [KasbonReturnController::class, 'destroy'])->name('kasbons.returns.destroy');
        Route::delete('/pembelian/{id}', [PurchaseController::class, 'destroy'])->name('purchases.destroy');
        Route::delete('/operasional/{id}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');

        Route::post('/project/baca-penawaran', [OfferController::class, 'read'])->name('offers.read');
        Route::get('/project/{id}/penawaran', [OfferController::class, 'show'])->name('offers.show');
        Route::get('/project/{id}/faktur', InvoiceController::class)->name('invoice');

        Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/laporan/cetak', [ReportController::class, 'print'])->name('reports.print');
        Route::get('/laporan/csv', [ReportController::class, 'csv'])->name('reports.csv');

        Route::get('/project/csv', [ProjectController::class, 'export'])->name('projects.export');
        Route::get('/kasbon/csv', [KasbonController::class, 'export'])->name('kasbons.export');
        Route::get('/pembelian/csv', [PurchaseController::class, 'export'])->name('purchases.export');
        Route::get('/operasional/csv', [ExpenseController::class, 'export'])->name('expenses.export');
        Route::get('/jasa/csv', [ServiceController::class, 'export'])->name('services.export');

        Route::get('/pengaturan', [SettingController::class, 'edit'])->name('settings');
        Route::put('/pengaturan', [SettingController::class, 'update']);

        Route::get('/jasa', [ServiceController::class, 'index'])->name('services.index');
        Route::get('/jasa/baru', [ServiceController::class, 'create'])->name('services.create');
        Route::post('/jasa', [ServiceController::class, 'store'])->name('services.store');
        Route::get('/jasa/{id}/edit', [ServiceController::class, 'edit'])->name('services.edit');
        Route::put('/jasa/{id}', [ServiceController::class, 'update'])->name('services.update');
        Route::delete('/jasa/{id}', [ServiceController::class, 'destroy'])->name('services.destroy');

        Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
        Route::get('/pengguna/baru', [UserController::class, 'create'])->name('users.create');
        Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
        Route::get('/pengguna/{id}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/pengguna/{id}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/pengguna/{id}', [UserController::class, 'destroy'])->name('users.destroy');
    });

    Route::get('/project', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/project/{id}', [ProjectController::class, 'show'])->name('projects.show');

    foreach ([
        'kasbon' => ['kasbons', KasbonController::class],
        'pembelian' => ['purchases', PurchaseController::class],
        'operasional' => ['expenses', ExpenseController::class],
    ] as $path => [$name, $controller]) {
        Route::get("/{$path}", [$controller, 'index'])->name("{$name}.index");
        Route::get("/{$path}/baru", [$controller, 'create'])->name("{$name}.create");
        Route::post("/{$path}", [$controller, 'store'])->name("{$name}.store");
        Route::get("/{$path}/{id}/edit", [$controller, 'edit'])->name("{$name}.edit");
        Route::put("/{$path}/{id}", [$controller, 'update'])->name("{$name}.update");
    }

    Route::get('/kasbon/{id}', [KasbonController::class, 'show'])->name('kasbons.show');
});
