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
        // En producción, http:// redirige a https:// (301). Global y antes del grupo `web`: un pedido http no llega a la sesión.
        $middleware->append(\App\Http\Middleware\RedirigirAHttps::class);

        $middleware->web(append: [
            // Una sesión queda inválida si la contraseña de la cuenta cambió desde que se abrió (ver SesionesService).
            \Illuminate\Session\Middleware\AuthenticateSession::class,
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\EnsureUserIsActive::class,
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
        ]);

        // El navegador manda los avisos de la CSP sin token (ver CspReportController); el webhook del Central (/rukoz/webhook) no pasa
        // por el grupo `web`: lo autentica la firma.
        $middleware->validateCsrfTokens(except: ['csp-report']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Content-Length del request > post_max_size del hosting (típico al subir un
        // video pesado en un plan compartido con post_max_size/upload_max_filesize bajos):
        // sin esto, Laravel igual la resuelve, pero renderizada como error genérico es
        // fácil de confundir con un bug de la app. Acá se redirige con un mensaje que
        // apunta a la causa real.
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, \Illuminate\Http\Request $request) {
            $mensaje = 'El archivo es demasiado pesado para este hosting (hay un límite de tamaño de subida configurado '
                . 'en el servidor, más chico que el de la app). Probá con un archivo más liviano, o pedile a quien '
                . 'administre el hosting que suba el límite de "post_max_size" / "upload_max_filesize" en el PHP del sitio.';

            // withErrors() es lo que useForm() de Inertia ya sabe mostrar en cualquier
            // formulario (mismo mecanismo que cualquier otro error de validación); el
            // flash "error" queda además por si alguna pantalla lo escucha aparte.
            return back()
                ->withErrors(['images' => $mensaje])
                ->with('error', $mensaje);
        });
    })->create();
