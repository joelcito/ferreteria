<?php

namespace App\Http\Controllers;

use App\Models\DependeActividad;
use App\Models\Nit;
use App\Models\ProductoServicio;
use App\Models\Sucursal;
use App\Utils\Respuesta;
use App\Models\PuntoVenta;
use App\Models\TipoPuntoVenta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NitController extends Controller
{
    public function listado(){

        return view('nit.listado');
    }

    public function ajaxListado(Request $request){
        if($request->ajax()){
            $nits = Nit::all();
            $valores = [
                'listado' => view('nit.ajaxListado')->with(compact('nits'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function guardarNit(Request $request){
        if($request->ajax()){

            $request->validate([
                'numero' => 'required',
                'razon_social' => 'required',
                'api_key' => 'required',
                'ciudad' => 'required',
                'municipio' => 'required',
                'codigo_ambiente' => 'required',
                'codigo_modalidad' => 'required',
                'codigo_sistema' => 'required',
                'cafc' => 'required',
                //'archivop12' => 'required',
                'contrasenia' => 'required',
            ]);

            $id = $request->input('id');

            $numero  = $request->input('numero');
            $razon_social  = $request->input('razon_social');
            $api_key  = $request->input('api_key');
            $ciudad  = $request->input('ciudad');
            $municipio  = $request->input('municipio');
            $codigo_ambiente  = $request->input('codigo_ambiente');
            $codigo_modalidad  = $request->input('codigo_modalidad');
            $codigo_sistema  = $request->input('codigo_sistema');
            $cafc  = $request->input('cafc');
            //$archivop12  = $request->input('archivop12');
            $contrasenia  = $request->input('contrasenia');
            $usuario = Auth::user();

            if( $id == 0 ){
                $request->validate([
                    'numero' => 'unique:nits,numero'
                ]);
                $nit                     = new Nit();
                $nit->usuario_creador_id = $usuario->id;
            }else{
                if( $existe = Nit::where('numero', $numero)->where('id', '!=', $id)->first() ){
                    $request->validate([
                        'numero' => 'unique:nits,numero'
                    ]);
                }
                $nit = Nit::find($id);
                $nit->usuario_modificador_id = $usuario->id;
            }

            $nit->numero = $numero;
            $nit->razon_social = $razon_social;
            $nit->api_key = $api_key;
            $nit->ciudad = $ciudad;
            $nit->municipio = $municipio;
            $nit->codigo_ambiente = $codigo_ambiente;
            $nit->codigo_modalidad = $codigo_modalidad;
            $nit->codigo_sistema = $codigo_sistema;
            $nit->cafc = $cafc;
            $nit->contrasenia = $contrasenia;
            $nit->save();

            $data = Respuesta::success(null, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function eliminarNit(Request $request){
        if($request->ajax()){

            $id = $request->input('id');
            $usuario = Auth::user();

            $nit = Nit::find($id);
            $nit->usuario_eliminador_id = $usuario->id;
            $nit->save();

            Nit::destroy($id);

            $data = Respuesta::success(null, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    //SUCURSALES
    public function listadoSucursales($id){
        $nit = Nit::find($id);

        $siat_tipo_ventas = TipoPuntoVenta::all();
        return view('nit.listadoSucursales')->with(compact(['nit', 'siat_tipo_ventas']));
    }

    public function ajaxListadoSucursales(Request $request){
        if($request->ajax()){
            $nit_id = $request->input('nit_id');
            $sucursales = Sucursal::where('nit_id', $nit_id)->get();
            $valores = [
                'listado' => view('nit.ajaxListadoSucursales')->with(compact('sucursales'))->render()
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
                'codigo_sucursal' => 'required|integer|min:0',
                'direccion' => 'required|string',
            ]);

            try {
                $nombre          = $request->input('nombre');
                $codigo_sucursal = $request->input('codigo_sucursal');
                $direccion       = $request->input('direccion');
                $sucursal_id     = $request->input('id');
                $nit_id     = $request->input('nit_id');
                $usuario         = Auth::user();

                if($sucursal_id == 0){
                    $sucursal                     = new Sucursal();
                    $sucursal->usuario_creador_id = $usuario->id;
                    $sucursal->nit_id = $nit_id;
                    if($sucursal->save()){
                        $punto_venta                     = new PuntoVenta();
                        $punto_venta->usuario_creador_id = Auth::user()->id;
                        $punto_venta->sucursal_id        = $sucursal->id;
                        $punto_venta->codigo             = 0;
                        $punto_venta->nombre             = "PRIMER PUNTO VENTA POR DEFECTO";
                        $punto_venta->tipo               = "VENTANILLA INICIAL POR DEFECTO";
                        $punto_venta->codigo_ambiente    = 2;
                        $punto_venta->save();
                    }
                }else{
                    $sucursal                         = Sucursal::find($sucursal_id);
                    $sucursal->usuario_modificador_id = $usuario->id;
                }

                $sucursal->nombre          = $nombre;
                $sucursal->codigo_sucursal = $codigo_sucursal;
                $sucursal->direccion       = $direccion;
                $sucursal->tipo       = 'FACTURACION';
                $sucursal->save();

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

    public function ajaxListadoProductoServicio(Request $request){
        if($request->ajax()){
            $nit_id = $request->input('nit_id');
            $prodServicios = ProductoServicio::where('nit_id', $nit_id)->get();
            $valores = [
                'listado' => view('nit.ajaxListadoProductoServicio')->with(compact('prodServicios'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function ajaxListadoActividadEconomica(Request $request){
        if($request->ajax()){
            $nit_id = $request->input('nit_id');
            $actividades = DependeActividad::where('nit_id', $nit_id)->get();
            $valores = [
                'listado' => view('nit.ajaxListadoActividadEconomica')->with(compact('actividades'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }


}
