<?php

namespace App\Http\Controllers;

use App\Models\DependeActividad;
use Dompdf\Dompdf;
use App\Models\Nit;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Utils\Respuesta;
use Illuminate\Http\Request;
use App\Models\ProductoImportacion;
use Illuminate\Support\Facades\Auth;
use App\Models\MovimientoImportacion;
use App\Models\ProductoServicio;
use App\Models\UnidadMedida;

class ProductoImportacionController extends Controller
{
    public function listado($nit_id = 0){
        if($nit_id == 0){
            $primerNit = Nit::orderBy('id', 'ASC')->first();
        }else{
            $primerNit = Nit::find($nit_id);
        }
        $nits                  = Nit::all();
        $sucursales            = Sucursal::where('nit_id', $primerNit->id)->get();
        $unidadMedidas         = UnidadMedida::all();


        return view('productoImportacion.listado')->with(compact(['sucursales', 'nits', 'primerNit', 'unidadMedidas']));
    }

    public function ajaxListado(Request $request){
        if($request->ajax()){
            $nit_id = $request->input('nit_id');
            $sucursal_ids = Sucursal::where('nit_id', $nit_id)->pluck('id');
            $producto_ids = MovimientoImportacion::whereIn('sucursal_id', $sucursal_ids)
                                                ->pluck('producto_importacion_id')
                                                ->unique();
            $productos = ProductoImportacion::whereIn('id', $producto_ids)->get();
            $valores = [
                'listado' => view('productoImportacion.ajaxListado')->with(compact('productos'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function guardarProducto(Request $request){
        if($request->ajax()){

            // dd($request->all());

            $request->validate([
                'nombre' => 'required',
                // 'tipo_producto' => 'required',
                'codigo_importacion' => 'required',
                'precio' => 'required',
            ]);

            $id = $request->input('id');
                // $tipo_producto = $request->input('tipo_producto');
            $nombre                 = $request->input('nombre');
            $nit_id                 = $request->input('nit_id');
            $codigo_importacion     = $request->input('codigo_importacion');
            $precio                 = $request->input('precio');
            $unidad_medida_id       = $request->input('unidad_medida_id');
            $actividad_economica_id = $request->input('actividad_economica_id');
            $producto_servicio_id   = $request->input('producto_servicio_id');
            $usuario                = Auth::user();
            $sucursal               = Sucursal::where('nit_id', $nit_id)->orderBy('id', 'ASC')->first();

            if( $id == 0 ){
                $producto                     = new ProductoImportacion();
                $producto->usuario_creador_id = $usuario->id;
            }else{
                $producto = ProductoImportacion::find($id);
                $producto->usuario_modificador_id = $usuario->id;
            }

            // $producto->tipo_producto = $tipo_producto;
            $producto->nombre               = $nombre;
            $producto->codigo_importacion   = $codigo_importacion;
            $producto->precio               = $precio;
            $producto->producto_servicio_id = $producto_servicio_id;
            $producto->depende_actividad_id = $actividad_economica_id;
            $producto->unidad_medida_id     = $unidad_medida_id;
            $producto->save();

            if( $id == 0 ){
                $nuevo = new MovimientoImportacion();
                $nuevo->producto_importacion_id = $producto->id;
                $nuevo->sucursal_id = $sucursal->id;
                $nuevo->ingreso = 0;
                $nuevo->salida = 0;
                $nuevo->usuario_creador_id = $usuario->id;
                $nuevo->fecha = date('Y-m-d H:i:s');
                $nuevo->descripcion = 'CREACION';
                $nuevo->save();
            }

            $data = Respuesta::success(null, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function eliminarProducto(Request $request){
        if($request->ajax()){

            $id = $request->input('id');
            $usuario = Auth::user();

            $producto = ProductoImportacion::find($id);
            $producto->usuario_eliminador_id = $usuario->id;
            $producto->save();

            ProductoImportacion::destroy($id);

            $data = Respuesta::success(null, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    //ADICIONES EN MOVIMIENTOS
    public function ajaxStockSucursal(Request $request){
        if($request->ajax()){
            $producto_id = $request->input('producto_id');
            $nit_id = $request->input('nit_id');

            $sucursales = Sucursal::withSum(['movimientoImportaciones' => function ($query) use($producto_id) {
                                                $query->where('producto_importacion_id', $producto_id);
                                            }], 'ingreso')
                                    ->withSum(['movimientoImportaciones' => function ($query) use($producto_id) {
                                                $query->where('producto_importacion_id', $producto_id);
                                            }], 'salida')
                                    ->where('nit_id', $nit_id)
                                    ->get();
            $producto = ProductoImportacion::find($producto_id);
            $valores = [
                'listado' => view('productoImportacion.ajaxStockSucursal')->with(compact('sucursales', 'producto'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function guardarStockSucursal(Request $request){
        if($request->ajax()){

            $request->validate([
                'producto_id' => 'required',
                'sucursal_id' => 'required',
                'cantidad_ingreso' => 'required|min:1',
            ]);

            $producto_id = $request->input('producto_id');
            $sucursal_id = $request->input('sucursal_id');
            $descripcion = $request->input('descripcion');
            $usuario     = Auth::user();

            $cantidad_ingreso = $request->input('cantidad_ingreso');
            $producto = ProductoImportacion::find($producto_id);

            $nuevo              = new MovimientoImportacion();
            $nuevo->producto_importacion_id = $producto_id;
            $nuevo->sucursal_id = $sucursal_id;
            $nuevo->ingreso = $cantidad_ingreso;
            $nuevo->salida = 0;
            $nuevo->usuario_creador_id = $usuario->id;
            $nuevo->fecha              = date('Y-m-d H:i:s');
            $nuevo->descripcion        = $descripcion;
            $nuevo->save();

            $data = Respuesta::success($producto, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function guardarSalidaSucursal(Request $request){
        if($request->ajax()){

            $request->validate([
                'salida_producto_id' => 'required',
                'salida_sucursal_id' => 'required',
                'cantidad_salida' => 'required|min:1',
            ]);

            $producto_id = $request->input('salida_producto_id');
            $sucursal_id = $request->input('salida_sucursal_id');
            $descripcion     = $request->input('salida_descripcion');
            $usuario         = Auth::user();

            $cantidad_salida = $request->input('cantidad_salida');

            $nuevo              = new MovimientoImportacion();
            $nuevo->producto_importacion_id = $producto_id;
            $nuevo->sucursal_id = $sucursal_id;

            $producto = ProductoImportacion::find($producto_id);

            $nuevo->salida       = $cantidad_salida;
            $nuevo->ingreso             = 0;
            $nuevo->usuario_creador_id = $usuario->id;
            $nuevo->fecha              = date('Y-m-d H:i:s');
            $nuevo->descripcion        = $descripcion;
            $nuevo->save();

            $data = Respuesta::success($producto, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function ajaxFormTransferencia(Request $request){
        if($request->ajax()){
            $producto_id = $request->input('producto_id');
            $nit_id = $request->input('nit_id');

            $sucursales = Sucursal::where('nit_id', $nit_id)->get();
            $sucursalesSalida = Sucursal::with(['movimientoImportaciones'])
                                        ->whereHas('movimientoImportaciones', function ($q) use ($producto_id) {
                                            $q->where('producto_importacion_id', $producto_id);
                                        })
                                        ->where('nit_id', $nit_id)
                                        ->get();

            $producto = Producto::find($producto_id);

            $valores = [
                'formulario' => view('productoImportacion.ajaxFormTransferencia')->with(compact(['sucursales', 'sucursalesSalida', 'producto_id', 'producto']))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function guardarTransferenciaSucursal(Request $request){
        if($request->ajax()){

            $request->validate([
                'sucursal1_id' => 'required',
                'sucursal2_id' => 'required',
                'salida' => 'required|min:1',
            ]);

            $producto_id             = $request->input('producto_transferencia_id');
            $sucursal1_id            = $request->input('sucursal1_id');
            $sucursal2_id            = $request->input('sucursal2_id');
            $salida                  = (int)$request->input('salida');

            $usuario = Auth::user();

            $movimiento = new MovimientoImportacion();
            $stockDisponible = $movimiento->cantidaDisponile($sucursal1_id, $producto_id);

            $producto = ProductoImportacion::find($producto_id);
            $cantidadIngresoStock = $salida;

            // if( $salida <= $stockDisponible){
            if( $cantidadIngresoStock <= $stockDisponible){

                $nuevo                     = new MovimientoImportacion();
                $nuevo->producto_importacion_id = $producto_id;
                $nuevo->sucursal_id        = $sucursal1_id;
                $nuevo->ingreso            = 0;
                // $nuevo->salida             = $salida;
                $nuevo->salida             = $cantidadIngresoStock;
                $nuevo->usuario_creador_id = $usuario->id;
                $nuevo->fecha              = date('Y-m-d H:i:s');
                $nuevo->descripcion        = 'TRANSFERENCIA';
                $nuevo->save();

                $nuevo2                     = new MovimientoImportacion();
                $nuevo2->producto_importacion_id = $producto_id;
                $nuevo2->sucursal_id        = $sucursal2_id;
                // $nuevo2->ingreso            = $salida;
                $nuevo2->ingreso            = $cantidadIngresoStock;
                $nuevo2->salida             = 0;
                $nuevo2->usuario_creador_id = $usuario->id;
                $nuevo2->fecha              = date('Y-m-d H:i:s');
                $nuevo2->descripcion        = 'INGRESO POR TRANSFERENCIA';
                $nuevo2->save();

                $data = Respuesta::success(null, "Datos obtenidos correctamente");
            }else{
                $data = Respuesta::error(null, "No exite suficiente stcok para la transferencia");
            }

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function sacarActividadesEconomicasProductoServicio(Request $request){
        if($request->ajax()){

            // dd($request->all());
            $nit_id = $request->input('nit');

            $actividadesEconomixas = DependeActividad::select('depende_actividades.*')
                                                    ->join('sucursales', 'sucursales.id', '=', 'depende_actividades.sucursal_id' )
                                                    ->where('sucursales.nit_id', $nit_id)
                                                    ->get();

            $productoServicios = ProductoServicio::select('producto_servicios.*')
                                                ->join('sucursales', 'sucursales.id', '=', 'producto_servicios.sucursal_id' )
                                                ->where('sucursales.nit_id', $nit_id)
                                                ->get();

            $valores = [
                'actividadEconomicas' => $actividadesEconomixas,
                'productoServicios' => $productoServicios,
            ];

            $data = Respuesta::success($valores, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

}
