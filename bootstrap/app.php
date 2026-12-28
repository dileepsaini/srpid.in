<?php

use App\Http\Middleware\Authenticate;
use App\Http\Middleware\Demo;
use App\Http\Middleware\RedirectIfAdmin;
use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\RedirectIfNotAdmin;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        using:function(){
            Route::namespace('App\Http\Controllers')->group(function(){
               
                Route::middleware(['web'])
                    ->namespace('Admin')
                    ->prefix('admin')
                    ->name('admin.')
                    ->group(base_path('routes/admin.php'));

                Route::middleware(['web'])->group(base_path('routes/web.php'));

            });
        }
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->group('web',[
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ]);

        $middleware->alias([
            'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
            'cache.headers' => \Illuminate\Http\Middleware\SetCacheHeaders::class,
            'can' => \Illuminate\Auth\Middleware\Authorize::class,
            'auth' => Authenticate::class,
            'guest' => RedirectIfAuthenticated::class,
            'password.confirm' => \Illuminate\Auth\Middleware\RequirePassword::class,
            'signed' => \Illuminate\Routing\Middleware\ValidateSignature::class,
            'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
            'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,

            'admin' => RedirectIfNotAdmin::class,
            'admin.guest' => RedirectIfAdmin::class,
            'admin.permission' => \App\Http\Middleware\AdminPermissionMiddleware::class,

            'demo' => Demo::class,

        ]);

        $middleware->validateCsrfTokens(
            except: ['user/deposit','ipn*']
        );
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(function () {
            if (request()->is('api/*')) {
                return true;
            }
        });
        $exceptions->respond(function (Response $response) {
            if ($response->getStatusCode() === 401) {
                if (request()->is('api/*')) {
                    $notify[] = 'Unauthorized request';
                    return response()->json([
                        'remark' => 'unauthenticated',
                        'status' => 'error',
                        'message' => ['error' => $notify]
                    ]);
                }
            }

            $statusCode = $response->getStatusCode();
            $loginErrorMessages = [
                401 => ['Unauthorized Access', 'Your session is not authorized. Please log in again to continue.'],
                403 => ['Access Denied', 'You do not have permission or your session expired. Please log in again.'],
                405 => ['Session Expired or Invalid Request', 'Your session may have timed out or the page was reloaded improperly. Please log in again.'],
                419 => ['Session Expired', 'Your session has expired after being idle. Please log in again to continue.'],
                429 => ['Too Many Requests', 'Too many requests were sent in a short time. Please wait a moment and log in again.'],
                500 => ['Something Went Wrong', 'A server error occurred or your session became invalid. Please log in again.'],
                503 => ['Service Temporarily Unavailable', 'The server is temporarily busy. Please try logging in again shortly.'],
            ];

            if (array_key_exists($statusCode, $loginErrorMessages) && !request()->expectsJson() && !request()->is('api/*')) {
                [$title, $message] = $loginErrorMessages[$statusCode];

                return response()->view('errors.login-error', [
                    'statusCode' => $statusCode,
                    'title' => $title,
                    'message' => $message,
                ], $statusCode);
            }

            return $response;
        });
    })->create();
