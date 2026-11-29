<?php

namespace App\Http\Controllers;

use App\Models\Caja;
use App\Models\Pago;
use App\Models\Sucursal;
use App\Models\User;
use App\Utils\Respuesta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PDF;

class CajaController extends Controller
{
    public function listado(Request $request){

        $usuario = Auth::user();
        $puntoVenta = $usuario->punto_venta;
        $sucursal = $puntoVenta->sucursal;

        $caja = new Caja();
        $cajaAbierta = $caja->sacaCajaVigente($sucursal->id);

        if ($usuario->rol_id == 1)
            $sucursales              = Sucursal::all();
        else
            $sucursales              = Sucursal::where('id', $usuario->punto_venta->sucursal->id)->get();

        $fechaIni        = date('Y-m-d');
        $fechaFin        = date('Y-m-d');

        $usuarios = User::all();

        return view('caja.listado')->with(compact('cajaAbierta', 'usuario', 'sucursales', 'fechaIni', 'fechaFin', 'usuarios'));
    }

    public function ajaxListado(Request $request){
        if($request->ajax()){

            $sucursal_id = $request->input('sucursal_id');
            $fecha_ini   = $request->input('fecha_ini');
            $fecha_fin   = $request->input('fecha_fin');

            $query = Caja::select();

            if ($sucursal_id != null) {
                $sucursal      = Sucursal::find($sucursal_id);
                $puntoVentasId = $sucursal->puntoVentas->pluck('id')->toArray();
                $query->whereIn('punto_venta_id', $puntoVentasId);
            }

            if ($fecha_ini != null && $fecha_fin != null) {
                $query->where('created_at', '>=', $fecha_ini . ' 00:00:00')
                    ->where('created_at', '<=', $fecha_fin . ' 23:59:59');
            }

            $cajas = $query->orderBy('id', 'desc')->get();

            $valores = [
                'listado' => view('caja.ajaxListado')->with(compact('cajas'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function guardarAperturaCaja(Request $request){
        if($request->ajax()){

            $usuario = Auth::user();
            $usuario_id     = $request->input('usuario_id');
            $monto_apertura = $request->input('monto_apertura');
            $descripcion    = $request->input('descripcion');

            $caja                     = new Caja();
            $caja->usuario_creador_id = $usuario->id;
            $caja->usuario_id         = $usuario_id;
            $caja->punto_venta_id     = $usuario->punto_venta_id;
            $caja->fecha_apertura     = date('Y-m-d H:i:s');
            $caja->monto_apertura     = $monto_apertura;
            $caja->descripcion        = $descripcion;
            $caja->estado             = 'Abierta';
            $caja->save();

            $pago                     = new Pago();
            $pago->usuario_creador_id = $usuario->id;
            $pago->caja_id            = $caja->id;
            $pago->punto_venta_id     = $usuario->punto_venta_id;
            $pago->monto              = $monto_apertura;
            $pago->fecha              = date('Y-m-d H:i:s');
            $pago->descripcion        = $descripcion;
            $pago->apertura_caja      = 'Si';
            $pago->tipo_pago          = 'EFECTIVO';
            $pago->estado             = 'INGRESO';
            $pago->save();

            $data = Respuesta::success(null, "Datos obtenidos correctamente");
        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function guardarCerrarCaja(Request $request){

        if($request->ajax()){

            $usuario            = Auth::user();
            $usuario_id_cierre  = $request->input('usuario_id_cierre');
            $caja_id_cierre     = $request->input('caja_id_cierre');
            $monto_cierre       = $request->input('monto_cierre');
            $descripcion_cierre = $request->input('descripcion_cierre');

            $cajaAperturada = Caja::where('id', $caja_id_cierre)
                                    ->where('estado', 'Abierta')
                                    ->first();

            if($cajaAperturada){

                $totalEfectivo = Pago::where('estado', 'INGRESO')
                                    ->where('tipo_pago', 'EFECTIVO')
                                    ->where('caja_id', $cajaAperturada->id)
                                    ->where('apertura_caja', 'No')
                                    ->sum('monto');

                $totalQr = Pago::where('estado', 'INGRESO')
                                ->where('tipo_pago', 'QR')
                                ->where('caja_id', $cajaAperturada->id)
                                ->where('apertura_caja', 'No')
                                ->sum('monto');

                $totalTramsferencia = Pago::where('estado', 'INGRESO')
                                            ->where('tipo_pago', 'TRANSFERENCIA')
                                            ->where('caja_id', $cajaAperturada->id)
                                            ->where('apertura_caja', 'No')
                                            ->sum('monto');


                $otrasSalidas = Pago::where('estado', 'SALIDA')
                                            ->where('tipo_pago', 'EFECTIVO')
                                            ->where('caja_id', $cajaAperturada->id)
                                            ->where('apertura_caja', 'No')
                                            ->sum('monto');

                $montoTotal     = $totalEfectivo + $totalQr + $totalTramsferencia;
                $montoAlContado = $montoTotal - $totalQr - $totalTramsferencia;
                $saldo          = $monto_cierre - $montoAlContado - $cajaAperturada->monto_apertura + $otrasSalidas;

                $cajaAperturada->usuario_modificador_id = $usuario->id;
                $cajaAperturada->fecha_cierre           = date('Y-m-d H:i:s');
                $cajaAperturada->monto_cierre           = $monto_cierre;
                $cajaAperturada->descripcion_cierre     = $descripcion_cierre;
                $cajaAperturada->total_venta            = $montoTotal;
                $cajaAperturada->venta_contado          = $montoAlContado;
                $cajaAperturada->total_qr               = $totalQr;
                $cajaAperturada->total_transferencia    = $totalTramsferencia;
                $cajaAperturada->estado                 = 'Cerrado';
                $cajaAperturada->saldo                  = $saldo;
                $cajaAperturada->save();

                $data = Respuesta::success(null, "Datos obtenidos correctamente");

            }else{
                $data = Respuesta::error(null, "No se encontro la caja o la caja esta en un estado cerrado");
            }
        }else{

            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;

    }

    public function generaExcelCaja(Request $request){

        if($request->ajax()){

            $sucursal_id = $request->input('sucursal_id');
            $fecha_ini   = $request->input('fecha_ini');
            $fecha_fin   = $request->input('fecha_fin');

            $query = Caja::select();

            if ($sucursal_id != null) {
                $sucursal      = Sucursal::find($sucursal_id);
                $puntoVentasId = $sucursal->puntoVentas->pluck('id')->toArray();
                $query->whereIn('punto_venta_id', $puntoVentasId);
            }

            if ($fecha_ini != null && $fecha_fin != null) {
                $query->where('created_at', '>=', $fecha_ini . ' 00:00:00')
                    ->where('created_at', '<=', $fecha_fin . ' 23:59:59');
            }

            $cajas = $query->orderBy('id', 'desc')->get();

            // generacion del excel
            $fileName = 'Cajas.xlsx';
            $libro = new Spreadsheet();
            $hoja = $libro->getActiveSheet();

            // Ajustar ancho de columnas
            $hoja->getColumnDimension('A')->setWidth(15); // Sucursal
            $hoja->getColumnDimension('B')->setWidth(25); // Usuario
            $hoja->getColumnDimension('C')->setWidth(25); // Descripcion
            $hoja->getColumnDimension('D')->setWidth(15); // Fecha
            $hoja->getColumnDimension('E')->setWidth(20); // Monto
            $hoja->getColumnDimension('F')->setWidth(15); // Fecha
            $hoja->getColumnDimension('G')->setWidth(20); // Monto
            $hoja->getColumnDimension('H')->setWidth(20); // Total
            $hoja->getColumnDimension('I')->setWidth(20); // Total
            $hoja->getColumnDimension('J')->setWidth(20); // Otro
            $hoja->getColumnDimension('K')->setWidth(20); // QR
            $hoja->getColumnDimension('L')->setWidth(20); // Tramsferencia
            $hoja->getColumnDimension('M')->setWidth(20); // Total
            $hoja->getColumnDimension('N')->setWidth(20); // Saldo
            $hoja->getColumnDimension('O')->setWidth(20); // Estado


            // Añadir datos a la hoja de cálculo
            $hoja->setCellValue('A1', "REPORTE CENTRALIZADO DE PAGOS");
            $hoja->setCellValue('A2', "LISTADO DE PAGOS");
            $hoja->setCellValue('A3', "FECHA DE REPORTE: ".date('d/m/Y H:i:s'));

            $hoja->setCellValue('A4', "SUCURSAL");
            $hoja->setCellValue('B4', "USUARIO");
            $hoja->setCellValue('C4', "DESCRIPCION");
            $hoja->setCellValue('D4', "FECHA APERTURA");
            $hoja->setCellValue('E4', "MONTO APERTURA");
            $hoja->setCellValue('F4', "FECHA CIERRE");
            $hoja->setCellValue('G4', "MONTO CIERRE");
            $hoja->setCellValue('H4', "TOTAL VENTA");
            $hoja->setCellValue('I4', "TOTAL CONTADO");
            $hoja->setCellValue('J4', "OTRO INGRESO");
            $hoja->setCellValue('K4', "QR");
            $hoja->setCellValue('L4', "TRANSFERENCIA");
            $hoja->setCellValue('M4', "TOTAL SALIDA");
            $hoja->setCellValue('N4', "SALDO");
            $hoja->setCellValue('O4', "ESTADO");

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

            $hoja->mergeCells('A1:O1');
            $hoja->mergeCells('A2:O2');
            $hoja->mergeCells('A3:O3');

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
            $hoja->getStyle('A4:O4')->applyFromArray($encabezadoStyle);

            $contadorInicio              = 5;

            foreach ($cajas  as $key => $caja) {

                $hoja->setCellValue('A' . $contadorInicio, $caja->puntoVenta->sucursal->nombre);
                $hoja->setCellValue('B' . $contadorInicio, $caja->usuario->name);
                $hoja->setCellValue('C' . $contadorInicio, $caja->descripcion);
                $hoja->setCellValue('D' . $contadorInicio, $caja->fecha_apertura);
                $hoja->setCellValue('E' . $contadorInicio, $caja->monto_apertura);
                $hoja->setCellValue('F' . $contadorInicio, $caja->fecha_cierre);
                $hoja->setCellValue('G' . $contadorInicio, $caja->monto_cierre);
                $hoja->setCellValue('H' . $contadorInicio, $caja->total_venta);
                $hoja->setCellValue('I' . $contadorInicio, $caja->venta_contado);
                $hoja->setCellValue('J' . $contadorInicio, $caja->otro_ingreso);
                $hoja->setCellValue('K' . $contadorInicio, $caja->total_qr);
                $hoja->setCellValue('L' . $contadorInicio, $caja->total_transferencia);
                $hoja->setCellValue('M' . $contadorInicio, $caja->total_salida);
                $hoja->setCellValue('N' . $contadorInicio, $caja->saldo);
                $hoja->setCellValue('O' . $contadorInicio, $caja->estado);

                $contadorInicio++;
            }

            // Aplicar bordes a las celdas de datos
            $hoja->getStyle('A5:O' . ($contadorInicio - 1))->applyFromArray([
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
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function generaPdfCaja(Request $request){

        if($request->ajax()){

            $sucursal_id = $request->input('sucursal_id');
            $fecha_ini   = $request->input('fecha_ini');
            $fecha_fin   = $request->input('fecha_fin');

            $query = Caja::select();

            if ($sucursal_id != null) {
                $sucursal      = Sucursal::find($sucursal_id);
                $puntoVentasId = $sucursal->puntoVentas->pluck('id')->toArray();
                $query->whereIn('punto_venta_id', $puntoVentasId);
            }

            if ($fecha_ini != null && $fecha_fin != null) {
                $query->where('created_at', '>=', $fecha_ini . ' 00:00:00')
                    ->where('created_at', '<=', $fecha_fin . ' 23:59:59');
            }

            $cajas = $query->orderBy('id', 'desc')->get();

             // Generar el PDF, configurando la orientación y el tamaño
            $pdf = PDF::loadView('caja.pdf.generaPdfCaja', compact('cajas'))
            ->setPaper('letter', 'landscape'); // 'letter' es tamaño carta, 'landscape' es horizontal

            // Forzar la descarga del PDF con un nombre específico
            return $pdf->download('reporte_cajas.pdf');

        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;

    }

    public function formularioEdicionCaja(Request $request){

        if($request->ajax()){

            // dd($request->all());

            $caja_editar_id             = $request->input('caja_editar_id');
            $usuario_apertura_id        = $request->input('usuario_apertura_id');
            $descripcion_apertura       = $request->input('descripcion_apertura');
            $usuario_cierre_id_edicion  = $request->input('usuario_cierre_id_edicion');
            $descripcion_cierre_edicion = $request->input('descripcion_cierre_edicion');
            $estado_caja                = $request->input('estado_caja');

            $caja                         = Caja::find($caja_editar_id);
            $caja->usuario_id             = $usuario_apertura_id;
            $caja->descripcion            = $descripcion_apertura;
            $caja->usuario_modificador_id = $usuario_cierre_id_edicion;
            $caja->descripcion_cierre     = $descripcion_cierre_edicion;
            $caja->estado                 = $estado_caja;
            $caja->save();

            $data = Respuesta::success(null, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;

    }
}
