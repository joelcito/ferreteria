<?php

namespace App\Http\Controllers;

use App\Models\Sucursal;
use App\Utils\Respuesta;
use App\Models\PuntoVenta;
use App\Models\UrlApiServicio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PuntoVentaController extends Controller
{
    public function listado(){
        $sucursales = Sucursal::where('tipo', 'FACTURACION')->get();

        return view('puntoVenta.listado')->with(compact(['sucursales']));
    }

    public function ajaxListado(Request $request){
        if($request->ajax()){
            $puntoVentas = PuntoVenta::with(['sucursal'])
                            ->whereHas('sucursal', function($query){
                                $query->where('tipo', 'FACTURACION');
                            })
                            ->get();
            $valores = [
                'listado' => view('puntoVenta.ajaxListado')->with(compact('puntoVentas'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function guardarPuntoVenta(Request $request){
        if($request->ajax()){

            $request->validate([
                //'sucursal_id' => 'required',
                'codigo' => 'required',
                'nombre' => 'required',
                'tipo' => 'required',
                'codigo_ambiente' => 'required',
            ]);

            $id = $request->input('id');

            $sucursal_id      = $request->input('sucursal_id');
            $codigo      = $request->input('codigo');
            $nombre      = $request->input('nombre');
            $tipo      = $request->input('tipo');
            $codigo_ambiente      = $request->input('codigo_ambiente');
            $usuario     = Auth::user();

            if( $id == 0 ){
                $puntoVenta                     = new PuntoVenta();
                $puntoVenta->usuario_creador_id = $usuario->id;
            }else{
                $puntoVenta = PuntoVenta::find($id);
                $puntoVenta->usuario_modificador_id = $usuario->id;
            }

            $puntoVenta->sucursal_id = $sucursal_id;
            $puntoVenta->codigo = $codigo;
            $puntoVenta->nombre = $nombre;
            $puntoVenta->tipo = $tipo;
            $puntoVenta->codigo_ambiente = $codigo_ambiente;
            $puntoVenta->save();

            $data = Respuesta::success(null, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function eliminarPuntoVenta(Request $request){
        if($request->ajax()){

            $id = $request->input('id');
            $usuario = Auth::user();

            $puntoVenta = PuntoVenta::find($id);
            $puntoVenta->usuario_eliminador_id = $usuario->id;
            $puntoVenta->save();

            PuntoVenta::destroy($id);

            $data = Respuesta::success(null, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

}
