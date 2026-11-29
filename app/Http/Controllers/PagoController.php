<?php

namespace App\Http\Controllers;

use App\Models\Caja;
use App\Models\Pago;
use App\Models\Factura;
use App\Models\Sucursal;
use App\Models\User;
use App\Utils\Respuesta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PDF;

class PagoController extends Controller
{
    public function listado(Request $request)
    {

        $usuario    = Auth::user();
        $puntoVenta = $usuario->punto_venta;
        $sucursal   = $puntoVenta->sucursal;

        // PARA VERIFICAR LA CAJA
        $caja            = new Caja();
        $cajaAbierta     = $caja->sacaCajaVigente($sucursal->id);

        // $sucursales      = Sucursal::where('tipo', 'VENTA')->get();
        // $usuarios        = User::all();

        if ($usuario->rol_id == 1) { //PARA ADMIN
            $sucursales              = Sucursal::all();
            $usuarios              = User::whereIn('rol_id', [2])->get();
        } elseif($usuario->rol_id == 6) { //PARA COLABORADOR
            $sucursales              = Sucursal::where('id', $usuario->punto_venta->sucursal->id)->get();
            $usuarios              = User::where('punto_venta_id', $usuario->punto_venta->id)->get();
        }else{ //PARA OTRO QUE NO SEA NI COLABORADOR NI ADMIN
            $sucursales              = Sucursal::where('id', $usuario->punto_venta->sucursal->id)->get();
            $usuarios              = User::where('id', $usuario->id)->get();
        }

        $fechaIni        = date('Y-m-d');
        $fechaFin        = date('Y-m-d');
        $cajasRangoFecha = $caja->sacarCajasRangoFechas($fechaIni, $fechaFin);

        return view('pago.listado')->with(compact('cajaAbierta', 'sucursales', 'fechaIni', 'fechaFin', 'cajasRangoFecha', 'usuarios'));
    }

    public function ajaxListado(Request $request)
    {
        if ($request->ajax()) {

            // dd($request->all());
            $sucursal_id = $request->input('sucursal_id');
            $fecha_ini   = $request->input('fecha_ini');
            $fecha_fin   = $request->input('fecha_fin');
            // $caja_id     = $request->input('caja_id');
            $usuario_id  = $request->input('usuario_id');

            $query = Pago::with('factura')->select();

            if ($sucursal_id != null) {
                $sucursal      = Sucursal::find($sucursal_id);
                $puntoVentasId = $sucursal->puntoVentas->pluck('id')->toArray();
                $query->whereIn('pagos.punto_venta_id', $puntoVentasId);
            }

            if ($fecha_ini != null && $fecha_fin != null) {
                $query->where('pagos.fecha', '>=', $fecha_ini . ' 00:00:00')
                    ->where('pagos.fecha', '<=', $fecha_fin . ' 23:59:59');
            }

            if (Auth::user()->rol_id != 1) {
                $query->where( 'pagos.punto_venta_id', Auth::user()->punto_venta_id );
            }

            if ($usuario_id != null) {
                $query->where('pagos.usuario_creador_id', $usuario_id);
            }

            // dd(
            //     $query->toSql(),
            //     $sucursal_id,
            //     $fecha_ini,
            //     $fecha_fin,
            //     $caja_id,
            //     $usuario_id
            // );

            $pagos = $query->orderBy('pagos.id', 'desc')->get();
            // $pagos = $query->orderBy('pagos.id', 'desc')->toSql();
            // dd($pagos, $puntoVentasId, $fecha_ini ,$fecha_fin);

            $valores = [
                'listado' => view('pago.ajaxListado')->with(compact('pagos'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function guardarTipoIngresoSalida(Request $request)
    {
        $datos = $request->validate([
            'monto' => 'required|numeric|decimal:0,2|min:0.01|max:9999999999.99',
            'descripcion' => 'required|string|max:255',
            'tipo' => 'required|in:INGRESO,SALIDA',
        ]);
        $usuario = $request->user();

        return DB::transaction(function () use ($usuario, $datos) {
            $vigente = (new Caja)->sacaCajaVigente($usuario->puntoVenta?->sucursal_id);
            $caja = Caja::where('estado', 'Abierta')->where('usuario_id', $usuario->id)->lockForUpdate()->find($vigente?->id);
            abort_unless($caja, 403, 'Solo el responsable de la caja abierta puede registrar movimientos.');

            Pago::create([
                'usuario_creador_id' => $usuario->id,
                'caja_id' => $caja->id,
                'punto_venta_id' => $usuario->punto_venta_id,
                'monto' => $datos['monto'],
                'fecha' => now(),
                'descripcion' => $datos['descripcion'],
                'apertura_caja' => 'No',
                'tipo_pago' => 'EFECTIVO',
                'estado' => $datos['tipo'],
            ]);

            return Respuesta::success(null, 'Movimiento registrado correctamente.');
        });
    }

    /*Cuentas por cobrar */
    public function listadoDeuda()
    {

        $usuario = Auth::user();
        $puntoVenta = $usuario->punto_venta;
        $sucursal = $puntoVenta->sucursal;

        // PARA VERIFICAR LA CAJA
        $caja = new Caja();
        $cajaAbierta = $caja->sacaCajaVigente($sucursal->id);

        return view('pago.listadoDeuda')->with(compact('cajaAbierta', 'usuario'));
    }

    public function ajaxListadoDeuda(Request $request)
    {
        if ($request->ajax()) {

            $user = Auth::user();
            if (in_array($user->rol_id, [1])) {
                $facturas = Factura::with(['cliente', 'sucursal'])
                    ->whereIn('estado_pago', ['PENDIENTE', 'DEUDA'])
                    ->whereNull('estado')
                    ->get();
            } else {
                $facturas = Factura::with(['cliente', 'sucursal'])
                    ->whereIn('estado_pago', ['PENDIENTE', 'DEUDA'])
                    ->whereNull('estado')
                    ->where('sucursal_id', $user->puntoVenta->sucursal_id)
                    ->get();
            }

            $valores = [
                'listado' => view('pago.ajaxListadoDeuda')->with(compact('facturas'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function ajaxFormPagoDeuda(Request $request)
    {
        if ($request->ajax()) {
            $factura_id = $request->input('factura_id');

            $factura = Factura::with(['cliente', 'sucursal'])
                ->where('sucursal_id', $request->user()->puntoVenta?->sucursal_id)
                ->whereIn('estado_pago', ['PENDIENTE', 'DEUDA'])->whereNull('estado')->findOrFail($factura_id);
            $pagos = Pago::where('factura_id', $factura_id)
                ->where('estado', 'INGRESO')->whereNull('fecha_anulacion')
                ->get();
            $pagado = Pago::where('factura_id', $factura_id)
                ->where('estado', 'INGRESO')->whereNull('fecha_anulacion')
                ->sum('monto');

            $valores = [
                'formulario' => view('pago.ajaxFormPagoDeuda')->with(compact('factura', 'pagos', 'pagado'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function guardarPagoDeuda(Request $request)
    {
        $datos = $request->validate([
            'factura_id' => 'required|integer',
            'tipo_pago' => 'required|in:EFECTIVO,QR,TRANSFERENCIA,TARJETA',
            'importe_pago' => 'required|numeric|decimal:0,2|min:0.01|max:9999999999.99',
        ]);
        $usuario = $request->user();
        $punto = $usuario->puntoVenta;
        abort_unless($punto, 422, 'El usuario necesita una sucursal.');

        return DB::transaction(function () use ($datos, $usuario, $punto) {
            $caja = (new Caja)->sacaCajaVigente($punto->sucursal_id);
            abort_unless($caja, 422, 'Abra la caja de la sucursal para cobrar.');
            $caja = Caja::where('estado', 'Abierta')->where('usuario_id', $usuario->id)->lockForUpdate()->find($caja->id);
            abort_unless($caja, 403, 'Solo el responsable de la caja abierta puede cobrar.');

            $factura = Factura::where('sucursal_id', $punto->sucursal_id)->whereNull('estado')
                ->whereIn('estado_pago', ['PENDIENTE', 'DEUDA'])->lockForUpdate()->findOrFail($datos['factura_id']);
            $saldo = round($factura->total - $factura->pagos()->where('estado', 'INGRESO')->whereNull('fecha_anulacion')->sum('monto'), 2);
            $monto = (float) $datos['importe_pago'];
            abort_if($monto > $saldo, 422, 'El monto supera el saldo pendiente.');

            $pago = new Pago;
            $pago->usuario_creador_id = $usuario->id;
            $pago->factura_id = $factura->id;
            $pago->caja_id = $caja->id;
            $pago->punto_venta_id = $punto->id;
            $pago->monto = $monto;
            $pago->cambio = 0;
            $pago->fecha = now();
            $pago->descripcion = 'VENTA';
            $pago->apertura_caja = 'No';
            $pago->tipo_pago = $datos['tipo_pago'];
            $pago->estado = 'INGRESO';
            $pago->save();

            $factura->estado_pago = $monto === $saldo ? 'PAGADO' : 'DEUDA';
            $factura->save();

            return Respuesta::success(null, 'Cobro registrado correctamente.');
        }, 3);
    }

    public function guardaEdicionPago(Request $request)
    {
        if ($request->ajax()) {

            $monto_pago               = $request->input('monto_pago');
            $pago_id                  = $request->input('pago_id');
            $descripcion_edicion_pago = $request->input('descripcion_edicion_pago');
            $usuario                  = Auth::user();

            $pago = Pago::findOrFail($pago_id);
            abort_if($pago->factura_id || $pago->apertura_caja === 'Si' || Caja::find($pago->caja_id)?->estado !== 'Abierta', 422, 'Este movimiento requiere una reversión registrada.');
            $pago->usuario_modificador_id = $usuario->id;
            $montoAntiguo                 = $pago->monto;
            $pago->monto                  = $monto_pago;

            $nuevoRegistro = [
                'usuario_modificador_id'     => $usuario->id,
                'usuario_modificador_nombre' => $usuario->nombres . " " . $usuario->ap_paterno . " " . $usuario->ap_materno,
                'descripcion'                => $descripcion_edicion_pago,
                'monto_anterior'             => $montoAntiguo,
                'monto_nuevo'                => $monto_pago,
                'fecha'                      => now()->format('d/m/Y H:i:s'),
            ];

            $datos = $pago->edicion;

            if (!$datos) {
                $datos = [];
            }

            if (is_string($datos)) {
                $datos = json_decode($datos, true);
            }

            $datos[]       = $nuevoRegistro;
            $pago->edicion = $datos;
            $pago->save();

            $data = Respuesta::success(null, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "Error en registro de datos.");
        }
        return $data;
    }

    public function eliminarPago(Request $request)
    {
        if ($request->ajax()) {

            $pago_id     = $request->input('pago');
            $descripcion = $request->input('descripcion');

            $pago = Pago::findOrFail($pago_id);
            abort_if($pago->factura_id || $pago->apertura_caja === 'Si' || Caja::find($pago->caja_id)?->estado !== 'Abierta', 422, 'Este movimiento requiere una reversión registrada.');
            $usuario = Auth::user();

            $pago->usuario_eliminador_id = $usuario->id;
            $pago->fecha_anulacion       = date('Y-m-d H:i:s');
            $pago->motivo_anulacion      = $descripcion;
            $pago->save();

            $data = Respuesta::success(null, "Se anulo con exito");
        } else {
            $data = Respuesta::error(null, "Error en registro de datos.");
        }
        return $data;
    }

    public function generaExcelPago(Request $request){

        if($request->ajax()){

            // dd($request->all());

            $sucursal_id = $request->input('sucursal_id');
            $fecha_ini   = $request->input('fecha_ini');
            $fecha_fin   = $request->input('fecha_fin');
            $usuario_id  = $request->input('usuario_id');

            $query = Pago::with('factura')->select();

            if ($sucursal_id != null) {
                $sucursal      = Sucursal::find($sucursal_id);
                $puntoVentasId = $sucursal->puntoVentas->pluck('id')->toArray();
                $query->whereIn('pagos.punto_venta_id', $puntoVentasId);
            }

            if ($fecha_ini != null && $fecha_fin != null) {
                $query->where('pagos.fecha', '>=', $fecha_ini . ' 00:00:00')
                    ->where('pagos.fecha', '<=', $fecha_fin . ' 23:59:59');
            }

            if (Auth::user()->rol_id != 1) {
                $query->where(
                    'pagos.punto_venta_id',
                    Auth::user()->punto_venta_id
                );
            }

            if ($usuario_id != null) {
                $query->where('pagos.usuario_creador_id', $usuario_id);
            }

            $pagos = $query->orderBy('pagos.id', 'desc')->get();

            // generacion del excel
            $fileName = 'Pagos.xlsx';
            $libro = new Spreadsheet();
            $hoja = $libro->getActiveSheet();

            // Ajustar ancho de columnas
            $hoja->getColumnDimension('A')->setWidth(15); // N°
            $hoja->getColumnDimension('B')->setWidth(25); // SUCURSAL
            $hoja->getColumnDimension('C')->setWidth(25); // FECHA
            $hoja->getColumnDimension('D')->setWidth(15); // DESCRIPCION
            $hoja->getColumnDimension('E')->setWidth(20); // TIPO PAGO
            $hoja->getColumnDimension('F')->setWidth(15); // FAC/REC
            $hoja->getColumnDimension('G')->setWidth(20); // MONTO EFECTIVO
            $hoja->getColumnDimension('H')->setWidth(20); // MONTO DEPOSITO
            $hoja->getColumnDimension('I')->setWidth(20); // ESTADO
            $hoja->getColumnDimension('J')->setWidth(20); // USUARIO
            $hoja->getColumnDimension('K')->setWidth(20); // VIGENCIA

            // Añadir datos a la hoja de cálculo
            $hoja->setCellValue('A1', "REPORTE CENTRALIZADO DE PAGOS");
            $hoja->setCellValue('A2', "LISTADO DE PAGOS");
            $hoja->setCellValue('A3', "FECHA DE REPORTE: ".date('d/m/Y H:i:s'));

            $hoja->setCellValue('A4', "N°");
            $hoja->setCellValue('B4', "SUCURSAL");
            $hoja->setCellValue('C4', "FECHA");
            $hoja->setCellValue('D4', "DESCRIPCION");
            $hoja->setCellValue('E4', "TIPO PAGO");
            $hoja->setCellValue('F4', "FAC/REC");
            $hoja->setCellValue('G4', "MONTO EFECTIVO");
            $hoja->setCellValue('H4', "MONTO DEPOSITO");
            $hoja->setCellValue('I4', "ESTADO");
            $hoja->setCellValue('J4', "USUARIO");
            $hoja->setCellValue('K4', "VIGENCIA");

            $encabezadoStyle = [
                'font' => [
                    'bold' => true,
                    'size' => 12,
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ];

            $hoja->mergeCells('A1:K1');
            $hoja->mergeCells('A2:K2');
            $hoja->mergeCells('A3:K3');

            $hoja->getStyle('A1')->applyFromArray($encabezadoStyle);
            $hoja->getStyle('A2')->applyFromArray($encabezadoStyle);
            $hoja->getStyle('A3')->applyFromArray($encabezadoStyle);

            // Aplicar márgenes y formato a los encabezados
            $encabezadoStyle = [
                'font' => [
                    'bold' => true,
                    'size' => 12,
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    ],
                ],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => [
                        'argb' => 'FFFFE0B2', // Color de fondo
                    ],
                ],
            ];
            $hoja->getStyle('A4:K4')->applyFromArray($encabezadoStyle);

            $contadorInicio              = 5;

            foreach ($pagos  as $key => $pago) {

                $hoja->setCellValue('A' . $contadorInicio, ($key + 1));
                $hoja->setCellValue('B' . $contadorInicio, $pago->puntoVenta->sucursal->nombre);
                $hoja->setCellValue('C' . $contadorInicio, $pago->fecha);
                $hoja->setCellValue('D' . $contadorInicio, $pago->descripcion);
                $hoja->setCellValue('E' . $contadorInicio, $pago->tipo_pago);
                $hoja->setCellValue('F' . $contadorInicio, $pago->factura ? ($pago->factura->facturado == "Si" ? $pago->factura->numero_factura : $pago->factura->numero_recibo) : "");

                if($pago->estado === 'INGRESO')
                    $m = ($pago->tipo_pago === 'EFECTIVO') ?$pago->monto : 0;
                elseif($pago->estado === 'SALIDA')
                    $m = ($pago->tipo_pago === 'EFECTIVO') ?$pago->monto : 0;

                $hoja->setCellValue('G' . $contadorInicio, $m);

                if($pago->estado === 'INGRESO')
                    $m1 = ($pago->tipo_pago === 'TRANSFERENCIA' || $pago->tipo_pago === 'QR') ?$pago->monto : 0;
                elseif($pago->estado === 'SALIDA')
                    $m1 = ($pago->tipo_pago === 'TRANSFERENCIA' || $pago->tipo_pago === 'QR') ?$pago->monto : 0;

                $hoja->setCellValue('H' . $contadorInicio, $m1);

                $hoja->setCellValue('I' . $contadorInicio, $pago->estado);
                $hoja->setCellValue('J' . $contadorInicio, $pago->usuario->name);
                $hoja->setCellValue('K' . $contadorInicio, is_null($pago->fecha_anulacion) ? 'Vigente' : 'Anulado' );

                $contadorInicio++;
            }

            // Aplicar bordes a las celdas de datos
            $hoja->getStyle('A5:K' . ($contadorInicio - 1))->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    ],
                ],
            ]);

            // Establecer los encabezados para forzar la descarga
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="' . $fileName . '"');
            header('Cache-Control: max-age=0');

            // Guardar el archivo
            $writer = new Xlsx($libro);
            $writer->save('php://output');
            exit;

        }else{
            $data = Respuesta::error(null, "Error en registro de datos.");
        }
        return $data;
    }

    public function generaPdfPago(Request $request){

        if($request->ajax()){

            $sucursal_id = $request->input('sucursal_id');
            $fecha_ini   = $request->input('fecha_ini');
            $fecha_fin   = $request->input('fecha_fin');
            $usuario_id  = $request->input('usuario_id');

            $query = Pago::with(['factura', 'usuario', 'puntoVenta.sucursal'])->whereNull('pagos.fecha_anulacion');

            if ($sucursal_id != null) {
                $sucursal      = Sucursal::find($sucursal_id);
                $puntoVentasId = $sucursal->puntoVentas->pluck('id')->toArray();
                $query->whereIn('pagos.punto_venta_id', $puntoVentasId);
            }

            if ($fecha_ini != null && $fecha_fin != null) {
                $query->where('pagos.fecha', '>=', $fecha_ini . ' 00:00:00')
                    ->where('pagos.fecha', '<=', $fecha_fin . ' 23:59:59');
            }

            if (Auth::user()->rol_id != 1) {
                $query->where(
                    'pagos.punto_venta_id',
                    Auth::user()->punto_venta_id
                );
            }

            if ($usuario_id != null) {
                $query->where('pagos.usuario_creador_id', $usuario_id);
            }

            $pagos = $query->orderBy('pagos.fecha')->orderBy('pagos.id')->get();

            // Generar el PDF, configurando la orientación y el tamaño
            $pdf = PDF::loadView('pago.pdf.generaPdfPago', compact('pagos'))
            ->setPaper('letter', 'landscape'); // 'letter' es tamaño carta, 'landscape' es horizontal

            // Forzar la descarga del PDF con un nombre específico
            return $pdf->download('reporte_pagos.pdf');
        }else{
            $data = Respuesta::error(null, "Error en registro de datos.");
        }
        return $data;
    }
}
