<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'name' => config('app.name'),
    'message' => 'API do Pulso. O painel fica em outra porta; veja o README.',
    'health' => url('/up'),
]));
