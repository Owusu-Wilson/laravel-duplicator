<?php

use Illuminate\Support\Facades\Route;


use OwusuWilson\LaravelDuplicator\Http\Controllers\DuplicatorController;
use OwusuWilson\LaravelDuplicator\Http\Controllers\PackagesController;
use OwusuWilson\LaravelDuplicator\Http\Controllers\ConfigController;
use OwusuWilson\LaravelDuplicator\Http\Controllers\DatabaseController;

if (config('duplicator.enabled', true)) {
    Route::prefix(config('duplicator.route_prefix', 'duplicator'))
        ->middleware(config('duplicator.middleware', ['web']))
        ->name('duplicator.')
        ->group(function () {
            
            // Dashboard
            Route::get('/', [DuplicatorController::class, 'index'])->name('index');
            
            // Database routes
            Route::get('/database', [DatabaseController::class, 'index'])->name('database.index');
            Route::get('/database/test-connection', [DatabaseController::class, 'testConnection'])->name('database.test');
            Route::get('/database/tables', [DatabaseController::class, 'tables'])->name('database.tables');
            
            // Packages routes
            Route::get('/packages', [PackagesController::class, 'index'])->name('packages.index');
            Route::get('/packages/analyze', [PackagesController::class, 'analyze'])->name('packages.analyze');
            
            // Configuration routes
            Route::get('/config', [ConfigController::class, 'index'])->name('config.index');
            Route::get('/config/environment', [ConfigController::class, 'environment'])->name('config.environment');
            
            // Package generation routes
            Route::post('/generate', [DuplicatorController::class, 'generate'])->name('generate');
            Route::get('/download/{filename}', [DuplicatorController::class, 'download'])->name('download');
            Route::delete('/cleanup/{filename}', [DuplicatorController::class, 'cleanup'])->name('cleanup');
        });
}