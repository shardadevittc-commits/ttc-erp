<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LabController;

Route::get('/lab', [LabController::class, 'index'])->name('lab.index');
Route::post('/lab-results/store', [LabController::class, 'store'])->name('lab-results.store');
Route::get('/lab/finished/{labResult}', [LabController::class, 'finishedLab'])
    ->name('lab.finished.index');
Route::get('/lab/finished/{labResult}/process/{workOrderProcess}', [LabController::class, 'createFinishedLab'])
    ->name('lab.finished.create');
Route::post('/lab/finished/{labResult}/process/{workOrderProcess}', [LabController::class, 'storeFinishedLab'])
    ->name('lab.finished.store');
Route::get('/lab/finished/{labResult}/process/{workOrderProcess}/tc', [LabController::class, 'finalTc'])
    ->name('lab.finished.tc');
