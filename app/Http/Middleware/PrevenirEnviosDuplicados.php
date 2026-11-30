<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class PrevenirEnviosDuplicados
{
    public function handle(Request $request, Closure $next): Response
    {
        $operacion = $request->header('X-Operacion-Id') ?? $request->input('_operacion_id');

        if (!in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            || !is_string($operacion) || !preg_match('/\A[a-f0-9]{32}\z/', $operacion)) {
            return $next($request);
        }

        $clave = 'envio:' . hash('sha256', implode('|', [
            $request->session()->getId(),
            $request->method(),
            $request->path(),
            $operacion,
        ]));

        if (!Cache::add($clave, true, now()->addMinutes(10))) {
            $mensaje = 'Esta operación ya se está procesando o ya fue enviada.';
            if ($request->ajax() || $request->expectsJson()) {
                return response()->json(['message' => $mensaje, 'estado' => false, 'mensaje' => $mensaje], 409);
            }

            abort(409, $mensaje);
        }

        try {
            $respuesta = $next($request);
            if ($respuesta->getStatusCode() >= 400) {
                Cache::forget($clave);
            }

            return $respuesta;
        } catch (\Throwable $excepcion) {
            Cache::forget($clave);

            throw $excepcion;
        }
    }
}
