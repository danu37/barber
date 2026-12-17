<?php

use App\Http\Middleware\EnsureAdminAuthenticated;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));

        $middleware->alias([
            'admin' => EnsureAdminAuthenticated::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Graceful 503 handling when database server is unreachable (connection errors 2002, 1045, 1049, 2006)
        $exceptions->render(function (\PDOException $e, Request $request) {
            $previous = $e->getPrevious();
            $driverCode = (int) (
                $e->errorInfo[1]
                ?? ($previous instanceof \PDOException ? ($previous->errorInfo[1] ?? $previous->getCode()) : null)
                ?? $e->getCode()
                ?? 0
            );
            $msg = strtolower($e->getMessage());
            $isConnectionFailure = in_array($driverCode, [2002, 2006, 1044, 1045, 1049], true)
                || str_contains($msg, 'actively refused')
                || str_contains($msg, 'unknown database')
                || str_contains($msg, 'connection refused')
                || str_contains($msg, '[2002]')
                || str_contains($msg, '[1049]');

            if (! $isConnectionFailure) {
                return null;
            }

            $friendlyMessage = 'Layanan database sedang tidak tersedia sementara. Silakan coba kembali beberapa saat lagi.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $friendlyMessage], 503);
            }

            return response()->view('errors.503', ['message' => $friendlyMessage], 503);
        });

        // Clean Inertia handling for expired session (419) and rate-limiting (429)
        $exceptions->respond(function (Response $response, \Throwable $exception, Request $request) {
            if ($request->header('X-Inertia')) {
                if ($response->getStatusCode() === 419 && $request->hasSession()) {
                    return redirect()->back()->with(
                        'error',
                        'Sesi halaman Anda telah berakhir. Silakan ulangi tindakan Anda.'
                    );
                }

                if ($response->getStatusCode() === 429 && $request->hasSession()) {
                    return redirect()->back()->with(
                        'error',
                        'Terlalu banyak permintaan dalam waktu singkat. Mohon tunggu sebentar.'
                    );
                }
            }

            return $response;
        });
    })->create();
