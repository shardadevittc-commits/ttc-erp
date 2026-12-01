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
