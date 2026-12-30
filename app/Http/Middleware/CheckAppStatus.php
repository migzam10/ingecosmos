<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class CheckAppStatus
{
    // Rutas que nunca se bloquean aunque la app esté deshabilitada
    private const RUTAS_LIBRES = ['app-deshabilitada', 'up'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is(self::RUTAS_LIBRES)) {
            return $next($request);
        }

        $status = Cache::remember('remote_app_status_v2', 300, function () {
            $url = config('services.killswitch.url');
            $key = config('services.killswitch.key');

            if (!$url || !$key) {
                return ['enabled' => true, 'billing' => null]; // Sin configurar → asumir habilitada
            }

            try {
                $response = Http::withHeaders(['X-Api-Key' => $key])
                    ->timeout(5)
                    ->get($url);

                if ($response->successful()) {
                    $billing = $response->json('billing');
                    return [
                        'enabled' => (bool) $response->json('enabled', true),
                        'billing' => is_array($billing) ? $billing : null,
                    ];
                }
            } catch (\Exception) {
                // Error de red → no bloquear la app
            }

            return ['enabled' => true, 'billing' => null];
        });

        if (!($status['enabled'] ?? true)) {
            return redirect()->route('app.deshabilitada');
        }

        View::share('appBilling', $status['billing'] ?? null);

        return $next($request);
    }
}
