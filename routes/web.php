<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return redirect('/admin');
});

Route::middleware('auth')->get('/uploads/{path}', function (string $path) {
    $clean = ltrim(str_replace('..', '', $path), '/');

    if (! Storage::disk('uploads')->exists($clean)) {
        abort(404);
    }

    return Storage::disk('uploads')->response($clean);
})->where('path', '.*')->name('uploads.show');
