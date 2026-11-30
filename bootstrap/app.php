<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // --- MASUKKAN ALIAS MIDDLEWARE DI SINI ---
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Berkas melebihi batas post_max_size PHP. Terjadi sebelum sesi dimulai,
        // jadi tidak bisa memakai pesan flash biasa.
        $exceptions->render(fn (\Illuminate\Http\Exceptions\PostTooLargeException $e) => response()->view('errors.413', [], 413));
    })->create();
