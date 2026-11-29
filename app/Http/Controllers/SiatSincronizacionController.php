<?php

namespace App\Http\Controllers;

use App\Models\Cuis;
use App\Models\MotivoAnulacion;
use App\Models\Nit;
use App\Models\PuntoVenta;
use App\Models\SiatTipoDocumentoSector;
use App\Models\TipoDocumentoIdentidad;
use App\Models\TipoEventoSignificativo;
use App\Models\TipoMetodoPago;
use App\Models\TipoMoneda;
use App\Models\TipoPuntoVenta;
use App\Models\UnidadMedida;
use App\Models\UrlApiServicio;
use App\Utils\Respuesta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SiatSincronizacionController extends Controller
{
    protected $codigo_ambiente;
    protected $codigo_modalidad;
    protected $api_token;
    protected $codigo_sistema;
    protected $nit;

    public function listado(Request $request){
        return view('sincronizacion.listado');
    }

    public function  ajaxListadoTipoDocumentoSector(Request $request){
        if($request->ajax()){
            $documentosSectores = SiatTipoDocumentoSector::all();
            $valores = [
                'listado' => view('sincronizacion.ajaxListadoTipoDocumentoSector')->with(compact('documentosSectores'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function sincronizarTipoDocumentoSector(Request $request){
        if($request->ajax()){

            $nit = Nit::first();

            if($nit){
                $this->inicializarVariables($nit);
                $usuario = Auth::user();
                $sucusal = $nit->sucursales()->first();
                if($sucusal){
                    $puntoVenta = $sucusal->puntoVentas()->first();

                    $cuis       = Cuis::where('punto_venta_id', $puntoVenta->id)
                                      ->where('sucursal_id', $puntoVenta->sucursal->id)
                                      ->where('codigo_ambiente', $this->codigo_ambiente)
                                      ->first();

                    $urlApiServicioSiat = new UrlApiServicio();
                    $UrlSincronizacion  = $urlApiServicioSiat->getUrlSincronizacion($this->codigo_ambiente, $this->codigo_modalidad);

                    $siat = app(SiatController::class);
                    $sincronizarParametricaTipoDocumentoIdentidad   = json_decode($siat->sincronizarParametricaTipoDocumentoSector(
                        $this->api_token,
                        $UrlSincronizacion->url_servicio,
                        $this->codigo_ambiente,
                        $puntoVenta->codigo,
                        $this->codigo_sistema,
                        $puntoVenta->sucursal->codigo_sucursal,
                        $cuis->codigo,
                        $this->nit
                    ));
                    if($sincronizarParametricaTipoDocumentoIdentidad->resultado->RespuestaListaParametricas){
                        $array = $sincronizarParametricaTipoDocumentoIdentidad->resultado->RespuestaListaParametricas->listaCodigos;
                        foreach ($array as $key => $value) {
                            $tipoDocuemnetoSector = SiatTipoDocumentoSector::where('codigo_clasificador', $value->codigoClasificador)->first();
                            if($tipoDocuemnetoSector){
                                $tipoDocuemnetoSector->descripcion            = $value->descripcion;
                                $tipoDocuemnetoSector->usuario_modificador_id = Auth::user()->id;
                            }else{
                                $tipoDocuemnetoSector                      = new SiatTipoDocumentoSector();
                                $tipoDocuemnetoSector->usuario_creador_id  = Auth::user()->id;
                                $tipoDocuemnetoSector->codigo_clasificador = $value->codigoClasificador;
                                $tipoDocuemnetoSector->descripcion         = $value->descripcion;
                            }
                            $tipoDocuemnetoSector->save();
                        }
                        $data = Respuesta::success(null, "SINCRONIZACION EXITOSA!");
                    }else{
                        $data = Respuesta::error(null, "ERROR AL SINCRONIZAR!");
                    }
                }else{
                    $data = Respuesta::error(null, "NO SE ENCONTRO UN SUCURSAL ACTIVO!");
                }
            }else{
                $data = Respuesta::error(null, "NO SE ENCONTRO UN NIT ACTIVO!");
            }
        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function ajaxListadoTipoPuntoVenta(Request $request){
        if($request->ajax()){

            $documentosSectores = TipoPuntoVenta::all();
            $valores = [
                'listado' => view('sincronizacion.ajaxListadoTipoPuntoVenta')->with(compact('documentosSectores'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function sincronizarParametricaTipoPuntoVenta(Request $request){
        if($request->ajax()){

            $nit = Nit::first();
            if($nit){
                $this->inicializarVariables($nit);
                $usuario = Auth::user();
                $sucusal = $nit->sucursales()->first();
                if($sucusal){
                    // $puntoVenta = PuntoVenta::find($usuario->punto_venta_id);
                    $puntoVenta = $sucusal->puntoVentas()->first();

                    $cuis       = Cuis::where('punto_venta_id', $puntoVenta->id)
                                      ->where('sucursal_id', $puntoVenta->sucursal->id)
                                      ->where('codigo_ambiente', $this->codigo_ambiente)
                                      ->first();

                    $urlApiServicioSiat = new UrlApiServicio();
                    $UrlSincronizacion  = $urlApiServicioSiat->getUrlSincronizacion($this->codigo_ambiente, $this->codigo_modalidad);


                    $siat = app(SiatController::class);
                    $sincronizarParametricaTipoDocumentoIdentidad   = json_decode($siat->sincronizarParametricaTipoPuntoVenta(
                        $this->api_token,
                        $UrlSincronizacion->url_servicio,
                        $this->codigo_ambiente,
                        $puntoVenta->codigo,
                        $this->codigo_sistema,
                        $puntoVenta->sucursal->codigo_sucursal,
                        $cuis->codigo,
                        $this->nit
                    ));
                    if($sincronizarParametricaTipoDocumentoIdentidad->resultado->RespuestaListaParametricas){
                        $array = $sincronizarParametricaTipoDocumentoIdentidad->resultado->RespuestaListaParametricas->listaCodigos;
                        foreach ($array as $key => $value) {
                            $tipoPuntoVenta = TipoPuntoVenta::where('codigo_clasificador', $value->codigoClasificador)->first();
                            if($tipoPuntoVenta){
                                $tipoPuntoVenta->descripcion            = $value->descripcion;
                                $tipoPuntoVenta->usuario_modificador_id = Auth::user()->id;
                            }else{
                                $tipoPuntoVenta                      = new TipoPuntoVenta();
                                $tipoPuntoVenta->usuario_creador_id  = Auth::user()->id;
                                $tipoPuntoVenta->codigo_clasificador = $value->codigoClasificador;
                                $tipoPuntoVenta->descripcion         = $value->descripcion;
                            }
                            $tipoPuntoVenta->save();
                        }
                        $data = Respuesta::success(null, "SINCRONIZACION EXITOSA!");
                    }else{
                        $data = Respuesta::error(null, "ERROR AL SINCRONIZAR!");
                    }
                }else{
                    $data = Respuesta::error(null, "NO SE ENCONTRO UN SUCURSAL ACTIVO!");
                }
            }else{
                $data = Respuesta::error(null, "NO SE ENCONTRO UN NIT ACTIVO!");
            }
        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function ajaxListadoUnidadMedida(Request $request){

        if($request->ajax()){

            $unidadesMedidas = UnidadMedida::all();
            $valores = [
                'listado' => view('sincronizacion.ajaxListadoUnidadMedida')->with(compact('unidadesMedidas'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;

    }

    public function sincronizarUnidadMedida(Request $request){
        if($request->ajax()){

            $nit = Nit::first();
            if($nit){

                $this->inicializarVariables($nit);
                $usuario = Auth::user();
                $sucusal = $nit->sucursales()->first();

                if($sucusal){

                    // $puntoVenta = PuntoVenta::find($usuario->punto_venta_id);
                    $puntoVenta = $sucusal->puntoVentas()->first();

                    $cuisModelo = new Cuis();

                    $cuis       = $cuisModelo->cuisVigente($puntoVenta->sucursal->id, $puntoVenta->id, $this->codigo_ambiente);

                    $urlApiServicioSiat = new UrlApiServicio();
                    $UrlSincronizacion  = $urlApiServicioSiat->getUrlSincronizacion($this->codigo_ambiente, $this->codigo_modalidad);

                    $siat = app(SiatController::class);
                    $sincronizarUnidadMedida   = json_decode($siat->sincronizarParametricaUnidadMedida(
                        $this->api_token,
                        $UrlSincronizacion->url_servicio,
                        $this->codigo_ambiente,
                        $puntoVenta->codigo,
                        $this->codigo_sistema,
                        $puntoVenta->sucursal->codigo_sucursal,
                        $cuis->codigo,
                        $this->nit
                    ));

                    if($sincronizarUnidadMedida->estado === "success"){
                        if($sincronizarUnidadMedida->resultado->RespuestaListaParametricas->transaccion){
                            $listaCodigos = $sincronizarUnidadMedida->resultado->RespuestaListaParametricas->listaCodigos;

                            foreach ($listaCodigos as $key => $value) {
                                $unidad = UnidadMedida::where('codigo_clasificador', $value->codigoClasificador)
                                                            ->first();

                                if(is_null($unidad)){
                                    $unidad                      = new UnidadMedida();
                                    $unidad->usuario_creador_id  = Auth::user()->id;
                                    $unidad->codigo_clasificador = $value->codigoClasificador;
                                    $unidad->descripcion         = $value->descripcion;
                                }else{
                                    $unidad->usuario_modificador_id  = Auth::user()->id;
                                    $unidad->descripcion         = $value->descripcion;
                                }
                                $unidad->save();
                            }
                            $data = Respuesta::success(null, "SINCRONIZACION EXITOSA!");
                        }else{
                            $data = Respuesta::error(null, "ERROR AL SINCRONIZAR!");
                        }
                    }else{
                        $data = Respuesta::error(null, "No existe");
                    }
                }else{
                    $data = Respuesta::error(null, "NO SE ENCONTRO UN SUCURSAL ACTIVO!");
                }
            }else{
                $data = Respuesta::error(null, "NO SE ENCONTRO UN NIT ACTIVO!");
            }
        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;

    }

    public function ajaxListadoTipoDocumentoIdentidad(Request $request){

        if($request->ajax()){

            $tipoDocumentoIdentidades = TipoDocumentoIdentidad::all();
            $valores = [
                'listado' => view('sincronizacion.ajaxListadoTipoDocumentoIdentidad')->with(compact('tipoDocumentoIdentidades'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "No existe");
        }

        return $data;

    }

    public function sincronizarTipoDocumentoIdentidad(Request $request){
        if($request->ajax()){

            $nit = Nit::first();

            if($nit){
                $this->inicializarVariables($nit);
                $usuario = Auth::user();
                $sucusal = $nit->sucursales()->first();
                if($sucusal){
                    // $puntoVenta = PuntoVenta::find($usuario->punto_venta_id);
                    $puntoVenta = $sucusal->puntoVentas()->first();
                    $cuisModelo = new Cuis();
                    $cuis       = $cuisModelo->cuisVigente($puntoVenta->sucursal->id, $puntoVenta->id, $this->codigo_ambiente);

                    $urlApiServicioSiat = new UrlApiServicio();
                    $UrlSincronizacion  = $urlApiServicioSiat->getUrlSincronizacion($this->codigo_ambiente, $this->codigo_modalidad);

                    $siat = app(SiatController::class);
                    $sincronizacionTipoDocumentoIdentidad   = json_decode($siat->sincronizarParametricaTipoDocumentoIdentidad(
                        $this->api_token,
                        $UrlSincronizacion->url_servicio,
                        $this->codigo_ambiente,
                        $puntoVenta->codigo,
                        $this->codigo_sistema,
                        $puntoVenta->sucursal->codigo_sucursal,
                        $cuis->codigo,
                        $this->nit
                    ));

                    // dd($sincronizacionTipoDocumentoIdentidad);

                    if($sincronizacionTipoDocumentoIdentidad->estado === "success"){
                        if($sincronizacionTipoDocumentoIdentidad->resultado->RespuestaListaParametricas->transaccion){
                            $listaCodigos = $sincronizacionTipoDocumentoIdentidad->resultado->RespuestaListaParametricas->listaCodigos;

                            foreach ($listaCodigos as $key => $value) {
                                $tipoDocumentoIdentidad = TipoDocumentoIdentidad::where('codigo_clasificador', $value->codigoClasificador)
                                                            ->first();

                                if(is_null($tipoDocumentoIdentidad)){
                                    $tipoDocumentoIdentidad                      = new TipoDocumentoIdentidad();
                                    $tipoDocumentoIdentidad->usuario_creador_id  = Auth::user()->id;
                                    $tipoDocumentoIdentidad->codigo_clasificador = $value->codigoClasificador;
                                    $tipoDocumentoIdentidad->descripcion         = $value->descripcion;
                                }else{
                                    $tipoDocumentoIdentidad->usuario_modificador_id  = Auth::user()->id;
                                    $tipoDocumentoIdentidad->descripcion         = $value->descripcion;
                                }
                                $tipoDocumentoIdentidad->save();
                            }
                            $data = Respuesta::success(null, "SINCRONIZACION EXITOSA!");
                        }else{
                            $data = Respuesta::error(null, "ERROR AL SINCRONIZAR!");
                        }
                    }else{
                        $data = Respuesta::error(null, "No existe");
                    }

                }else{
                    $data = Respuesta::error(null, "NO SE ENCONTRO UN SUCURSAL ACTIVO!");
                }
            }else{
                $data = Respuesta::error(null, "NO SE ENCONTRO UN NIT ACTIVO!");
            }
        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function ajaxListadoMetodoPago(Request $request){
        if($request->ajax()){

            $tipoMetodosPagos = TipoMetodoPago::all();
            $valores = [
                'listado' => view('sincronizacion.ajaxListadoMetodoPago')->with(compact('tipoMetodosPagos'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "No existe");
        }

        return $data;
    }

    public function sincronizarMetodoPago(Request $request){

        if($request->ajax()){

            $nit = Nit::first();
            if($nit){
                $this->inicializarVariables($nit);
                $usuario = Auth::user();
                $sucusal = $nit->sucursales()->first();
                if($sucusal){

                    // $puntoVenta = PuntoVenta::find($usuario->punto_venta_id);
                    $puntoVenta = $sucusal->puntoVentas()->first();

                    $cuisModelo = new Cuis();

                    $cuis       = $cuisModelo->cuisVigente($puntoVenta->sucursal->id, $puntoVenta->id, $this->codigo_ambiente);

                    $urlApiServicioSiat = new UrlApiServicio();
                    $UrlSincronizacion  = $urlApiServicioSiat->getUrlSincronizacion($this->codigo_ambiente, $this->codigo_modalidad);

                    $siat = app(SiatController::class);
                    $sincronizacionTipoMetodoPagos   = json_decode($siat->sincronizarParametricaTipoMetodoPago(
                        $this->api_token,
                        $UrlSincronizacion->url_servicio,
                        $this->codigo_ambiente,
                        $puntoVenta->codigo,
                        $this->codigo_sistema,
                        $puntoVenta->sucursal->codigo_sucursal,
                        $cuis->codigo,
                        $this->nit
                    ));

                    // dd($sincronizacionTipoMetodoPagos);

                    if($sincronizacionTipoMetodoPagos->estado === "success"){
                        if($sincronizacionTipoMetodoPagos->resultado->RespuestaListaParametricas->transaccion){
                            $listaCodigos = $sincronizacionTipoMetodoPagos->resultado->RespuestaListaParametricas->listaCodigos;

                            foreach ($listaCodigos as $key => $value) {
                                $tipoMetodopago = TipoMetodoPago::where('tipo_clasificador', $value->codigoClasificador)
                                                            ->first();

                                if(is_null($tipoMetodopago)){
                                    $tipoMetodopago                      = new TipoMetodoPago();
                                    $tipoMetodopago->usuario_creador_id  = Auth::user()->id;
                                    $tipoMetodopago->tipo_clasificador  = $value->codigoClasificador;
                                    $tipoMetodopago->descripcion         = $value->descripcion;
                                }else{
                                    $tipoMetodopago->usuario_modificador_id  = Auth::user()->id;
                                    $tipoMetodopago->descripcion         = $value->descripcion;
                                }
                                $tipoMetodopago->save();
                            }
                            $data = Respuesta::success(null, "SINCRONIZACION EXITOSA!");
                        }else{
                            $data = Respuesta::error(null, "ERROR AL SINCRONIZAR!");
                        }
                    }else{
                        $data = Respuesta::error(null, "ERROR AL SINCRONIZAR!");
                    }

                }else{
                    $data = Respuesta::error(null, "NO SE ENCONTRO UN SUCURSAL ACTIVO!");
                }
            }else{
                $data = Respuesta::error(null, "NO SE ENCONTRO UN NIT ACTIVO!");
            }
        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;

    }

    public function ajaxListadoTipoMoneda(Request $request){
        if($request->ajax()){

            $tipoMonedas = TipoMoneda::all();
            $valores = [
                'listado' => view('sincronizacion.ajaxListadoTipoMoneda')->with(compact('tipoMonedas'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "No existe");
        }

        return $data;
    }

    public function sincronizarTipoMoneda(Request $request){
        if($request->ajax()){

            $nit = Nit::first();
            if($nit){

                $this->inicializarVariables($nit);
                $usuario = Auth::user();
                $sucusal = $nit->sucursales()->first();

                if($sucusal){

                    // $puntoVenta = PuntoVenta::find($usuario->punto_venta_id);
                    $puntoVenta = $sucusal->puntoVentas()->first();

                    $cuisModelo = new Cuis();

                    $cuis       = $cuisModelo->cuisVigente($puntoVenta->sucursal->id, $puntoVenta->id, $this->codigo_ambiente);

                    $urlApiServicioSiat = new UrlApiServicio();
                    $UrlSincronizacion  = $urlApiServicioSiat->getUrlSincronizacion($this->codigo_ambiente, $this->codigo_modalidad);

                    $siat = app(SiatController::class);
                    $sincronizacionTipoMoneda   = json_decode($siat->sincronizarParametricaTipoMoneda(
                        $this->api_token,
                        $UrlSincronizacion->url_servicio,
                        $this->codigo_ambiente,
                        $puntoVenta->codigo,
                        $this->codigo_sistema,
                        $puntoVenta->sucursal->codigo_sucursal,
                        $cuis->codigo,
                        $this->nit
                    ));

                    // dd($sincronizacionTipoMoneda);

                    if($sincronizacionTipoMoneda->estado === "success"){
                        if($sincronizacionTipoMoneda->resultado->RespuestaListaParametricas->transaccion){
                            $listaCodigos = $sincronizacionTipoMoneda->resultado->RespuestaListaParametricas->listaCodigos;

                            foreach ($listaCodigos as $key => $value) {
                                $tipoMoneda = TipoMoneda::where('tipo_clasificador', $value->codigoClasificador)
                                                            ->first();

                                if(is_null($tipoMoneda)){
                                    $tipoMoneda                      = new TipoMoneda();
                                    $tipoMoneda->usuario_creador_id  = Auth::user()->id;
                                    $tipoMoneda->tipo_clasificador  = $value->codigoClasificador;
                                    $tipoMoneda->descripcion         = $value->descripcion;
                                }else{
                                    $tipoMoneda->usuario_modificador_id  = Auth::user()->id;
                                    $tipoMoneda->descripcion         = $value->descripcion;
                                }
                                $tipoMoneda->save();
                            }
                            $data = Respuesta::success(null, "SINCRONIZACION EXITOSA!");
                        }else{
                            $data = Respuesta::error(null, "ERROR AL SINCRONIZAR!");
                        }
                    }else{
                        $data = Respuesta::error(null, "No existe");
                    }
                }else{
                    $data = Respuesta::error(null, "NO SE ENCONTRO UN SUCURSAL ACTIVO!");
                }
            }else{
                $data = Respuesta::error(null, "NO SE ENCONTRO UN NIT ACTIVO!");
            }
        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function ajaxListadoMotivoAnulacion(Request $request){
        if($request->ajax()){

            $motivoAnulaciones = MotivoAnulacion::all();
            $valores = [
                'listado' => view('sincronizacion.ajaxListadoMotivoAnulacion')->with(compact('motivoAnulaciones'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "No existe");
        }

        return $data;
    }

    public function sincronizarMotivoAnulacion(Request $request){
        if($request->ajax()){

            $nit = Nit::first();

            if($nit){

                $this->inicializarVariables($nit);
                $usuario = Auth::user();
                $sucusal = $nit->sucursales()->first();

                if($sucusal){
                    // $puntoVenta = PuntoVenta::find($usuario->punto_venta_id);
                    $puntoVenta = $sucusal->puntoVentas()->first();
                    $cuisModelo = new Cuis();

                    $cuis       = $cuisModelo->cuisVigente($puntoVenta->sucursal->id, $puntoVenta->id, $this->codigo_ambiente);

                    $urlApiServicioSiat = new UrlApiServicio();
                    $UrlSincronizacion  = $urlApiServicioSiat->getUrlSincronizacion($this->codigo_ambiente, $this->codigo_modalidad);

                    $siat = app(SiatController::class);
                    $sincronizacionMotivoAnulacion   = json_decode($siat->sincronizarParametricaMotivoAnulacion(
                        $this->api_token,
                        $UrlSincronizacion->url_servicio,
                        $this->codigo_ambiente,
                        $puntoVenta->codigo,
                        $this->codigo_sistema,
                        $puntoVenta->sucursal->codigo_sucursal,
                        $cuis->codigo,
                        $this->nit
                    ));

                    // dd($sincronizacionMotivoAnulacion);

                    if($sincronizacionMotivoAnulacion->estado === "success"){
                        if($sincronizacionMotivoAnulacion->resultado->RespuestaListaParametricas->transaccion){
                            $listaCodigos = $sincronizacionMotivoAnulacion->resultado->RespuestaListaParametricas->listaCodigos;
                            foreach ($listaCodigos as $key => $value) {
                                $motivoAnulacion = MotivoAnulacion::where('codigo_clasificador', $value->codigoClasificador)
                                                            ->first();
                                if(is_null($motivoAnulacion)){
                                    $motivoAnulacion                     = new MotivoAnulacion();
                                    $motivoAnulacion->usuario_creador_id = Auth::user()->id;
                                    $motivoAnulacion->codigo_clasificador  = $value->codigoClasificador;
                                    $motivoAnulacion->descripcion        = $value->descripcion;
                                }else{
                                    $motivoAnulacion->usuario_modificador_id = Auth::user()->id;
                                    $motivoAnulacion->descripcion            = $value->descripcion;
                                }
                                $motivoAnulacion->save();
                            }
                            // $data['estado'] = 'success';
                            // $data['msg']    = 'SINCRONIZACION EXITOSA!';
                            $data = Respuesta::success(null, "SINCRONIZACION EXITOSA!");
                        }else{
                            // $data['estado'] = 'error';
                            // $data['msg'] = 'ERROR AL SINCRONIZAR!';
                            $data = Respuesta::error(null, "ERROR AL SINCRONIZAR!");
                        }
                    }else{
                        // $data['text']   = 'No existe';
                        // $data['estado'] = 'error';
                        $data = Respuesta::error(null, "No existe");
                    }

                }else{
                    $data = Respuesta::error(null, "NO SE ENCONTRO UN SUCURSAL ACTIVO!");
                }
            }else{
                $data = Respuesta::error(null, "NO SE ENCONTRO UN NIT ACTIVO!");
            }
        }else{
            // $data['text']   = 'No existe';
            // $data['estado'] = 'error';
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function ajaxListadoEventoSignificativo(Request $request){
        if($request->ajax()){

            $eventoSignificativo = TipoEventoSignificativo::all();
            $valores = [
                'listado' => view('sincronizacion.ajaxListadoEventoSignificativo')->with(compact('eventoSignificativo'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "No existe");
        }

        return $data;
    }

    public function sincronizarEventoSignificativo(Request $request){
        if($request->ajax()){

            $nit = Nit::first();

            if($nit){

                $this->inicializarVariables($nit);
                $usuario = Auth::user();
                $sucusal = $nit->sucursales()->first();
                if($sucusal){
                    // $puntoVenta = PuntoVenta::find($usuario->punto_venta_id);
                    $puntoVenta = $sucusal->puntoVentas()->first();

                    $cuisModelo = new Cuis();

                    $cuis       = $cuisModelo->cuisVigente($puntoVenta->sucursal->id, $puntoVenta->id, $this->codigo_ambiente);

                    $urlApiServicioSiat = new UrlApiServicio();
                    $UrlSincronizacion  = $urlApiServicioSiat->getUrlSincronizacion($this->codigo_ambiente, $this->codigo_modalidad);

                    $siat = app(SiatController::class);
                    $sincronizacionEventoSignificativo   = json_decode($siat->sincronizarParametricaEventosSignificativos(
                        $this->api_token,
                        $UrlSincronizacion->url_servicio,
                        $this->codigo_ambiente,
                        $puntoVenta->codigo,
                        $this->codigo_sistema,
                        $puntoVenta->sucursal->codigo_sucursal,
                        $cuis->codigo,
                        $this->nit
                    ));

                    if($sincronizacionEventoSignificativo->estado === "success"){
                        if($sincronizacionEventoSignificativo->resultado->RespuestaListaParametricas->transaccion){
                            $listaCodigos = $sincronizacionEventoSignificativo->resultado->RespuestaListaParametricas->listaCodigos;
                            foreach ($listaCodigos as $key => $value) {
                                $eventoSignificativo = TipoEventoSignificativo::where('codigo_clasificador', $value->codigoClasificador)
                                                            ->first();
                                if(is_null($eventoSignificativo)){
                                    $eventoSignificativo                      = new TipoEventoSignificativo();
                                    $eventoSignificativo->usuario_creador_id  = Auth::user()->id;
                                    $eventoSignificativo->codigo_clasificador = $value->codigoClasificador;
                                    $eventoSignificativo->descripcion         = $value->descripcion;
                                }else{
                                    $eventoSignificativo->usuario_modificador_id = Auth::user()->id;
                                    $eventoSignificativo->descripcion            = $value->descripcion;
                                }
                                $eventoSignificativo->save();
                            }
                            $data = Respuesta::success(null, "SINCRONIZACION EXITOSA!");
                        }else{
                            $data = Respuesta::error(null, "ERROR AL SINCRONIZAR!");
                        }
                    }else{
                        $data = Respuesta::error(null, "No existe");
                    }
                }else{
                    $data = Respuesta::error(null, "NO SE ENCONTRO UN SUCURSAL ACTIVO!");
                }
            }else{
                $data = Respuesta::error(null, "NO SE ENCONTRO UN NIT ACTIVO!");
            }
        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    // FUNCIONES PRIVADAS
    private function inicializarVariables($nit){
        $this->codigo_ambiente  = $nit->codigo_ambiente;
        $this->codigo_modalidad = $nit->codigo_modalidad;
        $this->api_token        = "apikey: TokenApi ".$nit->api_key;
        $this->codigo_sistema   = $nit->codigo_sistema;
        $this->nit              = $nit->numero;
    }
}
