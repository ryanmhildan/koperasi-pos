<?php

use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\SalesReportExportController;
use App\Livewire\AdminAngsuranManagement;
use App\Livewire\AdminCashOutManagement;
use App\Livewire\AuditLogPage;
use App\Livewire\CategoryManagement;
use App\Livewire\Dashboard;
use App\Livewire\GrnCreate;
use App\Livewire\GrnList;
use App\Livewire\KoperasiDashboard;
use App\Livewire\LocationManagement;
use App\Livewire\MyAngsuran;
use App\Livewire\MyCashOut;
use App\Livewire\MyPinjaman;
use App\Livewire\MySimpanan;
use App\Livewire\MySummary;
use App\Livewire\MyWalletHistory;
use App\Livewire\OverdueInstallments;
use App\Livewire\PinjamanManagement;
use App\Livewire\PosKasir;
use App\Livewire\PriceManagement;
use App\Livewire\ProductManagement;
use App\Livewire\Report\SalesReportPage;
use App\Livewire\Report\ShiftHistory;
use App\Livewire\Report\TransactionHistory;
use App\Livewire\RoleManagement;
use App\Livewire\ShuCalculator;
use App\Livewire\SimpananManagement;
use App\Livewire\SimpananWajib;
use App\Livewire\StockManagement;
use App\Livewire\StockMovementManagement;
use App\Livewire\StockOpnameCreate;
use App\Livewire\StockOpnameIndex;
use App\Livewire\TopUpSimpanan;
use App\Livewire\UnitManagement;
use App\Livewire\UserFinancialSummary;
use App\Livewire\UserManagement;
use Illuminate\Support\Facades\Route;

// Every page needs a signed-in, verified user; each route below also names the permission it needs.
// The menu (App\Support\Navigation) links to these same route names.

Route::redirect('/', '/login');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');
    Route::view('/profile', 'profile')->name('profile');

    // Member: own savings, loans, installments, cash-outs
    Route::prefix('me')->name('me.')->group(function () {
        Route::get('/summary', MySummary::class)->name('summary')->middleware('permission:isAnggota');
        Route::get('/simpanan', MySimpanan::class)->name('simpanan')->middleware('permission:view own simpanan');
        Route::get('/pinjaman', MyPinjaman::class)->name('pinjaman')->middleware('permission:view own pinjaman');
        Route::get('/angsuran', MyAngsuran::class)->name('angsuran')->middleware('permission:view own angsuran');
        Route::get('/cashout', MyCashOut::class)->name('cashout')->middleware('permission:view own cashout');
        Route::get('/wallet-history', MyWalletHistory::class)->name('wallet-history')->middleware('permission:isAnggota');
    });

    // Koperasi staff
    Route::prefix('koperasi')->name('koperasi.')->group(function () {
        Route::get('/dashboard', KoperasiDashboard::class)->name('dashboard')->middleware('permission:view koperasi dashboard');
        Route::get('/financial-summary', UserFinancialSummary::class)->name('financial-summary')->middleware('permission:view koperasi dashboard');
        Route::get('/simpanan', SimpananManagement::class)->name('simpanan')->middleware('permission:view simpanan');
        Route::get('/simpanan-wajib', SimpananWajib::class)->name('simpanan-wajib')->middleware('permission:view simpanan');
        Route::get('/shu', ShuCalculator::class)->name('shu')->middleware('permission:view koperasi dashboard');
        Route::get('/pinjaman', PinjamanManagement::class)->name('pinjaman')->middleware('permission:view pinjaman');
        Route::get('/angsuran/{pinjamanId?}', AdminAngsuranManagement::class)->name('angsuran')->middleware('permission:view angsuran');
        Route::get('/tunggakan', OverdueInstallments::class)->name('tunggakan')->middleware('permission:view angsuran');
        Route::get('/cashout', AdminCashOutManagement::class)->name('cashout')->middleware('permission:view cashout');
    });

    // Cashier, stock and goods receipt
    Route::prefix('pos')->name('pos.')->group(function () {
        Route::get('/kasir', PosKasir::class)->name('kasir')->middleware('permission:access pos');
        Route::get('/receipt/{transaction}', [ReceiptController::class, 'show'])->name('receipt')->middleware('permission:access pos|view reports');
        Route::get('/products', ProductManagement::class)->name('products')->middleware('permission:view products');
        Route::get('/stock', StockManagement::class)->name('stock')->middleware('permission:view stock');
        Route::get('/stock-movements', StockMovementManagement::class)->name('stock-movements')->middleware('permission:view stock');
        Route::get('/stock-opname', StockOpnameIndex::class)->name('stock-opname.index')->middleware('permission:edit stock');
        Route::get('/stock-opname/hitung', StockOpnameCreate::class)->name('stock-opname.create')->middleware('permission:edit stock');
        Route::get('/grn', GrnList::class)->name('grn.index')->middleware('permission:view grn');
        Route::get('/grn/create', GrnCreate::class)->name('grn.create')->middleware('permission:create grn');
    });

    // Reports
    Route::prefix('report')->name('report.')->group(function () {
        Route::get('/transactions', TransactionHistory::class)->name('transactions')->middleware('permission:access pos|view reports');
        Route::get('/sales', SalesReportPage::class)->name('sales')->middleware('permission:view reports');
        Route::get('/sales/export', SalesReportExportController::class)->name('sales.export')->middleware('permission:export reports');
        Route::get('/shifts', ShiftHistory::class)->name('shifts')->middleware('permission:view reports');
    });

    // Admin only
    Route::middleware('role:Admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', UserManagement::class)->name('users');
        Route::get('/roles', RoleManagement::class)->name('roles');
        Route::get('/pricing', PriceManagement::class)->name('pricing');
        Route::get('/locations', LocationManagement::class)->name('locations');
        Route::get('/categories', CategoryManagement::class)->name('categories');
        Route::get('/units', UnitManagement::class)->name('units');
        Route::get('/top-up-simpanan', TopUpSimpanan::class)->name('top-up-simpanan');
        Route::get('/audit', AuditLogPage::class)->name('audit');
    });
});

require __DIR__.'/auth.php';
