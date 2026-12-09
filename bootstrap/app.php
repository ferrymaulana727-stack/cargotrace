<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(
            fn (\Illuminate\Http\Request $request, \Throwable $e) => $request->is('api/*') || $request->expectsJson()
        );
        $exceptions->respond(function (\Symfony\Component\HttpFoundation\Response $response) {
            if (!request()->is('api/*') || $response->getStatusCode() < 400) {
                return $response;
            }

            $status = $response->getStatusCode();
            $body = json_decode($response->getContent(), true) ?: [];
            $result = [
                'success' => false,
                'message' => $status >= 500 ? 'An unexpected server error occurred.' : ($body['message'] ?? 'Request failed.'),
            ];
            if ($status === 422 && isset($body['errors'])) {
                $result['errors'] = $body['errors'];
            }
            $response->setContent(json_encode($result));
            $response->headers->set('Content-Type', 'application/json');

            return $response;
        });
    })->create();
