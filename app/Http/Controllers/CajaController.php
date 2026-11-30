<?php

namespace App\Http\Controllers;

use App\Models\Caja;
use App\Models\Pago;
use App\Models\Sucursal;
use App\Models\User;
use App\Utils\Respuesta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

            $query = Caja::query()->when($request->user()->rol_id != 1, fn ($query) => $query->whereHas('puntoVenta', fn ($punto) => $punto->where('sucursal_id', $request->user()->puntoVenta?->sucursal_id))
            );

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

    public function guardarAperturaCaja(Request $request)
    {
        $datos = $request->validate([
            'monto_apertura' => 'required|numeric|decimal:0,2|min:0|max:9999999999.99',
            'descripcion' => 'nullable|string|max:255',
        ]);
        $usuario = $request->user();
        $punto = $usuario->puntoVenta;
        abort_unless($punto, 422, 'El usuario necesita una sucursal.');

        return DB::transaction(function () use ($usuario, $punto, $datos) {
            Sucursal::whereKey($punto->sucursal_id)->lockForUpdate()->firstOrFail();
            $responsable = User::whereHas('rol', fn ($rol) => $rol->where('nombre', 'CAJERO'))
                ->whereHas('puntoVenta', fn ($puntoVenta) => $puntoVenta->where('sucursal_id', $punto->sucursal_id))->first();
            abort_if($responsable && $responsable->id !== $usuario->id, 403, 'Solo el cajero asignado puede abrir este turno.');
            abort_if((new Caja)->sacaCajaVigente($punto->sucursal_id), 422, 'La sucursal ya tiene una caja abierta.');

            $caja = new Caja([
                'usuario_creador_id' => $usuario->id,
                'usuario_id' => $usuario->id,
                'fecha_apertura' => now(),
                'monto_apertura' => $datos['monto_apertura'],
                'descripcion' => $datos['descripcion'] ?? null,
                'estado' => 'Abierta',
            ]);
            $caja->punto_venta_id = $punto->id;
            $caja->save();

            if ((float) $caja->monto_apertura > 0) {
                Pago::create([
                    'usuario_creador_id' => $usuario->id,
                    'caja_id' => $caja->id,
                    'punto_venta_id' => $punto->id,
                    'monto' => $caja->monto_apertura,
                    'fecha' => now(),
                    'descripcion' => 'Fondo de apertura',
                    'apertura_caja' => 'Si',
                    'tipo_pago' => 'EFECTIVO',
                    'estado' => 'INGRESO',
                ]);
            }

            return Respuesta::success(null, 'Caja abierta.');
        });
    }

    public function resumenCierre(Caja $caja, Request $request)
    {
        $usuario = $request->user();
        abort_unless($caja->usuario_id == $usuario->id && $caja->puntoVenta?->sucursal_id == $usuario->puntoVenta?->sucursal_id, 403);
        abort_unless($caja->estado === 'Abierta', 404);

        return response()->json($this->resumenTurno($caja, $this->pagosTurno($caja)));
    }

    private function pagosTurno(Caja $caja)
    {
        return $this->consultaPagosTurno()->where('caja_id', $caja->id)->get();
    }

    private function consultaPagosTurno()
    {
        return Pago::where('apertura_caja', 'No')->whereNull('fecha_anulacion');
    }

    private function resumenTurno(Caja $caja, $pagos): array
    {
        $medios = [];
        foreach (['EFECTIVO', 'QR', 'TRANSFERENCIA', 'TARJETA'] as $medio) {
            $movimientos = $pagos->where('tipo_pago', $medio);
            $medios[$medio] = [
                'ingreso' => $movimientos->where('estado', 'INGRESO')->sum('monto'),
                'egreso' => $movimientos->where('estado', 'SALIDA')->sum('monto'),
            ];
        }
        $fondo = (float) $caja->monto_apertura;

        return [
            'medios' => $medios,
            'fondo' => $fondo,
            'efectivo_esperado' => round($fondo + $medios['EFECTIVO']['ingreso'] - $medios['EFECTIVO']['egreso'], 2),
        ];
    }

    public function guardarCerrarCaja(Request $request){
        $cortes = Caja::CORTES;
        $datos = $request->validate([
            'caja_id_cierre' => 'required|integer',
            'descripcion_cierre' => 'nullable|string|max:255',
            'cortes' => 'required|array:'.implode(',', $cortes),
            'cortes.*' => 'nullable|integer|min:0|max:1000000',
        ]);
        $usuario = $request->user();

        return DB::transaction(function () use ($usuario, $datos, $cortes) {
            $caja = Caja::where('estado', 'Abierta')->where('usuario_id', $usuario->id)
                ->whereHas('puntoVenta', fn ($punto) => $punto->where('sucursal_id', $usuario->puntoVenta?->sucursal_id))
                ->lockForUpdate()->findOrFail($datos['caja_id_cierre']);
            $arqueo = [];
            $sumado = 0;
            foreach ($cortes as $corte) {
                $arqueo[$corte] = (int) ($datos['cortes'][$corte] ?? 0);
                $sumado += $corte * $arqueo[$corte];
            }
            $pagos = $this->pagosTurno($caja);
            $resumen = $this->resumenTurno($caja, $pagos);
            $ingresos = $pagos->where('estado', 'INGRESO');
            $ventas = $ingresos->whereNotNull('factura_id');

            $caja->usuario_modificador_id = $usuario->id;
            $caja->fecha_cierre = now();
            $caja->monto_cierre = $sumado / 100;
            $caja->descripcion_cierre = $datos['descripcion_cierre'] ?? '';
            $caja->total_venta = $ventas->sum('monto');
            $caja->venta_contado = $ventas->where('tipo_pago', 'EFECTIVO')->sum('monto');
            $caja->otro_ingreso = $ingresos->whereNull('factura_id')->sum('monto');
            $caja->total_ingreso = $ingresos->sum('monto');
            $caja->total_qr = $ingresos->where('tipo_pago', 'QR')->sum('monto');
            $caja->total_transferencia = $ingresos->whereIn('tipo_pago', ['TRANSFERENCIA', 'TARJETA'])->sum('monto');
            $caja->total_salida = $pagos->where('estado', 'SALIDA')->sum('monto');
            $caja->saldo = round($caja->monto_cierre - $resumen['efectivo_esperado'], 2);
            $caja->arqueo = $arqueo;
            $caja->estado = 'Cerrado';
            $caja->save();

            return Respuesta::success(null, 'Caja cerrada y arqueo guardado.');
        });
    }

    public function imprimirArqueo(Caja $caja, Request $request)
    {
        abort_unless($request->user()->rol_id == 1 || $caja->puntoVenta?->sucursal_id == $request->user()->puntoVenta?->sucursal_id, 403);
        abort_unless($caja->estado === 'Cerrado', 404);
        return $this->pdfArqueos(collect([$caja]))->stream('arqueo-'.$caja->id.'.pdf');
    }

    private function pdfArqueos($cajas)
    {
        $pagosPorCaja = $this->consultaPagosTurno()->whereIn('caja_id', $cajas->pluck('id'))->get()->groupBy('caja_id');

        $arqueos = $cajas->map(function (Caja $caja) use ($pagosPorCaja) {
            $pagos = $pagosPorCaja->get($caja->id, collect());
            $resumen = $this->resumenTurno($caja, $pagos);
            $resumen['cobros_efectivo'] = $pagos->where('tipo_pago', 'EFECTIVO')
                ->where('estado', 'INGRESO')->whereNotNull('factura_id')->sum('monto');

            return ['caja' => $caja, 'resumenArqueo' => $resumen];
        });

        return PDF::loadView('caja.pdf.generaPdfCaja', compact('arqueos'))->setPaper('letter', 'portrait');
    }

    public function generaExcelCaja(Request $request){

        if($request->ajax()){

            $sucursal_id = $request->input('sucursal_id');
            $fecha_ini   = $request->input('fecha_ini');
            $fecha_fin   = $request->input('fecha_fin');

            $query = Caja::query()->when($request->user()->rol_id != 1, fn ($query) => $query->whereHas('puntoVenta', fn ($punto) => $punto->where('sucursal_id', $request->user()->puntoVenta?->sucursal_id))
            );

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

            $query = Caja::with(['usuario', 'puntoVenta.sucursal'])->where('estado', 'Cerrado')->when($request->user()->rol_id != 1, fn ($query) => $query->whereHas('puntoVenta', fn ($punto) => $punto->where('sucursal_id', $request->user()->puntoVenta?->sucursal_id))
            );

            if ($sucursal_id != null) {
                $sucursal      = Sucursal::find($sucursal_id);
                $puntoVentasId = $sucursal->puntoVentas->pluck('id')->toArray();
                $query->whereIn('punto_venta_id', $puntoVentasId);
            }

            if ($fecha_ini != null && $fecha_fin != null) {
                $query->where('fecha_cierre', '>=', $fecha_ini . ' 00:00:00')
                    ->where('fecha_cierre', '<=', $fecha_fin . ' 23:59:59');
            }

            $cajas = $query->orderBy('id', 'desc')->get();

            return $this->pdfArqueos($cajas)->download('arqueos_de_caja.pdf');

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
