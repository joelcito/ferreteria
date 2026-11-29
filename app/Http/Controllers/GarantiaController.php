<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Dompdf\Dompdf;
use App\Models\Detalle;
use App\Models\Producto;
use App\Utils\Respuesta;
use App\Models\Solicitud;
use App\Models\Movimiento;
use Illuminate\Http\Request;
use App\Models\SoporteGarantia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;

class GarantiaController extends Controller
{
    public function listado()
    {
        return view('garantia.listado');
    }

    public function ajaxListado(Request $request)
    {
        if ($request->ajax()) {
            $garantias = SoporteGarantia::with('producto', 'factura', 'detalle')->orderBy('fecha_recepcion', 'desc')->get();
            $valores = [
                'listado' => view('garantia.ajaxListado')->with(compact('garantias'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function guardarGarantia(Request $request)
    {
        if ($request->ajax()) {

            $request->validate([
                'producto_id' => 'required',
                'factura_id' => 'required',
                'tipo' => 'required',
                'anular_garantia' => 'in:true,false',
                'descripcion_anulacion_garantia' => 'required_if:anular_garantia,true',
            ]);

            $id = $request->input('id');

            $producto_id  = $request->input('producto_id');
            $factura_id  = $request->input('factura_id');
            $detalle_id  = $request->input('detalle_id');
            $tipo  = $request->input('tipo');
            $descripcion  = $request->input('descripcion');
            $objetos_adjuntos  = $request->input('objetos_adjuntos');
            $anular_garantia  = $request->input('anular_garantia');
            $descripcion_anulacion_garantia  = $request->input('descripcion_anulacion_garantia');
            $usuario = Auth::user();
            $puntoVenta = $usuario->puntoVenta;
            $sucursal_id   = $puntoVenta->sucursal_id;

            if ($id == 0) {
                $garantia                     = new SoporteGarantia();
                $garantia->usuario_creador_id = $usuario->id;
            } else {
                $garantia = SoporteGarantia::find($id);
                $garantia->usuario_modificador_id = $usuario->id;
            }

            $garantia->producto_id = $producto_id;
            $garantia->sucursal_id = $sucursal_id;
            $garantia->factura_id = $factura_id;
            $garantia->detalle_id = $detalle_id;
            $garantia->tipo = $tipo . ($tipo == 'GARANTIA' ? '' : ' - EXTERNO');
            $garantia->estado_garantia = 'RECEPCIONADO';
            $garantia->descripcion = $descripcion;
            $garantia->objetos_adjuntos = $objetos_adjuntos;
            $garantia->fecha_recepcion = date('Y-m-d H:i:s');
            $garantia->save();

            if ($anular_garantia == 'true') {
                $prod = Producto::find($producto_id);
                $prod->estado_garantia = 'NO VIGENTE';
                $prod->descripcion_anulacion_garantia = $descripcion_anulacion_garantia;
                $prod->save();
            }

            $data = Respuesta::success(null, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function eliminarGarantia(Request $request)
    {
        if ($request->ajax()) {

            $id = $request->input('id');
            $usuario = Auth::user();

            $garantia = SoporteGarantia::find($id);
            $garantia->usuario_eliminador_id = $usuario->id;
            $garantia->save();

            SoporteGarantia::destroy($id);

            $data = Respuesta::success(null, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function guardarSoporte(Request $request)
    {
        if ($request->ajax()) {

            $request->validate([
                'descripcion_soporte' => 'required_if:anular_garantia,true',
            ]);

            $producto_id = $request->input('id');
            $descripcion_soporte  = $request->input('descripcion_soporte');
            $usuario = Auth::user();
            $puntoVenta = $usuario->puntoVenta;
            $sucursal_id   = $puntoVenta->sucursal_id;

            $prod = Producto::find($producto_id);
            $prod->usuario_modificador_id = $usuario->id;
            $prod->estado_producto = 'EN SOPORTE';
            $prod->save();

            $garantia = new SoporteGarantia();
            $garantia->usuario_creador_id = $usuario->id;
            $garantia->sucursal_id = $sucursal_id;
            $garantia->producto_id = $producto_id;
            $garantia->tipo = 'SOPORTE TECNICO - INTERNO';
            $garantia->estado_garantia = 'RECEPCIONADO';
            $garantia->descripcion = $descripcion_soporte;
            $garantia->fecha_recepcion = date('Y-m-d H:i:s');
            $garantia->save();

            $data = Respuesta::success(null, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function ajaxBuscaProducto(Request $request)
    {
        $search = $request->input('search');
        $productos = Producto::whereNotNull('numero_serie')
            ->where('estado_producto', 'VENDIDO')
            ->where(function ($query) use ($search) {
                $query->where('nombre', 'LIKE', "%{$search}%")
                    ->orWhere('numero_serie', 'LIKE', "%{$search}%");
            })
            ->select('id', DB::raw("CONCAT(numero_serie, ' - ', nombre) as nombre_completo"))
            ->limit(10)
            ->get();

        return response()->json($productos);
    }

    public function ajaxObtenerDatosProducto(Request $request)
    {

        $id = $request->input('id');
        $usuario = Auth::user();
        $producto = Producto::find($id);
        $detalle = Detalle::with('factura')->where('producto_id', $id)->first();
        $factura = $detalle->factura;

        //VALIDACION GARANTIA
        if ($producto->estado_garantia != 'NO VIGENTE') {
            $fecha_registrada = Carbon::parse($factura->fecha);
            $fecha_actual = Carbon::now();
            $fecha_fin_rango = $fecha_registrada->copy()->addMonths($producto->garantia_venta);
            $esta_en_rango = $fecha_actual->between($fecha_registrada, $fecha_fin_rango, true);

            if ($esta_en_rango) {
                $producto->estado_garantia = 'VIGENTE';
            } else {
                $producto->estado_garantia = 'NO VIGENTE';
            }
            $producto->usuario_modificador_id = $usuario->id;
            $producto->save();
        }
        //FIN VALIDACION GARANTIA

        $lista = [];
        $lista['producto'] = $producto;
        $lista['detalle'] = $detalle;
        $lista['factura'] = $factura;

        return response()->json($lista);
    }

    public function reporteIndividual($id)
    {
        $garantia = SoporteGarantia::with('producto', 'factura.cliente', 'factura.sucursal', 'factura.usuarioCreador', 'detalle')->where('id', $id)->first();

        $html = View::make('garantia.reporteIndividual', compact(['garantia']))->render();
        $dompdf = new Dompdf();
        $dompdf->setPaper('letter'); //cambio orientacion de la hoja
        $dompdf->loadHtml($html);
        $dompdf->render();

        return response($dompdf->output())
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename=SoporteTecnico.pdf');
    }

    public function reporteGeneral(Request $request)
    {
        $request->validate([
            'estado_solicitud' => 'required|in:TODO,ESPERA,ENTREGADO',
        ]);

        $estado_solicitud = $request->input('estado_solicitud');
        $fecha_ini = $request->input('fecha_ini');
        $fecha_fin = $request->input('fecha_fin');
        $query = SoporteGarantia::query()
            ->where('tipo', 'GARANTIA');

        switch ($estado_solicitud) {
            case 'TODO':
                $query->with('solicitudes.producto', 'factura');
                break;
            default:
                $query->with(['solicitudes' => function ($q) use ($estado_solicitud) {
                    $q->where('estado_solicitud', $estado_solicitud);
                }, 'solicitudes.producto', 'factura']);
                break;
        }
        if (isset($fecha_ini) && isset($fecha_fin)) {
            $query->whereBetween('fecha_recepcion', [$fecha_ini . ' 00:00:00', $fecha_fin . ' 23:59:59']);
        }
        $garantias = $query->get();

        $html = View::make('garantia.reporteGeneral', compact(['garantias', 'fecha_ini', 'fecha_fin']))->render();
        $dompdf = new Dompdf();
        $dompdf->setPaper('letter'); //cambio orientacion de la hoja
        $dompdf->loadHtml($html);
        $dompdf->render();

        return response($dompdf->output())
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename=SoporteTecnico.pdf');
    }

    public function detalle($id)
    {
        $garantia = SoporteGarantia::with('producto', 'factura.cliente', 'factura.sucursal', 'factura.usuarioCreador', 'detalle')->where('id', $id)->first();
        return view('garantia.detalle')->with(compact(['garantia']));
    }

    public function ajaxDetalle(Request $request)
    {
        if ($request->ajax()) {
            $garantia_id = $request->input('id');

            $solicitudes = Solicitud::with('producto', 'usuarioAprobacion')
                ->where('soporte_garantia_id', $garantia_id)
                ->get();
            $valores = [
                'listado' => view('garantia.ajaxDetalle')->with(compact('solicitudes'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function cambiaEstado(Request $request)
    {
        if ($request->ajax()) {

            $request->validate([
                'id' => 'required',
                'estado' => 'required',
            ]);

            $id = $request->input('id');
            $estado = $request->input('estado');
            $usuario = Auth::user();

            $garantia = SoporteGarantia::find($id);
            $garantia->usuario_modificador_id = $usuario->id;
            $garantia->estado_garantia = $estado;
            if ($estado == 'RESUELTO / FINALIZADO' || $estado == 'SIN RESOLVER / FINALIZADO') {
                $garantia->fecha_conclusion = date('Y-m-d H:i:s');
            }
            $garantia->save();

            if ($garantia->tipo == 'SOPORTE TECNICO - INTERNO' && $estado == 'RESUELTO / FINALIZADO') {
                $prod = Producto::find($garantia->producto_id);
                $prod->usuario_modificador_id = $usuario->id;
                $prod->estado_producto = 'DISPONIBLE';
                $prod->save();
            } else if ($garantia->tipo == 'SOPORTE TECNICO - INTERNO' && $estado == 'SIN RESOLVER / FINALIZADO') {
                $prod = Producto::find($garantia->producto_id);
                $prod->usuario_modificador_id = $usuario->id;
                $prod->estado_producto = 'DEFECTUOSO';
                $prod->save();
            }

            $data = Respuesta::success(null, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function guardarInforme(Request $request)
    {
        if ($request->ajax()) {

            $request->validate([
                'garantia_id' => 'required',
                'informe' => 'required',
            ]);

            $id = $request->input('garantia_id');
            $informe = $request->input('informe');
            $usuario = Auth::user();

            $garantia = SoporteGarantia::find($id);
            $garantia->usuario_modificador_id = $usuario->id;
            $garantia->informe = $informe;
            $garantia->save();

            $data = Respuesta::success(null, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function ajaxBuscaProductoSolicitud(Request $request)
    {
        $search = $request->input('search');
        $sucursal_id = Auth::user()->punto_venta->sucursal_id;

        $productos = DB::table('productos')
            ->leftJoin('movimientos', function ($join) use ($sucursal_id) {
                $join->on('productos.id', '=', 'movimientos.producto_id')
                    ->where('movimientos.sucursal_id', '=', $sucursal_id);
            })
            ->select(
                'productos.id',
                'productos.nombre',
                DB::raw('COALESCE(SUM(movimientos.ingreso), 0) - COALESCE(SUM(movimientos.salida), 0) AS stock')
            )
            /* ->where(function ($query) use ($search) {
            $query->where('productos.nombre', 'LIKE', "%{$search}%")
                ->orWhere('productos.codigo', 'LIKE', "%{$search}%");
        }) */
            ->whereNull('productos.numero_serie')
            ->where('productos.nombre', 'LIKE', "%{$search}%")
            ->groupBy('productos.id', 'productos.nombre')
            ->having('stock', '>', 0)
            ->limit(10)
            ->get();

        return response()->json($productos);
    }

    public function ajaxObtenerProductoSolicitud(Request $request)
    {
        $id = $request->input('id');
        $sucursal_id = Auth::user()->punto_venta->sucursal_id;

        $producto = DB::table('productos')
            ->leftJoin('movimientos', function ($join) use ($sucursal_id) {
                $join->on('productos.id', '=', 'movimientos.producto_id')
                    ->where('movimientos.sucursal_id', '=', $sucursal_id);
            })
            ->select(
                'productos.id',
                'productos.nombre',
                'productos.precio_venta',
                DB::raw('COALESCE(SUM(movimientos.ingreso), 0) - COALESCE(SUM(movimientos.salida), 0) AS stock')
            )
            ->where('productos.id', $id)
            ->groupBy('productos.id')
            ->having('stock', '>', 0)
            ->first();

        return response()->json($producto);
    }

    public function guardarSolicitud(Request $request)
    {
        if ($request->ajax()) {
            $request->validate([
                //'carrito'         => 'required|json',
            ]);

            $garantia_id = $request->input('garantia_id');
            $carrito = json_decode($request->input('carrito'), true); // lo convertimos a array PHP

            if (empty($carrito)) {
                return Respuesta::error(null, "No existe producto alguno para la solicitud.");
            }

            $usuario = Auth::user();

            foreach ($carrito as $fila) {

                $nuevo = new Solicitud();
                $nuevo->usuario_creador_id = $usuario->id;
                $nuevo->soporte_garantia_id = $garantia_id;
                $nuevo->producto_id = $fila['producto_id'];
                $nuevo->cantidad = $fila['cantidad'];
                $nuevo->estado_solicitud = 'ESPERA';
                $nuevo->descripcion = 'SOPORTE';
                $nuevo->fecha_solicitud = date('Y-m-d H:i:s');
                $nuevo->estado_utilizado = 'NO';
                $nuevo->save();
            }

            $data = Respuesta::success(null, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function cambiaEstadoSolicitud(Request $request)
    {
        if ($request->ajax()) {

            $request->validate([
                'id' => 'required',
                'nuevo_estado' => 'required|in:ENTREGADO',
            ]);

            $solicitud_id = $request->input('id');
            $nuevo_estado = $request->input('nuevo_estado');
            $usuario = Auth::user();
            $sucursal_id = $usuario->puntoVenta->sucursal_id;

            $solicitud = Solicitud::find($solicitud_id);
            $mov = new Movimiento();
            $stock = $mov->cantidaDisponile($sucursal_id, $solicitud->producto_id);
            if ($solicitud->cantidad > $stock) {
                return Respuesta::error(null, "Stock Insuficiente para completar la solicitud");
            }

            $mov->usuario_creador_id = $usuario->id;
            $mov->producto_id = $solicitud->producto_id;
            $mov->solicitud_id = $solicitud->id;
            $mov->sucursal_id = $sucursal_id;
            $mov->ingreso = 0;
            $mov->salida = $solicitud->cantidad;
            $mov->fecha = date('Y-m-d H:i:s');
            $mov->descripcion = 'SALIDA PARA SOPORTE TECNICO';
            $mov->save();

            $solicitud->usuario_aprobacion_id = $usuario->id;
            $solicitud->estado_solicitud = $nuevo_estado;
            $solicitud->fecha_entrega = date('Y-m-d H:i:s');
            $solicitud->save();

            $data = Respuesta::success(null, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function cambiaEstadoSolicitudUtilizado(Request $request)
    {
        if ($request->ajax()) {

            $request->validate([
                'id' => 'required',
                'nuevo_estado' => 'required|in:SI',
            ]);

            $solicitud_id = $request->input('id');
            $nuevo_estado = $request->input('nuevo_estado');
            $usuario = Auth::user();

            $solicitud = Solicitud::find($solicitud_id);
            $solicitud->usuario_modificador_id = $usuario->id;
            $solicitud->estado_utilizado = $nuevo_estado;
            $solicitud->save();

            $data = Respuesta::success(null, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }
}
