<?php

namespace App\Http\Controllers;

use App\Utils\Respuesta;
use App\Models\Categoria;
use App\Models\SubCategoria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SubCategoriaController extends Controller
{
    public function listado(){
        $categorias = Categoria::all();

        return view('subCategoria.listado')->with(compact(['categorias']));
    }

    public function ajaxListado(Request $request){
        if($request->ajax()){
            $subcategorias = SubCategoria::with('categoria')->get();
            $valores = [
                'listado' => view('subCategoria.ajaxListado')->with(compact('subcategorias'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function guardarSubCategoria(Request $request){
        if($request->ajax()){

            $request->validate([
                'nombre' => 'required',
                'categoria_id' => 'required',
            ]);

            $id = $request->input('id');
            $nombre      = $request->input('nombre');
            $categoria_id = $request->input('categoria_id');
            $descripcion      = $request->input('descripcion');
            $usuario     = Auth::user();

            if( $id == 0 ){
                $sub                     = new SubCategoria();
                $sub->usuario_creador_id = $usuario->id;
            }else{
                $sub = SubCategoria::find($id);
                $sub->usuario_modificador_id = $usuario->id;
            }

            $sub->nombre = $nombre;
            $sub->categoria_id = $categoria_id;
            $sub->descripcion = $descripcion;
            $sub->save();

            $data = Respuesta::success(null, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function eliminarSubCategoria(Request $request){
        if($request->ajax()){

            $id = $request->input('id');
            $usuario = Auth::user();

            $sub = SubCategoria::find($id);
            $sub->usuario_eliminador_id = $usuario->id;
            $sub->save();

            SubCategoria::destroy($id);

            $data = Respuesta::success(null, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }
}
