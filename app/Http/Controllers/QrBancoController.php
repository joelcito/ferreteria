<?php

namespace App\Http\Controllers;

use App\Models\QrBanco;
use App\Utils\Respuesta;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class QrBancoController extends Controller
{
    public function listado(){
        return view('qrBanco.listado');
    }

    public function ajaxListado(Request $request){
        if($request->ajax()){
            $qrs = QrBanco::all();
            $valores = [
                'listado' => view('qrBanco.ajaxListado')->with(compact('qrs'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function guardarQr(Request $request){
        if($request->ajax()){

            $tipo_pago = $request->input('tipo_pago_pagado_recibo');

            if($tipo_pago == "QR"){
                $request->validate([
                    'banco' => 'required',
                    'imagen' => 'required|image|mimes:jpeg,png,jpg',
                    //'numero_cuenta' => 'required',
                ]);
            }else{
                $request->validate([
                    'tipo_pago_pagado_recibo' => 'required',
                ]);
            }

            $id = $request->input('id');

            $banco         = $request->input('banco');
            $imagen        = $request->input('imagen');
            $numero_cuenta = $request->input('numero_cuenta');
            $usuario       = Auth::user();

            if( $id == 0 ){
                $qr                     = new QrBanco();
                $qr->usuario_creador_id = $usuario->id;
            }else{
                $qr = QrBanco::find($id);
                $qr->usuario_modificador_id = $usuario->id;
            }

            $qr->banco         = $banco;
            $qr->numero_cuenta = $numero_cuenta;
            $qr->estado        = $tipo_pago;
            if($request->hasFile('imagen')){
                $imagen        = $request->file('imagen');
                $nombreArchivo = time() . '_' . Str::uuid() . '.' . $imagen->getClientOriginalExtension();
                $imagen->storeAs('imagenesQR', $nombreArchivo, 'public');
                $qr->imagen = $nombreArchivo;
            }
            $qr->save();

            $data = Respuesta::success(null, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function eliminarQr(Request $request){
        if($request->ajax()){

            $id = $request->input('id');
            $usuario = Auth::user();

            $qr = QrBanco::find($id);
            $qr->usuario_eliminador_id = $usuario->id;
            $qr->save();

            QrBanco::destroy($id);

            $data = Respuesta::success(null, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }
}
