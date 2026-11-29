<?php

namespace App\Http\Controllers;

use App\Models\Localidad;
use App\Models\Nit;
use App\Models\PuntoVenta;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\User;
use App\Utils\Respuesta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /* NUEVAS FUNCIONALIDADES */
    public function listado()
    {
        $usuario = Auth::user();
        if (in_array($usuario->rol_id, [1])) {
            $sucursales =  Sucursal::where('tipo', 'VENTA')->get();
        } else {
            $sucursales =  Sucursal::where('id', $usuario->puntoVenta->sucursal_id)->get();
        }
        $roles = Rol::all();
        return view('user.listado')->with(compact(['roles', 'sucursales']));
    }

    public function ajaxListado(Request $request)
    {
        if ($request->ajax()) {

            $user = Auth::user();
            if (in_array($user->rol_id, [1])) {
                $usuarios = User::with('puntoVenta')->get();
            } else {
                $usuarios =  User::with('puntoVenta')
                    ->whereHas('puntoVenta', function ($query) use ($user) {
                        $query->where('sucursal_id', $user->puntoVenta->sucursal_id);
                    })
                    ->where('rol_id', '!=', 1)
                    ->get();
            }

            $valores = [
                'listado' => view('user.ajaxListado')->with(compact('usuarios'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function guardarUsuario(Request $request)
    {
        //TODO: adicionar localidad_id del usuario
        if ($request->ajax()) {

            $request->validate([
                'nombres' => 'required',
                'ap_paterno' => 'required',
                'ap_materno' => 'required',
                'cedula' => 'required',
                'direccion' => 'required',
                'email' => 'required',
                'celular' => 'required',
                'rol_id' => 'required|exists:roles,id,deleted_at,NULL',
                // 'punto_venta_id' => 'required',
                'sucursal_id' => 'required',
            ]);

            $id             = $request->input('id');
            $nombres        = $request->input('nombres');
            $ap_paterno     = $request->input('ap_paterno');
            $ap_materno     = $request->input('ap_materno');
            $cedula         = $request->input('cedula');
            $direccion      = $request->input('direccion');
            $email          = $request->input('email');
            $celular        = $request->input('celular');
            $rol_id         = $request->input('rol_id');
            $sucursal_id    = $request->input('sucursal_id');
            //$punto_venta_id = $request->input('punto_venta_id');
            $usuarioLoguado = Auth::user();

            if ($id == 0) {
                $request->validate([
                    'cedula' => 'unique:users,cedula'
                ]);
                $usuario                     = new User();
                $usuario->usuario_creador_id = $usuarioLoguado->id;
                $usuario->password           = Hash::make($cedula);
            } else {
                if ($existe = User::where('cedula', $cedula)->where('id', '!=', $id)->first()) {
                    $request->validate([
                        'cedula' => 'unique:users,cedula'
                    ]);
                }
                $usuario = User::findOrFail($id);
                abort_if($usuarioLoguado->rol_id != 1 && ($usuario->rol_id == 1 || $usuario->rol?->nombre === 'CAJERO'), 403);
                $usuario->usuario_modificador_id = $usuarioLoguado->id;
            }

            $usuario->nombres = $nombres;
            $usuario->ap_paterno = $ap_paterno;
            $usuario->ap_materno = $ap_materno;
            $usuario->cedula = $cedula;
            $usuario->direccion = $direccion;
            $usuario->email = $email;
            $usuario->celular = $celular;
            abort_if($usuarioLoguado->rol_id != 1 && (int) $rol_id === 1, 403);
            $usuario->rol_id = $rol_id;
            $usuario->name = $nombres.' '.$ap_paterno.' '.$ap_materno;
            if ($punto = PuntoVenta::where('sucursal_id', $sucursal_id)->first()) {
                $usuario->punto_venta_id = $punto->id;
                $data = \Illuminate\Support\Facades\DB::transaction(function () use ($usuario, $punto, $rol_id, $usuarioLoguado) {
                    $rol = \App\Models\Rol::findOrFail($rol_id);
                    if ($rol->nombre === 'CAJERO') {
                        abort_unless($usuarioLoguado->rol_id == 1, 403);
                        \App\Models\Sucursal::whereKey($punto->sucursal_id)->lockForUpdate()->firstOrFail();
                        $duplicado = User::where('rol_id', $rol->id)->where('id', '!=', $usuario->id ?? 0)
                            ->whereHas('puntoVenta', fn ($query) => $query->where('sucursal_id', $punto->sucursal_id))->exists();
                        if ($duplicado) {
                            return Respuesta::error(null, 'La sucursal ya tiene un cajero asignado.');
                        }
                    }
                    $usuario->save();
                    if ($rol->nombre === 'CAJERO') {
                        $caja = (new \App\Models\Caja)->sacaCajaVigente($punto->sucursal_id);
                        if ($caja) {
                            $caja = \App\Models\Caja::where('estado', 'Abierta')->lockForUpdate()->find($caja->id);
                            if ($caja) {
                                $caja->update(['usuario_id' => $usuario->id, 'usuario_modificador_id' => $usuarioLoguado->id]);
                            }
                        }
                    }

                    return Respuesta::success(null, 'Datos guardados correctamente.');
                });
            } else {
                $data = Respuesta::error(null, "No existe la punto venta del usauario, revisar.");
            }
        } else {
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function eliminarUsuario(Request $request)
    {
        if ($request->ajax()) {

            $id = $request->input('id');
            $usuarioLogueado = Auth::user();

            $usuario = User::findOrFail($id);
            abort_if($usuarioLogueado->rol_id != 1 && ($usuario->rol_id == 1 || $usuario->rol?->nombre === 'CAJERO'), 403);
            $usuario->usuario_eliminador_id = $usuarioLogueado->id;
            $usuario->save();

            User::destroy($id);

            $data = Respuesta::success(null, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function resetPassword(Request $request)
    {
        if ($request->ajax()) {
            $request->validate([
                'usuario_id' => 'required|exists:users,id',
                'password' => 'required|min:6|confirmed',
            ]);

            $usuario_id = $request->usuario_id;
            $password = $request->password;

            $usuario = User::findOrFail($usuario_id);
            abort_if($request->user()->rol_id != 1 && ($usuario->rol_id == 1 || $usuario->rol?->nombre === 'CAJERO'), 403);
            $usuario->password = Hash::make($password);
            $usuario->save();

            $data = Respuesta::success(null, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function buscarPuntoVentas(Request $request)
    {

        if ($request->ajax()) {

            $sucursal = $request->input('sucursal');

            $puntosVentas = PuntoVenta::where('sucursal_id', $sucursal)->get();

            $selectHeader = '<select class="form-control form-control-sm" name="punto_venta_id" required><option value="">Seleccione un punto venta</option>';
            $selectBody = '';
            $selectfotter = '</select>';
            foreach ($puntosVentas as $key => $puntoVenta)
                $selectBody = $selectBody . '<option value="' . $puntoVenta->id . '">' . $puntoVenta->nombre . '</option>';

            $valores = [
                'select' => $selectHeader . $selectBody . $selectfotter
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function otorgarNitVenta(Request $request)
    {

        if ($request->ajax()) {

            $usuario_id    = $request->input('usuario');
            $usuario       = User::find($usuario_id);
            $nist          = Nit::all();
            $nit_asignados = json_decode($usuario->nit_asignados, true) ?? [];

            $checks = '
                <input type="hidden" id="usuario_id_nits" name="usuario_id_nits" value="' . $usuario->id . '">
            ';

            foreach ($nist as $key => $nit) {

                $checked = in_array((string)$nit->id, $nit_asignados) ? 'checked' : '';

                $checks .= '
                        <div class="form-check">
                            <input class="form-check-input" ' . $checked . ' type="checkbox" name="nit_asignados[]" value="' . $nit->id . '" id="' . $nit->numero . '_flexCheckDefault" />
                            <label class="form-check-label" for="' . $nit->numero . '_flexCheckDefault">
                                ' . $nit->numero . '
                            </label>
                        </div>
                        <br>';
            }

            $valores = [
                'checks' => $checks
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function guardarAsignacionNit(Request $request)
    {

        if ($request->ajax()) {

            // dd($request->all());
            $usuario_id = $request->input('usuario_id_nits');
            $nits = $request->input('nit_asignados');

            $usuario = User::find($usuario_id);
            $usuario->nit_asignados = $nits;
            $usuario->save();

            $data = Respuesta::success(null, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }
}
