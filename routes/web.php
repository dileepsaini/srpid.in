<?php

use Illuminate\Support\Facades\Route;

Route::get('/clear', function () {
    $repoPath = base_path();
    shell_exec("cd $repoPath && php artisan permission:update 2>&1");
    \Illuminate\Support\Facades\Artisan::call('optimize:clear');
    return 'Permission updated and cache cleared successfully!';
});

Route::controller('SiteController')->group(function () {
    Route::get('placeholder-image/{size}', 'placeholderImage')->name('placeholder.image');
    Route::get('/', function () {
        return to_route('admin.dashboard');
    })->name('home');
});
