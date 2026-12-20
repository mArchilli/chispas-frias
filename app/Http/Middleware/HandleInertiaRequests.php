<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                // Solo lo que usa el front: el modelo entero llevaría también is_active, rukoz_vendedor_id y demás columnas internas al navegador.
                'user' => $request->user()?->only(['id', 'name', 'email', 'role', 'email_verified_at']),
            ],
            // Datos de la tienda que el front necesita (config/tienda.php).
            'tienda' => [
                'whatsapp' => config('tienda.whatsapp'),
                'url' => rtrim((string) config('app.url'), '/'),
                // Monto mínimo de envío gratis (Admin > Configuración). Lo lee la barra superior.
                'freeShippingThreshold' => Setting::get('free_shipping_threshold'),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'info' => fn () => $request->session()->get('info'),
                'warning' => fn () => $request->session()->get('warning'),
                'temporaryPassword' => fn () => $request->session()->get('temporaryPassword'),
            ],
            'errors' => function () use ($request) {
                return $request->session()->get('errors')
                    ? $request->session()->get('errors')->getBag('default')->getMessages()
                    : (object) [];
            },
        ];
    }
}
