<?php

namespace App\Http\Controllers;

use App\Models\Caja;
use PDF;
use App\Models\User;
use App\Models\Producto;
use App\Utils\Respuesta;
use App\Models\Cotizacion;
use App\Models\QrBanco;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CotizacionController extends Controller
{
    public function listado(){
        return view('cotizacion.listado');
    }

    public function ajaxListado(Request $request){
        if($request->ajax()){
            $cotizaciones = Cotizacion::with('sucursal', 'cliente')->orderBy('id', 'desc')->get();
            $valores = [
                'listado' => view('cotizacion.ajaxListado')->with(compact('cotizaciones'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function imprimir($id){
        $cotizacion = Cotizacion::with('usuarioCreador', 'sucursal', 'cliente')->where('id', $id)->first();
        $datos = json_decode($cotizacion->cotizacion, true);
        $accesorios = $datos['accesorios'];

        $pdf = PDF::loadView(
            'factura.pdf.imprimeRecibo',
            [
                'factura' => (object)[
                    'numero_recibo' => 'COTIZACION - '.$cotizacion->numero_cotizacion,
                    'sucursal' => $cotizacion->sucursal,
                    'usuarioCreador' => $cotizacion->usuarioCreador,
                    'cliente' => $cotizacion->cliente,
                    'vendedor' => User::find($datos['vendedor']),
                    'fecha' => $cotizacion->fecha,
                    'total' => $cotizacion->total,
                    'descuento_adicional' => $cotizacion->descuento,
                    'descripcion' => $datos['descripcion'],
                    'detalles' => collect($datos['carrito'])->map(function ($item) use ($accesorios) {
                        return (object) [
                            'producto' => (object)$item['producto'],
                            'nombre_producto' => $item['nombre_producto'],
                            'precio' => $item['precio'],
                            'cantidad' => $item['cantidad'],
                            'descuento' => $item['descuento'],
                            'total' => $item['total'],
                            'accesorios' => isset($accesorios[$item['servicio_id']])
                                ? json_encode($accesorios[$item['servicio_id']])
                                : null
                        ];
                    })
                ],
                'titulo' => 'Cotizacion'
            ]
        );

        return $pdf->stream('cotizacion.pdf');
    }

    public function vender(Request $request, $id) {
        $cotizacion = Cotizacion::find($id);
        if($cotizacion){
            $usuario    = Auth::user();
            $puntoVenta = $usuario->puntoVenta;
            $sucursal   = $puntoVenta->sucursal;
            $servicios  = Producto::select('productos.id', 'productos.nombre', 'productos.precio_venta', 'productos.numero_serie', 'productos.garantia')
                                    ->join('movimientos', 'movimientos.producto_id', '=', 'productos.id')
                                    ->selectRaw('SUM(movimientos.ingreso) - SUM(movimientos.salida) as stock')
                                    ->where('productos.estado_producto', '!=', 'VENDIDO')
                                    ->where('productos.estado_producto', '!=', 'EN SOPORTE')
                                    ->where('productos.estado_producto', '!=', 'DE BAJA')
                                    ->where('movimientos.sucursal_id', $sucursal->id)
                                    ->whereNull('movimientos.deleted_at')
                                    ->groupBy('productos.id', 'productos.nombre')
                                    ->get();

            $qrs = QrBanco::all();

            // PARA VERIFICAR LA CAJA
            $caja = new Caja();
            $cajaAbierta = $caja->sacaCajaVigente($sucursal->id);

            $tipoPagos = QrBanco::all();

            // SACAMOS A LOS VENDEDORES
            $vendedores = User::all();
            // $cotizacionJson = $cotizacion->cotizacion;
            $cotizacionJson = json_decode($cotizacion->cotizacion, true);

            return view('cotizacion.vender')->with(compact('cotizacion', 'cotizacionJson', 'servicios', 'qrs', 'cajaAbierta', 'usuario', 'tipoPagos', 'vendedores'));
        }else{
            abort(403, 'Página no autorizada');
        }

    }
}
