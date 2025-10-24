<?php

use App\Http\Controllers\MemberController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn() => response()->json(['ok' => true]));

Route::apiResource('members', MemberController::class)->parameters([
    'members' => 'member',
]);
