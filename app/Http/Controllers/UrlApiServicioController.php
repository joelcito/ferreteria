<?php

namespace App\Http\Controllers;

use App\Utils\Respuesta;
use Illuminate\Http\Request;
use App\Models\UrlApiServicio;
use Illuminate\Support\Facades\Auth;

class UrlApiServicioController extends Controller
{
    public function listado(){
        return view('urlApiServicio.listado');
    }

    public function ajaxListado(Request $request){
        if($request->ajax()){
            $urls = UrlApiServicio::all();
            $valores = [
                'listado' => view('urlApiServicio.ajaxListado')->with(compact('urls'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function guardarUrlApiServicio(Request $request){
        if($request->ajax()){

            $request->validate([
                'ambiente' => 'required',
                'modalidad' => 'required',
                'nombre' => 'required',
                'url_servicio' => 'required',
            ]);

            $id = $request->input('id');

            $ambiente      = $request->input('ambiente');
            $modalidad      = $request->input('modalidad');
            $nombre      = $request->input('nombre');
            $url_servicio      = $request->input('url_servicio');
            $usuario     = Auth::user();

            if( $id == 0 ){
                $url                     = new UrlApiServicio();
                $url->usuario_creador_id = $usuario->id;
            }else{
                $url = UrlApiServicio::find($id);
                $url->usuario_modificador_id = $usuario->id;
            }

            $url->ambiente = $ambiente;
            $url->modalidad = $modalidad;
            $url->nombre = $nombre;
            $url->url_servicio = $url_servicio;
            $url->save();

            $data = Respuesta::success(null, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function eliminarUrlApiServicio(Request $request){
        if($request->ajax()){

            $id = $request->input('id');
            $usuario = Auth::user();

            $url = UrlApiServicio::find($id);
            $url->usuario_eliminador_id = $usuario->id;
            $url->save();

            UrlApiServicio::destroy($id);

            $data = Respuesta::success(null, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }
}
