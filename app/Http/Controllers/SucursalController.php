<?php

namespace App\Http\Controllers;

use App\Models\Cuis;
use App\Models\DependeActividad;
use App\Models\Nit;
use App\Models\ProductoServicio;
use App\Models\PuntoVenta;
use App\Models\Sucursal;
use App\Models\TipoPuntoVenta;
use App\Models\UrlApiServicio;
use App\Utils\Respuesta;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SucursalController extends Controller
{

    protected $codigo_ambiente;
    protected $codigo_modalidad;
    protected $api_token;
    protected $codigo_sistema;
    protected $nit;

    public function listado(){

        return view('sucursal.listado');
    }

    public function ajaxListado(Request $request){
        if($request->ajax()){
            $sucursales = Sucursal::where('tipo', 'VENTA')->get();
            $valores = [
                'listado' => view('sucursal.ajaxListado')->with(compact('sucursales'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function guardarSucursal(Request $request){
        if($request->ajax()){

            $request->validate([
                'nombre' => 'required|string',
                'direccion' => 'required|string',
            ]);

            try {
                $nombre          = $request->input('nombre');
                $direccion       = $request->input('direccion');
                $sucursal_id     = $request->input('id');
                $abreviacion     = $request->input('abreviacion');
                $usuario         = Auth::user();

                if($sucursal_id == 0){
                    $sucursal                     = new Sucursal();
                    $sucursal->usuario_creador_id = $usuario->id;
                }else{
                    $sucursal                         = Sucursal::find($sucursal_id);
                    $sucursal->usuario_modificador_id = $usuario->id;
                }

                $sucursal->nombre      = $nombre;
                $sucursal->direccion   = $direccion;
                $sucursal->direccion   = $direccion;
                $sucursal->abreviacion = $abreviacion;
                $sucursal->tipo       = 'VENTA';
                $sucursal->save();
                if($sucursal_id == 0){
                    $punto_venta                     = new PuntoVenta();
                    $punto_venta->usuario_creador_id = $usuario->id;
                    $punto_venta->sucursal_id        = $sucursal->id;
                    $punto_venta->codigo             = 0;
                    $punto_venta->nombre             = "PRIMER PUNTO VENTA POR DEFECTO";
                    $punto_venta->tipo               = "VENTANILLA INICIAL POR DEFECTO";
                    $punto_venta->codigo_ambiente    = 2;
                    $punto_venta->save();
                }

                $data = Respuesta::success(null, "Se proceso con exito");

            } catch (\Exception $e) {
                $data = Respuesta::error(null, "Error un error :". $e->getMessage());
            }

        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function eliminarSucursal(Request $request){
        if($request->ajax()){

            $id = $request->input('id');
            $usuario = Auth::user();

            $sucursal = Sucursal::find($id);
            $sucursal->usuario_eliminador_id = $usuario->id;
            $sucursal->save();

            Sucursal::destroy($id);

            $data = Respuesta::success(null, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function ajaxListadoPuntoVenta(Request $request){
        if($request->ajax()){

            $sucursal_id  = $request->input('sucursal');

            $punto_ventas = PuntoVenta::where('sucursal_id', $sucursal_id)
                                        ->get();

            $valores = [
                'listado' => view('sucursal.ajaxListadoPuntoVenta')->with(compact('punto_ventas', 'sucursal_id'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function  crearCuis(Request $request){
        if($request->ajax()){

            try {

                // dd($request->all());

                $nit_id = $request->input('nit_id');

                $nit = Nit::find($nit_id);
                // INICIALIZAMS LAS VARIABLES
                $this->inicializarVariables($nit);
                $punto_venta_id = $request->input('codigo_punto_venta_id_cuis');
                $sucursal_id    = $request->input('codigo_sucursal_id_cuis');

                $punto_venta      = PuntoVenta::find($punto_venta_id);
                $sucursal         = Sucursal::find($sucursal_id);

                // Obtener la instancia del modelo
                $urlApiServicioSiat = new UrlApiServicio();
                $UrlCodigos         = $urlApiServicioSiat->getUrlCodigos($this->codigo_ambiente, $this->codigo_modalidad);

                if($UrlCodigos){

                    $siat = app(SiatController::class);

                    $codigoCuis = json_decode($siat->cuis(
                        $this->api_token,
                        $UrlCodigos->url_servicio,
                        $this->codigo_ambiente,
                        $this->codigo_modalidad,
                        $punto_venta->codigo,
                        $this->codigo_sistema,
                        $sucursal->codigo_sucursal,
                        $this->nit
                    ));

                    if($codigoCuis->estado === "success"){
                        if($codigoCuis->resultado->RespuestaCuis->transaccion){
                            $codigoCuisGenerado    = $codigoCuis->resultado->RespuestaCuis->codigo;
                            $fechaVigenciaGenerado = $codigoCuis->resultado->RespuestaCuis->fechaVigencia;

                            $cuisSacado = Cuis::where('punto_venta_id', $punto_venta->id)
                                                ->where('sucursal_id', $sucursal->id)
                                                ->where('codigo', $codigoCuisGenerado)
                                                ->first();

                            if(is_null($cuisSacado)){
                                $cuis                     = new Cuis();
                                $cuis->usuario_creador_id = Auth::user()->id;
                                $cuis->punto_venta_id     = $punto_venta->id;
                                $cuis->sucursal_id        = $sucursal->id;
                                $cuis->codigo             = $codigoCuisGenerado;
                                $cuis->fecha_vigencia     = Carbon::parse($fechaVigenciaGenerado)->format('Y-m-d H:i:s');

                                $cuis->codigo_ambiente    = $this->codigo_ambiente;
                                if($cuis->save()){
                                    // $data['text']   = 'Se creo el CUIS con exito';
                                    // $data['estado'] = 'success';
                                    $data = Respuesta::success(null, "Se creo el CUIS con exito");
                                }else{
                                    // $data['text']   = 'Error al crear el CUIS';
                                    // $data['estado'] = 'error';
                                    $data = Respuesta::error(null, "Error al crear el CUIS");
                                }
                            }else{
                                // $data['text']   = 'Ya existe un CUIS del punto de Venta y Sucursal';
                                // $data['estado'] = 'warnig';
                                $data = Respuesta::error(null, "Ya existe un CUIS del punto de Venta y Sucursal");
                            }
                        }else{
                            if(isset($codigoCuis->resultado->RespuestaCuis->codigo)){
                                if($codigoCuis->resultado->RespuestaCuis->mensajesList->codigo == 980){
                                    $codigoCuisGenerado    = $codigoCuis->resultado->RespuestaCuis->codigo;
                                    $fechaVigenciaGenerado = $codigoCuis->resultado->RespuestaCuis->fechaVigencia;

                                    $cuisSacado = Cuis::where('punto_venta_id', $punto_venta->id)
                                                        ->where('sucursal_id', $sucursal->id)
                                                        ->where('codigo', $codigoCuisGenerado)
                                                        ->first();

                                    if(is_null($cuisSacado)){
                                        $cuis                     = new Cuis();
                                        $cuis->usuario_creador_id = Auth::user()->id;
                                        $cuis->punto_venta_id     = $punto_venta->id;
                                        $cuis->sucursal_id        = $sucursal->id;
                                        $cuis->codigo             = $codigoCuisGenerado;
                                        $cuis->fecha_vigencia     = Carbon::parse($fechaVigenciaGenerado)->format('Y-m-d H:i:s');
                                        $cuis->codigo_ambiente    = $this->codigo_ambiente;
                                        if($cuis->save()){
                                            // $data['text']   = 'Se creo el CUIS con exito';
                                            // $data['estado'] = 'success';
                                            $data = Respuesta::success(null, "Se creo el CUIS con exito");
                                        }else{
                                            // $data['text']   = 'Error al crear el CUIS';
                                            // $data['estado'] = 'error';
                                            $data = Respuesta::error(null, "Error al crear el CUIS");
                                        }
                                    }else{
                                        // $data['text']   = 'Ya existe un CUIS del punto de Venta y Sucursal';
                                        // $data['estado'] = 'warnig';
                                        $data = Respuesta::error(null, "Ya existe un CUIS del punto de Venta y Sucursal");
                                    }
                                }else{
                                    // $data['text']   = 'Error al crear el CUIS';
                                    // $data['msg']    = $codigoCuis->resultado->RespuestaCuis;
                                    // $data['estado'] = 'error';
                                    $data = Respuesta::error(null, $codigoCuis->resultado->RespuestaCuis);
                                }
                            }else{
                                // $data['text']   = 'Error al crear el CUIS';
                                // $data['msg']    = $codigoCuis->resultado->RespuestaCuis;
                                // $data['estado'] = 'error';
                                $data = Respuesta::error(null, $codigoCuis->resultado->RespuestaCuis);
                            }
                        }
                    }else{
                        // $data['text']   = 'Error en la consulta';
                        // $data['msg']    = $codigoCuis;
                        // $data['estado'] = 'error';
                        $data = Respuesta::error(null, $codigoCuis);
                    }
                }else{
                    // $data['msg']   = 'No existe el servico para la generacion el CUIS';
                    // $data['estado'] = 'error';
                    $data = Respuesta::error(null, "No existe el servico para la generacion de CUIS");
                }

            } catch (\Exception $e) {
                $data = Respuesta::error(null, "Error un error :". $e->getMessage());
            }

        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function ajaxListadoActiviadesEconomicas(Request $request){

        if($request->ajax()){

            $punto_venta_id = $request->input('punto_venta_id');
            $sucursal_id    = $request->input('sucursal_id');

            $actividades = DependeActividad::where('sucursal_id', $sucursal_id)
                                            ->where('punto_venta_id', $punto_venta_id)
                                            ->get();

            $valores = [
                'listado' => view('sucursal.ajaxListadoActiviadesEconomicas')->with(compact('actividades', 'punto_venta_id', 'sucursal_id'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function sincronizarActividades(Request $request){

        if($request->ajax()){

            $nit_id = $request->input('nit_id_sincronizar_actividades_economicas');
            $nit = Nit::find($nit_id);

            // INICIALIZAMS LAS VARIABLES
            $this->inicializarVariables($nit);

            $punto_venta_id = $request->input('punto_venta_id_sincronizar_actividad');
            $sucursal_id   = $request->input('sucuarsal_id_sincronizar_actividad');

            $puntoVenta = PuntoVenta::find($punto_venta_id);
            $sucursal  = Sucursal::find($sucursal_id);

            $cuis       = Cuis::where('punto_venta_id', $puntoVenta->id)
                              ->where('sucursal_id', $sucursal->id)
                              ->where('codigo_ambiente', $this->codigo_ambiente)
                              ->first();

            $urlApiServicioSiat = new UrlApiServicio();
            $UrlSincronizacion  = $urlApiServicioSiat->getUrlSincronizacion($this->codigo_ambiente, $this->codigo_modalidad);

            $siat = app(SiatController::class);

            $header           = $this->api_token;
            $url2             = $UrlSincronizacion->url_servicio;
            $codigoAmbiente   = $this->codigo_ambiente;
            $codigoPuntoVenta = $puntoVenta->codigo;
            $codigoSistema    = $this->codigo_sistema;
            $codigoSucursal   = $sucursal->codigo_sucursal;
            $scuis            = $cuis->codigo;
            $nit              = $this->nit;

            $sincronizarActiviades = json_decode($siat->sincronizarActividades(
                $header,
                $url2,
                $codigoAmbiente,
                $codigoPuntoVenta,
                $codigoSistema,
                $codigoSucursal,
                $scuis,
                $nit
            ));

            if($sincronizarActiviades->estado === "success"){
                if($sincronizarActiviades->resultado->RespuestaListaActividades->transaccion){
                    $listaActividades = $sincronizarActiviades->resultado->RespuestaListaActividades->listaActividades;
                    if(is_array($listaActividades)){

                        foreach ($listaActividades as $key => $actividad) {
                            $codigoCaeb       = $actividad->codigoCaeb;
                            $descripcion      = $actividad->descripcion;
                            $tipoActividad    = $actividad->tipoActividad;

                            $activiadesEconomica = DependeActividad::where('sucursal_id',$sucursal_id )
                                                                    ->where('punto_venta_id', $punto_venta_id)
                                                                    ->where('codigo_caeb', $codigoCaeb)
                                                                    ->where('codigo_ambiente', $this->codigo_ambiente)
                                                                    ->where('tipo_actividad', $tipoActividad)
                                                                    ->first();

                            if(is_null($activiadesEconomica)){

                                $activiadesEconomica                  = new DependeActividad();
                                $activiadesEconomica->sucursal_id     = $sucursal_id;
                                $activiadesEconomica->punto_venta_id  = $punto_venta_id;
                                $activiadesEconomica->codigo_ambiente = $this->codigo_ambiente;
                                $activiadesEconomica->codigo_caeb     = $codigoCaeb;
                                $activiadesEconomica->descripcion     = $descripcion;
                                $activiadesEconomica->tipo_actividad  = $tipoActividad;

                            }else{
                                $activiadesEconomica->descripcion = $descripcion;
                            }

                            $activiadesEconomica->save();
                        }

                    }else{
                        $codigoCaeb       = $listaActividades->codigoCaeb;
                        $descripcion      = $listaActividades->descripcion;
                        $tipoActividad    = $listaActividades->tipoActividad;

                        $activiadesEconomica = DependeActividad::where('sucursal_id',$sucursal_id )
                                                                ->where('punto_venta_id', $punto_venta_id)
                                                                ->where('codigo_caeb', $codigoCaeb)
                                                                ->where('codigo_ambiente', $this->codigo_ambiente)
                                                                ->where('tipo_actividad', $tipoActividad)
                                                                ->first();

                        if(is_null($activiadesEconomica)){

                            $activiadesEconomica                  = new DependeActividad();
                            $activiadesEconomica->sucursal_id     = $sucursal_id;
                            $activiadesEconomica->punto_venta_id  = $punto_venta_id;
                            $activiadesEconomica->codigo_ambiente = $this->codigo_ambiente;
                            $activiadesEconomica->codigo_caeb     = $codigoCaeb;
                            $activiadesEconomica->descripcion     = $descripcion;
                            $activiadesEconomica->tipo_actividad  = $tipoActividad;

                        }else{
                            $activiadesEconomica->descripcion = $descripcion;
                        }

                        $activiadesEconomica->save();
                    }

                    $actividades = DependeActividad::where('sucursal_id', $sucursal_id)
                                                    ->where('punto_venta_id',$punto_venta_id)
                                                    ->get();

                    $valores = [
                        'listado' => view('sucursal.ajaxListadoActiviadesEconomicas')->with(compact('actividades', 'punto_venta_id', 'sucursal_id'))->render()
                    ];
                    $data = Respuesta::success($valores, "Datos obtenidos correctamente");

                }else{
                    // $data['text']    = $sincronizarActiviades->resultado->RespuestaListaActividades->mensajesList;
                    // $data['estado'] = 'error';
                    $data = Respuesta::error(null, $sincronizarActiviades->resultado->RespuestaListaActividades->mensajesList);
                }
            }else{
                // $data['text']   = 'Error con la funcion';
                // $data['estado'] = 'error';

                $data = Respuesta::error(null, "Error con la funcion");
            }

        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;

    }

    public function ajaxListadoSiatProductosServicios(Request $request){

        if($request->ajax()){

            $punto_venta = $request->input('punto_venta');
            $sucursal    = $request->input('sucursal');

            $sucursalObjeto = Sucursal::find($sucursal);
            $nitObejto = $sucursalObjeto->nit;
            $nit = $nitObejto->id;

            //dd($nit);

            $siatProductosServicios = ProductoServicio::where('punto_venta_id',$punto_venta)
                                                        ->where('sucursal_id', $sucursal)
                                                        ->get();

            $valores = [
                'listado' => view('sucursal.ajaxListadoSiatProductosServicios')->with(compact('siatProductosServicios', 'punto_venta', 'sucursal', 'nit'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;

    }

    public function sincronizarSiatProductoServicios(Request $request){

        if($request->ajax()){

            $nit_id = $request->input('nit');
            $nit = Nit::find($nit_id);

            // INICIALIZAMS LAS VARIABLES
            $this->inicializarVariables($nit);
            $punto_venta_id = $request->input('punto_venta');
            $sucursal_id    = $request->input('sucursal');

            $puntoVenta = PuntoVenta::find($punto_venta_id);
            $sucursal   = Sucursal::find($sucursal_id);
            $cuis = new Cuis();

            $cuis = $cuis->cuisVigente($sucursal_id, $punto_venta_id, $this->codigo_ambiente);

            $urlApiServicioSiat = new UrlApiServicio();
            $UrlSincronizacion  = $urlApiServicioSiat->getUrlSincronizacion($this->codigo_ambiente, $this->codigo_modalidad);

            $header           = $this->api_token;
            $url2             = $UrlSincronizacion->url_servicio;
            $codigoAmbiente   = $this->codigo_ambiente;
            $codigoPuntoVenta = $puntoVenta->codigo;
            $codigoSistema    = $this->codigo_sistema;
            $codigoSucursal   = $sucursal->codigo_sucursal;
            $cuis             = $cuis->codigo;
            $nit              = $this->nit;

            $siat = app(SiatController::class);

            $sincronizarListaProductosServicios = json_decode($siat->sincronizarListaProductosServicios(
                $header,
                $url2,
                $codigoAmbiente,
                $codigoPuntoVenta,
                $codigoSistema,
                $codigoSucursal,
                $cuis,
                $nit
            ));

            if($sincronizarListaProductosServicios->estado === "success"){
                if($sincronizarListaProductosServicios->resultado->RespuestaListaProductos->transaccion){
                    $listaCodigo = $sincronizarListaProductosServicios->resultado->RespuestaListaProductos->listaCodigos;
                    if(is_array($listaCodigo)){

                        foreach ($listaCodigo as $key => $value) {

                            $listadoProductoServicio = ProductoServicio::where('punto_venta_id',$punto_venta_id)
                                                                        ->where('sucursal_id',$sucursal_id)
                                                                        ->where('codigo_ambiente',$this->codigo_ambiente)
                                                                        ->where('codigo_actividad',$value->codigoActividad)
                                                                        ->where('codigo_producto',$value->codigoProducto)
                                                                        ->first();

                            if(is_null($listadoProductoServicio)){
                                $listadoProductoServicio                       = new ProductoServicio();
                                $listadoProductoServicio->usuario_creador_id   = Auth::user()->id;
                                $listadoProductoServicio->punto_venta_id       = $punto_venta_id;
                                $listadoProductoServicio->sucursal_id          = $sucursal_id;
                                $listadoProductoServicio->codigo_ambiente      = $this->codigo_ambiente;
                                $listadoProductoServicio->codigo_actividad     = $value->codigoActividad;
                                $listadoProductoServicio->codigo_producto      = $value->codigoProducto;
                                $listadoProductoServicio->codigo_producto      = $value->codigoProducto;
                                $listadoProductoServicio->descripcion_producto = $value->descripcionProducto;

                            }else{
                                $listadoProductoServicio->usuario_modificador_id = Auth::user()->id;
                                $listadoProductoServicio->codigo_actividad       = $value->codigoActividad;
                                $listadoProductoServicio->codigo_producto        = $value->codigoProducto;
                                $listadoProductoServicio->codigo_producto        = $value->codigoProducto;
                                $listadoProductoServicio->descripcion_producto   = $value->descripcionProducto;
                            }
                            $listadoProductoServicio->save();
                        }
                    }else{

                        $listadoProductoServicio = ProductoServicio::where('punto_venta_id',$punto_venta_id)
                                                                    ->where('sucursal_id',$sucursal_id)
                                                                    ->where('codigo_ambiente',$this->codigo_ambiente)
                                                                    ->where('codigo_actividad',$listaCodigo->codigoActividad)
                                                                    ->where('codigo_producto',$listaCodigo->codigoActividad)
                                                                    ->first();

                        if(is_null($listadoProductoServicio)){
                            $listadoProductoServicio                       = new ProductoServicio();
                            $listadoProductoServicio->usuario_creador_id   = Auth::user()->id;
                            $listadoProductoServicio->punto_venta_id       = $punto_venta_id;
                            $listadoProductoServicio->sucursal_id          = $sucursal_id;
                            $listadoProductoServicio->codigo_ambiente      = $this->codigo_ambiente;
                            $listadoProductoServicio->codigo_actividad     = $listaCodigo->codigoActividad;
                            $listadoProductoServicio->codigo_producto      = $listaCodigo->codigoProducto;
                            $listadoProductoServicio->codigo_producto      = $listaCodigo->codigoProducto;
                            $listadoProductoServicio->descripcion_producto = $listaCodigo->descripcionProducto;

                        }else{
                            $listadoProductoServicio->usuario_modificador_id = Auth::user()->id;
                            $listadoProductoServicio->codigo_actividad       = $listaCodigo->codigoActividad;
                            $listadoProductoServicio->codigo_producto        = $listaCodigo->codigoProducto;
                            $listadoProductoServicio->codigo_producto        = $listaCodigo->codigoProducto;
                            $listadoProductoServicio->descripcion_producto   = $listaCodigo->descripcionProducto;
                        }
                        $listadoProductoServicio->save();
                    }

                    $siatProductosServicios = ProductoServicio::where('punto_venta_id',$punto_venta_id)
                                                                ->where('sucursal_id', $sucursal_id)
                                                                ->get();

                    $punto_venta = $punto_venta_id;
                    $sucursal    = $sucursal_id;

                    $valores = [
                        'listado' => view('sucursal.ajaxListadoSiatProductosServicios')->with(compact('siatProductosServicios', 'punto_venta', 'sucursal', 'nit'))->render()
                    ];
                    $data = Respuesta::success($valores, "Datos obtenidos correctamente");

                }else{
                    $data['text']    = $sincronizarListaProductosServicios->resultado->RespuestaListaActividades->mensajesList;
                    $data['estado'] = 'error';
                }
            }else{
                $data['text']    = $sincronizarListaProductosServicios;
                $data['estado'] = 'error';
            }

        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;

    }

    public function sincronizarPuntosVentas(Request $request){
        if($request->ajax()){

            $sucursal_id = $request->input('sucursal');
            $sucursal    = Sucursal::find($sucursal_id);
            $nit         = $sucursal->nit;
            $punto_ventas = $sucursal->puntoVentas;

            // INICIALIZAMS LAS VARIABLES
            $this->inicializarVariables($nit);

            $sucursal    = Sucursal::find($sucursal_id);
            $punto_venta = PuntoVenta::where('sucursal_id', $sucursal->id)
                                    ->where('codigo',0)
                                    ->first();

            $urlApiServicioSiat = new UrlApiServicio();
            $UrlSincronizacion  = $urlApiServicioSiat->getUrlOperaciones($this->codigo_ambiente, $this->codigo_modalidad);

            $header         = $this->api_token;
            $url4           = $UrlSincronizacion->url_servicio;
            $codigoAmbiente = $this->codigo_ambiente;
            $codigoSistema  = $this->codigo_sistema;
            $codigoSucursal = $sucursal->codigo_sucursal;

            if(count($punto_ventas) > 0){
                $punto_venta = $punto_ventas[0];
                $cuis = new Cuis();
                $cuis = $cuis->cuisVigente($sucursal_id, $punto_venta->id, $this->codigo_ambiente);
                // dd($cuis, $sucursal_id, 1, $this->codigo_ambiente);
                if($cuis){
                    $scuis = $cuis->codigo;
                    $nit   = $this->nit;
                    $siat = app(SiatController::class);
                    $consultaPuntoVenta = json_decode($siat->consultaPuntoVenta(
                        $header,
                        $url4,
                        $codigoAmbiente,
                        $codigoSistema,
                        $codigoSucursal,
                        $scuis,
                        $nit
                    ));
                    if($consultaPuntoVenta->estado === "success"){
                        if($consultaPuntoVenta->resultado->RespuestaConsultaPuntoVenta->transaccion){
                            $listaPuntosVentas = $consultaPuntoVenta->resultado->RespuestaConsultaPuntoVenta->listaPuntosVentas;

                            if(is_array($listaPuntosVentas)){
                                foreach ($listaPuntosVentas as $key => $value) {

                                    // dd($value);

                                    $puntoVenta = PuntoVenta::where('sucursal_id', $sucursal->id)
                                                            ->where('codigo', $value->codigoPuntoVenta)
                                                            ->where('codigo_ambiente', $this->codigo_ambiente)
                                                            ->first();

                                    if(is_null($puntoVenta)){
                                        $puntoVenta                     = new PuntoVenta();
                                        $puntoVenta->usuario_creador_id = Auth::user()->id;
                                        $puntoVenta->sucursal_id        = $sucursal->id;
                                        $puntoVenta->codigo             = $value->codigoPuntoVenta;
                                        $puntoVenta->nombre             = $value->nombrePuntoVenta;
                                        $puntoVenta->tipo               = $value->tipoPuntoVenta;
                                        $puntoVenta->codigo_ambiente    = $this->codigo_ambiente;
                                        $puntoVenta->save();
                                    }
                                }
                            }else{

                                $puntoVenta = PuntoVenta::where('sucursal_id', $sucursal->id)
                                                        ->where('codigo', $listaPuntosVentas->codigoPuntoVenta)
                                                        ->where('codigo_ambiente', $this->codigo_ambiente)
                                                        ->first();

                                if(is_null($puntoVenta)){
                                    $puntoVenta                     = new PuntoVenta();
                                    $puntoVenta->usuario_creador_id = Auth::user()->id;
                                    $puntoVenta->sucursal_id        = $sucursal->id;
                                    $puntoVenta->codigo             = $listaPuntosVentas->codigoPuntoVenta;
                                    $puntoVenta->nombre             = $listaPuntosVentas->nombrePuntoVenta;
                                    $puntoVenta->tipo               = $listaPuntosVentas->tipoPuntoVenta;
                                    $puntoVenta->codigo_ambiente    = $this->codigo_ambiente;
                                    $puntoVenta->save();
                                }

                            }

                            // $data['estado'] = 'success';
                            $sucursal_id  = $sucursal->id;
                            $punto_ventas = PuntoVenta::where('sucursal_id', $sucursal->id)
                                                        ->get();
                            // $data['listado'] = view('empresa.ajaxListadoPuntoVenta')->with(compact('punto_ventas', 'sucursal_id'))->render();

                            $valores = [
                                'listado' => view('sucursal.ajaxListadoPuntoVenta')->with(compact('punto_ventas', 'sucursal_id'))->render()
                            ];
                            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
                        }else{
                            // $data['text']    = $consultaPuntoVenta->resultado;
                            // $data['estado'] = 'error';
                            $data = Respuesta::error(null, $consultaPuntoVenta->resultado);
                        }
                    }else{
                        // $data['text']   = $consultaPuntoVenta;
                        // $data['estado'] = 'error';
                        $data = Respuesta::error(null, $consultaPuntoVenta);
                    }
                }else{
                    $data = Respuesta::error(null, "Cuis no encontrado.");
                }
            }else{
                $data = Respuesta::error(null, "No existe punto de ventas registrados");
            }
        }else{
            // $data['text']   = 'No existe';
            // $data['estado'] = 'error';
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function guardaPuntoVenta(Request $request){
        if($request->ajax()){

            // dd($request->all());

            // INICIALIZAMS LAS VARIABLES
            $sucursal_id                     = $request->input('sucursal_id_punto_venta');
            $codigo_clasificador_punto_venta = $request->input('codigo_tipo_punto_id_punto_venta');

            $sucursal   = Sucursal::find($sucursal_id);
            $nit = $sucursal->nit;

            $this->inicializarVariables($nit);

            $puntoVenta = PuntoVenta::where('sucursal_id', $sucursal->id)
                                    ->first();

            $cuis = new Cuis();
            $cuis = $cuis->cuisVigente($sucursal_id, $puntoVenta->id, $this->codigo_ambiente);

            $tipo_punto_venta = TipoPuntoVenta::where('codigo_clasificador', $codigo_clasificador_punto_venta)
                                                    ->first();

             // Obtener la instancia del modelo
            $urlApiServicioSiat = new UrlApiServicio();
            $UrlOperaciones         = $urlApiServicioSiat->getUrlOperaciones($this->codigo_ambiente, $this->codigo_modalidad);

            // dd($UrlOperaciones, $this->codigo_ambiente, $this->codigo_modalidad);

            if($UrlOperaciones){

                $descripcionPuntoVenta = $request->input('descripcion_punto_venta');
                $nombrePuntoVenta      = $request->input('nombre_punto_venta');
                $header                = $this->api_token;
                $url4                  = $UrlOperaciones->url_servicio;
                $codigoAmbiente        = $this->codigo_ambiente;
                $codigoModalidad       = $this->codigo_modalidad;
                $codigoSistema         = $this->codigo_sistema;
                $codigoSucursal        = $sucursal->codigo_sucursal;
                $codigoTipoPuntoVenta  = $codigo_clasificador_punto_venta;
                $scuis                 = $cuis->codigo;
                $nit                   = $this->nit;

                $siat = app(SiatController::class);

                $puntoVentaGenerado = json_decode($siat->registroPuntoVenta(
                    $descripcionPuntoVenta,
                    $nombrePuntoVenta,
                    $header,
                    $url4,
                    $codigoAmbiente,
                    $codigoModalidad,
                    $codigoSistema,
                    $codigoSucursal,
                    $codigoTipoPuntoVenta,
                    $scuis,
                    $nit
                ));

                if($puntoVentaGenerado->estado === "success"){
                    if($puntoVentaGenerado->resultado->RespuestaRegistroPuntoVenta->transaccion){

                        // dd($puntoVentaGenerado);

                        $codigoPuntoVentaDevuelto        = $puntoVentaGenerado->resultado->RespuestaRegistroPuntoVenta->codigoPuntoVenta;

                        $punto_venta                     = new PuntoVenta();
                        $punto_venta->usuario_creador_id = Auth::user()->id;
                        $punto_venta->sucursal_id        = $sucursal->id;
                        $punto_venta->codigo             = $codigoPuntoVentaDevuelto;
                        $punto_venta->nombre             = $nombrePuntoVenta;
                        $punto_venta->tipo               = $tipo_punto_venta->descripcion;
                        $punto_venta->codigo_ambiente    = $codigoAmbiente;

                        if($punto_venta->save()){
                            // $data['text']   = 'Se creo el PUNTO DE VENTA con exito';
                            // $data['estado'] = 'success';

                            $punto_ventas = PuntoVenta::where('sucursal_id', $sucursal->id)
                                                        ->get();
                            // $data['listado'] = view('empresa.ajaxListadoPuntoVenta')->with(compact('punto_ventas','sucursal_id'))->render();

                            $valores = [
                                'listado' => view('sucursal.ajaxListadoPuntoVenta')->with(compact('punto_ventas','sucursal_id'))->render(),
                                'sucursal' => $sucursal
                            ];
                            $data = Respuesta::success($valores, 'Se creo el PUNTO DE VENTA con exito');

                        }else{
                            $data = Respuesta::error(null, 'Error al crear el PUNTO DE VENTA');
                        }
                    }else{
                        $data = Respuesta::error(null, $puntoVentaGenerado->resultado);
                    }
                }else{
                    $data = Respuesta::error(null, $puntoVentaGenerado);
                }
            }else{
                $data = Respuesta::error(null, "No existe el servico para la generacion el CUIS");
            }
        }else{
            $data = Respuesta::error(null, "No existe");
        }

        return $data;
    }

    public function sacarSucursales(Request $request){

        if($request->ajax()){

            // dd($request->all());

            $nit_id = $request->input('nit_id');
            $sucursales = Sucursal::select('id', 'nombre')
                                    ->where('nit_id', $nit_id)
                                    ->where('tipo', 'FACTURACION')
                                    ->get();

            $valores = [
                'sucursales' => $sucursales
            ];

            // dd($request->all());
            $data = Respuesta::success($valores, 'Se creo el PUNTO DE VENTA con exito');

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;

    }

    public function sacarPuntoVentas(Request $request){

        if($request->ajax()){

            $sucursal_id = $request->input('sucursal_id');
            $punto_ventas = PuntoVenta::select('id', 'nombre')->where('sucursal_id', $sucursal_id)->get();

            $valores = [
                'punto_ventas' => $punto_ventas
            ];

            // dd($request->all());
            $data = Respuesta::success($valores, 'Se creo el PUNTO DE VENTA con exito');

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    private function inicializarVariables($nit){
        $this->codigo_ambiente  = $nit->codigo_ambiente;
        $this->codigo_modalidad = $nit->codigo_modalidad;
        $this->api_token        = "apikey: TokenApi ".$nit->api_key;
        $this->codigo_sistema   = $nit->codigo_sistema;
        $this->nit              = $nit->numero;
    }

}
