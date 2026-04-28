<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'app' => config('app.name'),
    'docs' => url('/docs'),
    'health' => url('/up'),
]));
