<?php

use Illuminate\Support\Facades\Route;

// Project ini khusus API. Web routes dikosongkan.
Route::get('/', function () {
    return response()->json([
        'service' => 'Eldemy API',
        'status'  => 'running',
    ]);
});
