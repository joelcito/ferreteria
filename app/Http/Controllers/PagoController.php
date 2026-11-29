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

        if ($request->ajax()) {

            $usuario     = Auth::user();
            $caja_id     = $request->input('caja_abierto_ingre_cerra');
            $monto       = $request->input('monto');
            $descripcion = $request->input('descripcion');
            $tipo = $request->input('tipo');


            $pago                     = new Pago();
            $pago->usuario_creador_id = $usuario->id;
            $pago->caja_id            = $caja_id;
            $pago->punto_venta_id     = $usuario->punto_venta_id;
            $pago->monto              = $monto;
            $pago->fecha              = date('Y-m-d H:i:s');
            $pago->descripcion        = $descripcion;
            $pago->apertura_caja      = "No";
            $pago->tipo_pago          = 'EFECTIVO';
            $pago->estado             = $tipo;

            $pago->save();
            $data = Respuesta::success(null, "Datos registrados correctamente");
        } else {
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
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
                    ->where('estado_pago', 'DEUDA')
                    ->whereNull('estado')
                    ->get();
            } else {
                $facturas = Factura::with(['cliente', 'sucursal'])
                    ->where('estado_pago', 'DEUDA')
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

            $factura = Factura::with(['cliente', 'sucursal'])->where('id', $factura_id)->first();
            $pagos = Pago::where('factura_id', $factura_id)
                ->where('estado', 'INGRESO')
                ->get();
            $pagado = Pago::where('factura_id', $factura_id)
                ->where('estado', 'INGRESO')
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
        if ($request->ajax()) {

            $request->validate([
                'factura_id' => 'required',
                'tipo_pago' => 'required',
                'importe_pago' => 'required',
                'saldo' => 'required',
            ]);

            $factura_id   = $request->input('factura_id');
            $tipo_pago    = $request->input('tipo_pago');
            $importe_pago = $request->input('importe_pago');
            $saldo        = $request->input('saldo');

            $usuario = Auth::user();
            $puntoVenta = $usuario->punto_venta;
            $sucursal = $puntoVenta->sucursal;
            $caja = new Caja();
            $cajaAbierta = $caja->sacaCajaVigente($sucursal->id);

            if ($importe_pago > 0 && $importe_pago <= $saldo) {
                $nuevo                     = new Pago();
                $nuevo->usuario_creador_id = $usuario->id;
                $nuevo->factura_id         = $factura_id;
                $nuevo->caja_id            = $cajaAbierta->id;
                $nuevo->punto_venta_id     = $usuario->punto_venta_id;
                $nuevo->monto              = $importe_pago;
                $nuevo->cambio             = 0;
                $nuevo->fecha              = date('Y-m-d H:i:s');
                $nuevo->descripcion        = 'VENTA';
                $nuevo->apertura_caja      = 'No';
                $nuevo->tipo_pago          = $tipo_pago;
                $nuevo->estado             = 'INGRESO';
                $nuevo->save();

                if (($saldo - $importe_pago) == 0) {
                    $factura = Factura::find($factura_id);
                    $factura->estado_pago = 'PAGADO';
                    $factura->save();
                }

                $data = Respuesta::success(null, "Datos obtenidos correctamente");
            } else {
                $data = Respuesta::error(null, "El monto ingresado supera al saldo pendiente");
            }
        } else {
            $data = Respuesta::error(null, "Error en registro de datos.");
        }
        return $data;
    }

    public function guardaEdicionPago(Request $request)
    {
        if ($request->ajax()) {

            $monto_pago               = $request->input('monto_pago');
            $pago_id                  = $request->input('pago_id');
            $descripcion_edicion_pago = $request->input('descripcion_edicion_pago');
            $usuario                  = Auth::user();

            $pago                         = Pago::find($pago_id);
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

            $pago        = Pago::find($pago_id);
            $usuario     = Auth::user();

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
