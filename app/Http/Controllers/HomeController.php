<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Detalle;
use App\Models\Factura;
use App\Models\Pago;
use App\Models\Sucursal;
use App\Utils\Respuesta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class HomeController extends Controller
{
    use AuthorizesRequests;

    public function index()
    {

        // /*VENTAS POR  SUCURSAL ULTIMOS 6 MESES */
        // $fechaInicio = Carbon::now()->subMonths(5)->startOfMonth();

        // $ventas = Factura::select(
        //     DB::raw("DATE_FORMAT(fecha, '%Y-%m') as mes"),
        //     'sucursales.nombre as sucursal',
        //     DB::raw('COUNT(facturas.id) as total')
        // )
        //     ->join('sucursales', 'sucursales.id', '=', 'facturas.sucursal_id')
        //     ->where('facturas.fecha', '>=', $fechaInicio)
        //     ->whereNull('facturas.deleted_at')
        //     ->groupBy('mes', 'sucursales.nombre')
        //     ->orderBy('mes')
        //     ->get();
        //     // ->toSql();

        // // dd(
        // //     $ventas,
        // //     $fechaInicio
        // // );

        // // Meses últimos 6
        // $meses = collect();
        // for ($i = 5; $i >= 0; $i--) {
        //     $meses->push(Carbon::now()->subMonths($i)->format('Y-m'));
        // }

        // // Sucursales
        // $sucursales = $ventas->pluck('sucursal')->unique()->values();

        // // Encabezado Google Charts
        // $dataVentasSucursal = [];
        // $header = array_merge(['Mes'], $sucursales->toArray());
        // $dataVentasSucursal[] = $header;

        // foreach ($meses as $mes) {
        //     $fila = [Carbon::createFromFormat('Y-m', $mes)->translatedFormat('M Y')];

        //     foreach ($sucursales as $sucursal) {
        //         $fila[] = $ventas
        //             ->where('mes', $mes)
        //             ->where('sucursal', $sucursal)
        //             ->first()
        //             ->total ?? 0;
        //     }

        //     $dataVentasSucursal[] = $fila;
        // }
        // /*FIN VENTAS POR  SUCURSAL ULTIMOS 6 MESES */

        // $fechaActual = Carbon::now();
        // $inicioSemana = $fechaActual->startOfWeek();
        // $fechaActual = $fechaActual->format('Y-m-d');
        // $inicioSemana = $inicioSemana->format('Y-m-d');

        // return view('home.inicio')->with(compact('dataVentasSucursal', 'fechaActual', 'inicioSemana'));

        /* =========================================================
        INGRESOS NETOS POR SUCURSAL - ÚLTIMOS 6 MESES
        TOTAL = INGRESOS - SALIDAS
        ========================================================= */

        $fechaInicio = Carbon::now()->subMonths(5)->startOfMonth();

        // Obtener ingresos netos agrupados por mes y sucursal
        $ventas = Pago::select(
                DB::raw("DATE_FORMAT(pagos.fecha, '%Y-%m') AS mes"),
                'sucursales.nombre AS sucursal',
                DB::raw("
                    SUM(
                        CASE
                            WHEN pagos.estado = 'INGRESO' THEN pagos.monto
                            WHEN pagos.estado = 'SALIDA' THEN -pagos.monto
                            ELSE 0
                        END
                    ) AS total
                ")
            )
            ->join('punto_ventas', 'punto_ventas.id', '=', 'pagos.punto_venta_id')
            ->join('sucursales', 'sucursales.id', '=', 'punto_ventas.sucursal_id')
            ->where('pagos.fecha', '>=', $fechaInicio)
            ->whereNull('pagos.deleted_at')
            ->whereNull('pagos.fecha_anulacion')
            ->whereNull('pagos.motivo_anulacion')
            ->groupBy(
                DB::raw("DATE_FORMAT(pagos.fecha, '%Y-%m')"),
                'sucursales.id',
                'sucursales.nombre'
            )
            ->orderBy('mes')
            ->get();

        // Generar los últimos 6 meses
        $meses = collect();

        for ($i = 5; $i >= 0; $i--) {
            $meses->push(
                Carbon::now()->subMonths($i)->format('Y-m')
            );
        }

        // Obtener todas las sucursales
        $sucursales = Sucursal::orderBy('nombre')
            ->pluck('nombre');

        // Preparar encabezado Google Charts
        $dataVentasSucursal = [];

        $header = array_merge(
            ['Mes'],
            $sucursales->toArray()
        );

        $dataVentasSucursal[] = $header;

        // Construir datos del gráfico
        foreach ($meses as $mes) {

            $fila = [
                Carbon::createFromFormat('!Y-m', $mes)
                    ->translatedFormat('M Y')
            ];

            foreach ($sucursales as $sucursal) {

                $registro = $ventas
                    ->where('mes', $mes)
                    ->where('sucursal', $sucursal)
                    ->first();

                $fila[] = $registro
                    ? (float) $registro->total
                    : 0;
            }

            $dataVentasSucursal[] = $fila;
        }

        /* =========================================================
        FIN INGRESOS NETOS POR SUCURSAL
        ========================================================= */

        $fechaActual = Carbon::now();

        $inicioSemana = $fechaActual->copy()
            ->startOfWeek()
            ->format('Y-m-d');

        $fechaActual = $fechaActual->format('Y-m-d');

        return view('home.inicio')->with(compact(
            'dataVentasSucursal',
            'fechaActual',
            'inicioSemana'
        ));
    }

    public function ajaxMejorVendedor(Request $request)
    {
        if ($request->ajax()) {
            $fecha_ini = $request->input('fecha_ini') . ' 00:00:00';
            $fecha_fin = $request->input('fecha_fin') . ' 23:59:59';
            $mejoresVendedores = Factura::select(
                'usuario_vendedor_id',
                DB::raw('SUM(monto_total_subjeto_iva) as total_monto'),
                DB::raw('COUNT(DISTINCT id) as total_facturas')
            )
                ->whereNull('deleted_at')
                ->whereBetween('fecha', [$fecha_ini, $fecha_fin])
                ->groupBy('usuario_vendedor_id')
                ->orderByDesc('total_facturas')
                ->with('vendedor')
                ->limit(50)
                ->get();
            $valores = [
                'listado' => view('home.ajaxMejorVendedor')->with(compact('mejoresVendedores'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function ajaxProductoMasVendido(Request $request)
    {
        if ($request->ajax()) {
            $fecha_ini = $request->input('fecha_ini') . ' 00:00:00';
            $fecha_fin = $request->input('fecha_fin') . ' 23:59:59';
            $productosMasVendidos = Detalle::select(
                'productos.nombre as nombre_producto',
                DB::raw('SUM(detalles.cantidad) as total_vendido')
            )
                ->join('productos', 'productos.id', '=', 'detalles.producto_id')
                ->whereNull('detalles.deleted_at')
                ->whereBetween('detalles.fecha', [$fecha_ini, $fecha_fin])
                ->groupBy('productos.nombre')
                ->orderByDesc('total_vendido')
                ->limit(50)
                ->get();
            $valores = [
                'listado' => view('home.ajaxProductoMasVendido')->with(compact('productosMasVendidos'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }
}
