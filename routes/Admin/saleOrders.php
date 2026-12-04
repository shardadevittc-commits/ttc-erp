<?php

use App\Http\Controllers\Admin\SaleOrderController;
use Illuminate\Support\Facades\Route;

Route::get('/sale-orders', [SaleOrderController::class, 'index'])->name('saleOrders');

Route::match(['get', 'post'], '/sale-orders/add', [SaleOrderController::class, 'add'])->name('saleOrders.add');

Route::get('/sale-orders/{id}/view', [SaleOrderController::class, 'view'])->whereNumber('id')->name('saleOrders.view');

Route::post('/sale-order-items/{itemId}/complete', [SaleOrderController::class, 'completeItem'])
    ->whereNumber('itemId')
    ->name('saleOrders.items.complete');

Route::match(['get', 'post'], '/sale-orders/{id}/edit', [SaleOrderController::class, 'edit'])->whereNumber('id')->name('saleOrders.edit');

Route::get('/sale-orders/{id}/delete', [SaleOrderController::class, 'destroy'])->whereNumber('id')->name('saleOrders.delete');

Route::get('/sale-orders/{id}/print', [SaleOrderController::class, 'print'])->whereNumber('id')->name('saleOrders.print');

Route::get('/sale-orders/compliance-report-listing', [SaleOrderController::class, 'complianceReportListing'])->name('saleOrders.compliance-report-listing');

Route::post('/compliance-report/{id}/visual-inspection', [SaleOrderController::class, 'saveVisualInspection'])
    ->whereNumber('id')
    ->name('saleOrders.report.visual-inspection.save');

Route::post('/compliance-report/{id}/packaging-compliance', [SaleOrderController::class, 'savePackagingCompliance'])
    ->whereNumber('id')
    ->name('saleOrders.report.packaging-compliance.save');

Route::get('/compliance-report/{id}', [SaleOrderController::class, 'viewReport'])->name('saleOrders.report.view');

Route::get('/pendingOrders', [SaleOrderController::class, 'pendingOrders'])->name('pendingOrders');

Route::get('vouchers_add', [SaleOrderController::class, 'vouchers_add'])->name('vouchers_add');

Route::post('vouchers_store', [SaleOrderController::class, 'vouchers_store'])->name('vouchers_store');

Route::get('get-party-pos', [SaleOrderController::class, 'getPartyPos'])->name('get_party_pos');

Route::get('vouchers_list', [SaleOrderController::class, 'vouchers_list'])->name('vouchers_list');

Route::delete('/vouchers-delete/{id}', [SaleOrderController::class, 'vouchers_delete'])->name('vouchers_delete');

Route::get('vouchers_ledger', [SaleOrderController::class, 'vouchers_ledger'])->name('vouchers_ledger');
Route::match(['get','post'],'/size-wise-listing', [SaleOrderController::class, 'sizeWiseindex'])
    ->name('sizeWiseindex');
