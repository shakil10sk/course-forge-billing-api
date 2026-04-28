<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

// Quiet PHP 8.5 deprecation noise from Laravel's stock config files.
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'plan.limit' => \App\Http\Middleware\EnforcePlanLimit::class,
            'usage.track' => \App\Http\Middleware\TrackApiUsage::class,
            'plan.rate' => \App\Http\Middleware\ApplyPlanRateLimit::class,
            'admin' => \App\Http\Middleware\EnsureUserIsAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Force JSON responses for anything hitting /api/* — covers signature
        // failures and other middleware-thrown HttpExceptions which would
        // otherwise render Laravel's stock HTML error page.
        $exceptions->shouldRenderJsonWhen(function ($request) {
            return $request->is('api/*') || $request->expectsJson();
        });

        // Clean up route-model-binding 404s — by the time the exception handler runs,
        // ModelNotFoundException has been wrapped in NotFoundHttpException, so we look
        // at its previous() to figure out which model went missing.
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            $previous = $e->getPrevious();
            if ($previous instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                return response()->json([
                    'message' => class_basename($previous->getModel()).' not found.',
                ], 404);
            }
            return response()->json(['message' => 'Resource not found.'], 404);
        });
    })->create();
