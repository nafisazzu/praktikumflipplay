<?php

use App\Http\Middleware\CheckRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Alias pendek untuk middleware role: ->middleware('role:creator')
        $middleware->alias([
            'role' => CheckRole::class,
        ]);

        // API murni: tidak ada halaman login untuk redirect. Tamu tanpa token
        // cukup dijawab 401 JSON (bukan redirect ke route 'login' yang tidak ada).
        $middleware->redirectGuestsTo(fn (Request $request) => null);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Semua error di /api/* selalu berbentuk JSON (401, 403, 422, ...),
        // walaupun client lupa mengirim header Accept: application/json
        $exceptions->shouldRenderJsonWhen(function (Request $request, Throwable $e) {
            return $request->is('api/*') || $request->expectsJson();
        });

        // Respons 404 yang rapi untuk endpoint API (ID tidak ditemukan / route salah)
        $exceptions->render(function (NotFoundHttpException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Data tidak ditemukan'], 404);
            }
        });
    })->create();
