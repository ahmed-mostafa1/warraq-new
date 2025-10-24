<?php

use App\Http\Controllers\ExportImportController;
use App\Http\Controllers\MemberController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn() => response()->json(['ok' => true]));

Route::post('/members/import', [ExportImportController::class, 'import']);
Route::get('/members/export', [ExportImportController::class, 'export']);
Route::get('/import-failures/{id}', [ExportImportController::class, 'downloadFailure']);

Route::apiResource('members', MemberController::class)->parameters([
    'members' => 'member',
]);
