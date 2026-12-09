<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$blank = '<!DOCTYPE html><html lang="ar"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>زوجني</title></head><body style="margin:0;background:#fff;min-height:100vh"></body></html>';

Route::get('/', function () use ($blank) {
    return response($blank, 200)->header('Content-Type', 'text/html; charset=UTF-8');
});

Route::fallback(function (Request $request) use ($blank) {
    if ($request->is('api/*')) {
        return response()->json([
            'success' => false,
            'message' => 'المسار غير موجود',
        ], 404, [], JSON_UNESCAPED_UNICODE);
    }

    return response($blank, 200)->header('Content-Type', 'text/html; charset=UTF-8');
});
