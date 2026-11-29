<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Factura;
use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Models\SoporteGarantia;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReporteController extends Controller
{
    public function listado()
    {
        $productos = Producto::all();
        $prodSeries = Producto::whereNotNull('numero_serie')->get();
        $sucursales = Sucursal::where('tipo', 'VENTA')->get();
        $clientes = Cliente::all();

        return view('reporte.listado')->with(compact(['productos', 'sucursales', 'clientes', 'prodSeries']));
    }

    public function generarInventario(Request $request)
    {
        $request->validate([
            'producto_id' => 'required',
            'sucursal_id' => 'required',
            'fecha_ini' => 'required',
            'fecha_fin' => 'required',
        ]);

        $producto_id = $request->input('producto_id');
        $sucursal_id = $request->input('sucursal_id');
        $fecha_ini = $request->input('fecha_ini') . ' 00:00:00';
        $fecha_fin = $request->input('fecha_fin') . ' 23:59:59';

        $fechas = $this->obtenerRangoFechas($fecha_ini, $fecha_fin);

        // Construir el resultado
        $resultado = [];

        //obtener fecha anterior para saldo inicial
        $fecha_cero = new \DateTime($request->input('fecha_ini') . ' 23:59:59');
        $fecha_cero->modify('-1 day');

        $movModelo = new Movimiento();
        $sucursal = Sucursal::find($sucursal_id);

        switch ($producto_id) {
            case 'TODOS':
                $movimientos = Movimiento::where('sucursal_id', $sucursal_id)
                    ->whereBetween('fecha', [$fecha_ini, $fecha_fin])
                    ->get()
                    ->groupBy(function ($item) {
                        return $item->producto_id . '|' . \Carbon\Carbon::parse($item->fecha)->format('Y-m-d');
                    });

                $producto_ids = Movimiento::where('sucursal_id', $sucursal_id)
                    ->whereBetween('fecha', [$fecha_ini, $fecha_fin])
                    ->pluck('producto_id')
                    ->unique();

                $productos = Producto::whereIn('id', $producto_ids)->get()->keyBy('id');

                foreach ($producto_ids as $prod_id) {
                    $saldo_anterior = (int) $movModelo->cantidaDisponileACiertaFecha($sucursal_id, $prod_id, $fecha_cero, $fecha_cero);

                    foreach ($fechas as $fecha) {
                        $key = $prod_id . '|' . $fecha;
                        $movs = $movimientos[$key] ?? collect();

                        $ingreso = $movs->sum('ingreso');
                        $salida = $movs->sum('salida');
                        $saldo = $saldo_anterior + $ingreso - $salida;

                        $resultado[$prod_id]['nombre'] = $productos[$prod_id]->nombre ?? 'Desconocido';

                        $resultado[$prod_id]['unidad'] = 'Unidad';
                        $resultado[$prod_id]['movimientos'][] = [
                            'fecha' => $fecha,
                            'cantidad_inicio' => $saldo_anterior,
                            'cantidad_ingreso' => $ingreso,
                            'cantidad_salida' => $salida,
                            'cantidad_saldo' => $saldo,
                        ];


                        $saldo_anterior = $saldo;
                    }
                }

                $html = View::make('reporte.pdfReporteInventarioTodo', compact(['resultado', 'fecha_ini', 'fecha_fin', 'sucursal']))->render();
                break;
            default:
                $producto = Producto::find($producto_id);
                // Obtener todos los movimientos en el rango de fechas
                $movimientos = Movimiento::with('detalle.factura') // <- pre-carga las relaciones
                    ->where('producto_id', $producto_id)
                    ->where('sucursal_id', $sucursal_id)
                    ->whereBetween('fecha', [$fecha_ini, $fecha_fin])
                    ->get()
                    ->groupBy(function ($item) {
                        return $item->sucursal_id . '|' . Carbon::parse($item->fecha)->format('Y-m-d');
                    });

                $saldo_anterior = (int) $movModelo->cantidaDisponileACiertaFecha($sucursal_id, $producto_id, $fecha_cero, $fecha_cero);

                $resultado['unidad'] = 'Unidad';
                foreach ($fechas as $fecha) {
                    $key = $sucursal_id . '|' . $fecha;
                    $movs = $movimientos[$key] ?? collect();

                    $ingreso = $movs->sum('ingreso');
                    $salida = $movs->sum('salida');
                    $saldo = $saldo_anterior + $ingreso - $salida;

                    $detalles_info = [];

                    foreach ($movs as $mov) {
                        if ($mov->detalle && $mov->detalle->factura) {
                            $tipo = 'recibo: ';
                            $numero = $mov->detalle->factura->numero_recibo ?? '-';

                            $detalle_texto = $tipo . $numero;
                            $detalle_cantidad = $mov->salida;

                            $detalles_info[] = [
                                'detalle' => $detalle_texto,
                                'cantidad' => $detalle_cantidad,
                            ];
                        }
                    }

                    $resultado['movimientos'][] = [
                        'fecha' => $fecha,
                        'cantidad_inicio' => $saldo_anterior,
                        'cantidad_ingreso' => $ingreso,
                        'cantidad_salida' => $salida,
                        'cantidad_saldo' => $saldo,
                        'detalles' => $detalles_info, // Aquí va la nueva información
                    ];

                    $saldo_anterior = $saldo;
                }

                // Renderizar la vista
                $html = View::make('reporte.pdfReporteInventarioDetalle', compact(['resultado', 'producto', 'fecha_ini', 'fecha_fin', 'sucursal']))->render();
                break;
        }

        // Generar PDF
        $dompdf = new Dompdf();
        $dompdf->setPaper('letter');
        $dompdf->loadHtml($html);
        $dompdf->render();

        return response($dompdf->output())
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename=Reporte_Inventario.pdf');
    }

    public function generarKardex(Request $request)
    {
        $request->validate([
            'k_producto_id' => 'required',
        ]);

        $producto_id = $request->input('k_producto_id');

        $producto = Producto::find($producto_id);

        $movimientos = Movimiento::withTrashed()->with('sucursal')->where('producto_id', $producto_id)->get()->flatMap(function ($mov) {
            $items = [];

            // Registro original
            $items[] = (object) [
                'fecha' => $mov->fecha,
                'sucursal' => $mov->sucursal,
                'descripcion' => $mov->descripcion,
            ];

            //Registro de devolución
            if ($mov->trashed()) {
                $items[] = (object) [
                    'fecha' => $mov->deleted_at,
                    'sucursal' => $mov->sucursal,
                    'descripcion' => 'DEVOLUCION',
                ];
            }

            return $items;
        });

        $garantias = SoporteGarantia::with('sucursal')->where('producto_id', $producto_id)->get()->flatMap(function ($garantia) {
            $items = [];

            // Registro de ingreso (Recepción)
            if ($garantia->fecha_recepcion) {
                $items[] = (object) [
                    'fecha' => $garantia->fecha_recepcion,
                    'sucursal' => $garantia->sucursal,
                    'descripcion' => 'INGRESO A ' . $garantia->tipo,
                ];
            }

            // Registro de conclusión (si ya finalizó)
            if ($garantia->fecha_conclusion) {
                $items[] = (object) [
                    'fecha' => $garantia->fecha_conclusion,
                    'sucursal' => $garantia->sucursal,
                    'descripcion' => 'CONCLUSION DE ' . $garantia->tipo . ' (' . $garantia->estado_garantia . ')',
                ];
            }

            return $items;
        });

        // Combinar y ordenar por fecha ascendente
        $movimientos = $movimientos->concat($garantias)->sortBy('fecha');

        $pdf = Pdf::loadView('reporte.pdfReporteKardex', compact('movimientos', 'producto'))
            ->setPaper('letter', 'portrait');

        return $pdf->stream("Kardex.pdf");
    }

    public function generarExcelProductoSubidoMasivo(Request $request)
    {
        if ($request->ajax()) {

            $fecha     = $request->input('reporte_producto_masivo_fecha');
            $productos = Producto::where('tipo_producto', 'MASIVO')
                ->whereBetween('created_at', [$fecha . ' 00:00:00', $fecha . ' 23:59:59'])
                ->get();

            // dd($productos, $fecha);

            // generacion del excel
            $fileName = 'Facturas.xlsx';
            $libro    = new Spreadsheet();
            $hoja     = $libro->getActiveSheet();

            // Ajustar ancho de columnas
            $hoja->getColumnDimension('A')->setWidth(15); // NOMBRE
            $hoja->getColumnDimension('B')->setWidth(25); // SERIE
            $hoja->getColumnDimension('C')->setWidth(25); // SUCURSAL
            $hoja->getColumnDimension('D')->setWidth(15); // SUB CATEGORIA
            $hoja->getColumnDimension('E')->setWidth(20); // PROVEEDOR
            $hoja->getColumnDimension('F')->setWidth(15); // PRECIO COMPRA
            $hoja->getColumnDimension('G')->setWidth(20); // PRECIO VENTA
            $hoja->getColumnDimension('H')->setWidth(20); // MINIMO STOCK
            $hoja->getColumnDimension('I')->setWidth(20); // CARACTERISTICAS
            $hoja->getColumnDimension('J')->setWidth(20); // MULTIUSO
            $hoja->getColumnDimension('K')->setWidth(20); // GARANTIA

            // Añadir datos a la hoja de cálculo
            $hoja->setCellValue('A1', "REPORTE DE PRODUCTOS SUBIDOS MASIVO");
            $hoja->setCellValue('A2', "LISTADO DE DE PRODUCTOS");
            $hoja->setCellValue('A3', date('d/m/Y H:i:s') . " | " . $fecha);

            $hoja->setCellValue('A4', "NOMBRE");
            $hoja->setCellValue('B4', "NUMERO DE SERIE");
            $hoja->setCellValue('C4', "SUCURSAL");
            $hoja->setCellValue('D4', "SUB CATEGORIA");
            $hoja->setCellValue('E4', "PROVEEDOR");
            $hoja->setCellValue('F4', "PRECIO COMPRA");
            $hoja->setCellValue('G4', "PRECIO VENTA");
            $hoja->setCellValue('H4', "MINIMO STOCK");
            $hoja->setCellValue('I4', "CARACTERISTICAS");
            $hoja->setCellValue('J4', "MULTIUSO");
            $hoja->setCellValue('K4', "GARANTIA");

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
            foreach ($productos  as $key => $producto) {

                $hoja->setCellValue('A' . $contadorInicio, $producto->nombre);
                $hoja->setCellValue('B' . $contadorInicio, $producto->numero_serie);

                $movimiento = $producto->movimientos()->where('fecha', $producto->created_at)->first();

                $hoja->setCellValue('C' . $contadorInicio, $movimiento->sucursal->nombre);
                $hoja->setCellValue('D' . $contadorInicio, $producto->subCategoria->nombre);
                $hoja->setCellValue('E' . $contadorInicio, $producto->proveedor->nombre);
                $hoja->setCellValue('F' . $contadorInicio, $producto->precio_compra);
                $hoja->setCellValue('G' . $contadorInicio, $producto->precio_venta);
                $hoja->setCellValue('H' . $contadorInicio, $producto->minimo_stock);
                $hoja->setCellValue('I' . $contadorInicio, $producto->caracteristicas);
                $hoja->setCellValue('J' . $contadorInicio, $producto->multiuso);
                $hoja->setCellValue('K' . $contadorInicio, $producto->garantia);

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
        } else {
            $data['text']   = 'No existe';
            $data['estado'] = 'error';
        }

        return $data;
    }

    public function generarCuentaPorCobrar(Request $request)
    {
        $request->validate([
            'cuenta_cliente_id' => 'required',
            'cuenta_sucursal_id' => 'required',
            'fecha_ini' => 'required',
            'fecha_fin' => 'required',
        ]);

        $cliente_id = $request->input('cuenta_cliente_id');
        $sucursal_id = $request->input('cuenta_sucursal_id');
        $fecha_ini = $request->input('fecha_ini') . ' 00:00:00';
        $fecha_fin = $request->input('fecha_fin') . ' 23:59:59';

        switch ($cliente_id) {
            case 'TODOS':
                $facturas = Factura::with(['cliente', 'pagos'])
                    ->withSum('pagos', 'monto')
                    ->whereBetween('fecha', [$fecha_ini, $fecha_fin])
                    ->where('sucursal_id', $sucursal_id)
                    ->where('estado_pago', 'DEUDA')
                    ->orderBy('fecha', 'ASC')
                    ->get();
                $sucursal = Sucursal::find($sucursal_id);
                $html = View::make('reporte.pdfReporteCuentaCobrarTodo', compact(['facturas', 'fecha_ini', 'fecha_fin', 'sucursal']))->render();
                break;
            default:
                $facturas = Factura::with(['pagos'])
                    ->withSum('pagos', 'monto')
                    ->whereBetween('fecha', [$fecha_ini, $fecha_fin])
                    ->where('sucursal_id', $sucursal_id)
                    ->where('estado_pago', 'DEUDA')
                    ->orderBy('fecha', 'ASC')
                    ->get();
                $sucursal = Sucursal::find($sucursal_id);
                $cliente = Cliente::find($cliente_id);
                $html = View::make('reporte.pdfReporteCuentaCobrarCliente', compact(['facturas', 'fecha_ini', 'fecha_fin', 'sucursal', 'cliente']))->render();
                break;
        }

        $dompdf = new Dompdf();
        $dompdf->setPaper('letter');
        $dompdf->loadHtml($html);
        $dompdf->render();

        return response($dompdf->output())
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename=Reporte_Cuenta_Por_Cobrar.pdf');
    }

    // Generar rango de fechas
    private function obtenerRangoFechas($fecha_inicio, $fecha_fin)
    {
        $fechas = [];
        $inicio = new \DateTime($fecha_inicio);
        $fin = new \DateTime($fecha_fin);

        while ($inicio <= $fin) {
            $fechas[] = $inicio->format('Y-m-d');
            $inicio->modify('+1 day');
        }

        return $fechas;
    }
}
