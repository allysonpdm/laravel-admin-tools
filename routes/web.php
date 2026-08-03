<?php

use Illuminate\Support\Facades\Route;
use Grupo3RN\AdminToolsLibrary\Http\Controllers\ToolsViewController;
use Grupo3RN\AdminToolsLibrary\Http\Controllers\ToolsListController;

Route::prefix('tools')
    ->middleware(['web', 'tools.debug-only', 'auth', 'only-admin'])
    ->group(function () {
        Route::get('/', [ToolsViewController::class, 'index'])->name('tools.index');
    });

Route::prefix('api/v1/tools')
    ->middleware(['api', 'auth:sanctum', 'tools.debug-only', 'only-admin'])
    ->group(function () {
        Route::get('list', [ToolsListController::class, 'list'])->name('tools.list');
    });
