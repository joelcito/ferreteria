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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReporteController extends Controller
{
    public function listado(Request $request)
    {
        $productos = Producto::orderBy('nombre')->get();
        $sucursales = Sucursal::where('tipo', 'VENTA')->get();
        $clientes = Cliente::all();
        $kardex = $request->filled('k_producto_id') ? $this->datosKardex($request) : null;

        return view('reporte.listado', compact('productos', 'sucursales', 'clientes', 'kardex'));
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

    public function inventarioValorizado(Request $request)
    {
        $datos = $request->validate(['sucursal_id' => 'nullable|exists:sucursales,id,deleted_at,NULL']);
        $stock = Movimiento::query()
            ->when($datos['sucursal_id'] ?? null, fn ($q, $sucursal) => $q->where('sucursal_id', $sucursal))
            ->select('producto_id')
            ->selectRaw('COALESCE(SUM(ingreso), 0) - COALESCE(SUM(salida), 0) as cantidad')
            ->groupBy('producto_id');
        $productos = Producto::whereNull('productos.numero_serie')->leftJoinSub($stock, 'stock', 'stock.producto_id', '=', 'productos.id')
            ->select('productos.*')->selectRaw('COALESCE(stock.cantidad, 0) as cantidad')->orderBy('nombre')->get();

        $filas = $productos->map(fn ($p) => [
            $p->codigo, $p->nombre, (float) $p->cantidad, $p->precio_compra === null ? null : (float) $p->precio_compra,
            $p->precio_venta === null ? null : (float) $p->precio_venta,
            $p->precio_venta_b === null ? null : (float) $p->precio_venta_b,
            $p->precio_venta_c === null ? null : (float) $p->precio_venta_c,
            $p->precio_compra === null ? null : round($p->cantidad * $p->precio_compra, 2),
            $p->precio_venta === null ? null : round($p->cantidad * $p->precio_venta, 2),
        ]);
        $filas->push(['', 'TOTAL', $filas->sum(2), null, null, null, null, $filas->sum(7), $filas->sum(8)]);

        return $this->descargarValorizacion('Inventario valorizado', ['Código', 'Producto', 'Cantidad', 'Costo unitario', 'Precio A', 'Precio B', 'Precio C', 'Valor al costo', 'Valor a precio A'], $filas);
    }

    public function reporteUtilidades(Request $request)
    {
        $datos = $request->validate([
            'desde' => 'required|date_format:Y-m-d',
            'hasta' => 'required|date_format:Y-m-d|after_or_equal:desde',
            'sucursal_id' => 'nullable|exists:sucursales,id,deleted_at,NULL',
        ]);
        $ventas = DB::table('detalles as d')->join('facturas as f', 'f.id', '=', 'd.factura_id')
            ->leftJoin('productos as p', 'p.id', '=', 'd.producto_id')
            ->whereNull('d.deleted_at')->whereNull('f.deleted_at')->whereNull('f.estado')
            ->where('f.facturado', 'No')
            ->whereBetween('f.fecha', [$datos['desde'].' 00:00:00', $datos['hasta'].' 23:59:59'])
            ->when($datos['sucursal_id'] ?? null, fn ($q, $sucursal) => $q->where('f.sucursal_id', $sucursal))
            ->select('f.fecha', 'f.numero_recibo', 'f.estado_pago', 'd.nombre_producto', 'd.cantidad', 'd.importe', 'd.costo_unitario', 'p.precio_compra')
            ->orderBy('f.fecha')->orderBy('d.id')->get();
        $filas = $ventas->map(function ($venta) {
            $costo = $venta->costo_unitario ?? $venta->precio_compra;
            $totalCosto = $costo === null ? null : round($costo * $venta->cantidad, 2);

            return [
                $venta->fecha, $venta->numero_recibo, $venta->estado_pago, $venta->nombre_producto,
                (float) $venta->cantidad, (float) $venta->importe, $totalCosto,
                $totalCosto === null ? null : round($venta->importe - $totalCosto, 2),
                $venta->costo_unitario !== null ? 'Histórico' : ($costo !== null ? 'Costo actual estimado' : 'Sin costo'),
            ];
        });
        $filas->push(['', '', '', 'TOTAL', $filas->sum(4), $filas->sum(5), $filas->sum(6), $filas->sum(7), 'Utilidad de filas con costo']);

        return $this->descargarValorizacion('Utilidades', ['Fecha', 'Venta', 'Estado de cobro', 'Producto', 'Cantidad', 'Venta Bs', 'Costo Bs', 'Utilidad Bs', 'Origen del costo'], $filas);
    }

    private function descargarValorizacion(string $nombre, array $columnas, iterable $filas)
    {
        $libro = new Spreadsheet;
        $hoja = $libro->getActiveSheet();
        $hoja->setTitle($nombre);
        $hoja->fromArray($columnas);
        $numero = 2;
        foreach ($filas as $fila) {
            foreach ($fila as $indice => $valor) {
                if (is_string($valor)) {
                    $hoja->setCellValueExplicit([$indice + 1, $numero], $valor, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                } else {
                    $hoja->setCellValue([$indice + 1, $numero], $valor);
                }
            }
            $numero++;
        }
        $hoja->freezePane('A2');
        $hoja->getStyle('A1:'.$hoja->getHighestColumn().'1')->getFont()->setBold(true);
        foreach (range('A', $hoja->getHighestColumn()) as $columna) {
            $hoja->getColumnDimension($columna)->setAutoSize(true);
        }

        return response()->streamDownload(fn () => (new Xlsx($libro))->save('php://output'), $nombre.'.xlsx');
    }

    public function generarKardex(Request $request)
    {
        return Pdf::loadView('reporte.pdfReporteKardex', $this->datosKardex($request))
            ->setPaper('letter', 'landscape')
            ->stream('Kardex.pdf');
    }

    private function datosKardex(Request $request): array
    {
        $request->validate([
            'k_producto_id' => 'required|integer',
            'k_sucursal_id' => 'nullable|exists:sucursales,id',
            'k_desde' => 'required_if:k_saldo_anterior,1|nullable|date_format:Y-m-d',
            'k_agrupado' => 'nullable|boolean',
            'k_saldo_anterior' => 'nullable|boolean',
            'k_hasta' => 'nullable|date_format:Y-m-d|after_or_equal:k_desde',
        ]);

        $producto_id = $request->input('k_producto_id');

        $producto = Producto::with('unidadMedida')->findOrFail($producto_id);
        $sucursal = $request->input('k_sucursal_id');
        $movimientos = Movimiento::withTrashed()->with(['sucursal', 'usuarioCreador', 'detalle' => fn ($detalle) => $detalle->withTrashed()->with('factura')])
            ->where('producto_id', $producto_id)
            ->when($sucursal, fn ($q) => $q->where('sucursal_id', $sucursal))
            ->orderBy('id')->get()->flatMap(function ($mov) {
                $items = [];

                // Registro original
                $items[] = (object) [
                    'fecha' => $mov->fecha,
                    'sucursal' => $mov->sucursal,
                    'descripcion' => $mov->descripcion,
                    'referencia' => $mov->referencia_compra ?? $mov->id,
                    'factura' => $mov->detalle?->factura?->numero_factura ?? $mov->detalle?->factura?->numero_recibo,
                    'ingreso' => $mov->ingreso,
                    'salida' => $mov->salida,
                    'usuario' => $mov->usuarioCreador?->name,
                    'tipo' => match (true) {
                        str_starts_with($mov->descripcion ?? '', 'COMPRA') => 'Compra',
                        str_starts_with($mov->descripcion ?? '', 'VENTA') => 'Venta',
                        str_contains($mov->descripcion ?? '', 'TRANSFERENCIA') => $mov->ingreso > 0 ? 'Traspaso recibido' : 'Traspaso enviado',
                        str_starts_with($mov->descripcion ?? '', 'AJUSTE') => 'Ajuste',
                        default => 'Movimiento',
                    },
                ];

                // Registro de devolución
                if ($mov->trashed()) {
                    $items[] = (object) [
                        'fecha' => $mov->deleted_at,
                        'sucursal' => $mov->sucursal,
                        'descripcion' => 'REVERSIÓN',
                        'referencia' => $mov->referencia_compra ?? $mov->id,
                        'factura' => $mov->detalle?->factura?->numero_factura ?? $mov->detalle?->factura?->numero_recibo,
                        'tipo' => 'Reversión',
                        'ingreso' => $mov->salida,
                        'salida' => $mov->ingreso,
                    ];
                }

                return $items;
            });

        $garantias = SoporteGarantia::with('sucursal')->where('producto_id', $producto_id)->when($sucursal, fn ($q) => $q->where('sucursal_id', $sucursal))->get()->flatMap(function ($garantia) {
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

        $desde = $request->input('k_desde');
        $hasta = $request->input('k_hasta');
        $saldos = [];
        $historial = $movimientos->concat($garantias)->sortBy(fn ($movimiento) => (string) $movimiento->fecha)
            ->map(function ($movimiento) use (&$saldos) {
                $id = $movimiento->sucursal?->id ?? 0;
                $saldos[$id] = round(($saldos[$id] ?? 0) + ($movimiento->ingreso ?? 0) - ($movimiento->salida ?? 0), 2);
                $movimiento->saldo = $saldos[$id];

                return $movimiento;
            });

        $movimientos = $historial->filter(function ($movimiento) use ($desde, $hasta) {
            $fecha = substr((string) $movimiento->fecha, 0, 10);

            return (!$desde || $fecha >= $desde) && (!$hasta || $fecha <= $hasta);
        });

        $saldosAnteriores = collect();
        $fechaSaldoAnterior = null;
        if ($request->boolean('k_saldo_anterior')) {
            $fechaSaldoAnterior = Carbon::parse($desde)->subDay()->format('d/m/Y');
            $porSucursal = $historial->groupBy(fn ($movimiento) => $movimiento->sucursal?->id ?? 0);
            $saldosAnteriores = $porSucursal->map(function ($filas) use ($desde, $hasta) {
                $primera = $filas->first();
                $anterior = $filas->last(fn ($movimiento) => substr((string) $movimiento->fecha, 0, 10) < $desde);
                if (!$anterior && $hasta && substr((string) $primera->fecha, 0, 10) > $hasta) {
                    return null;
                }

                return [
                    'sucursal' => $primera->sucursal?->nombre ?? 'Sin sucursal',
                    'saldo' => $anterior?->saldo ?? 0,
                ];
            })->filter()->sortBy('sucursal');

            if ($saldosAnteriores->isEmpty()) {
                $saldosAnteriores->push(['sucursal' => $sucursal ? Sucursal::find($sucursal)?->nombre : 'Todas', 'saldo' => 0]);
            }
        }

        if ($request->boolean('k_agrupado')) {
            $movimientos = $movimientos->groupBy(fn ($movimiento) =>
                substr((string) $movimiento->fecha, 0, 10) . '|' . ($movimiento->sucursal?->id ?? 0)
            )->map(fn ($filas) => (object) [
                'fecha' => $filas->first()->fecha,
                'sucursal' => $filas->first()->sucursal,
                'tipo' => 'Resumen diario',
                'ingreso' => $filas->sum('ingreso'),
                'salida' => $filas->sum('salida'),
                'saldo' => $filas->last()->saldo,
                'descripcion' => $filas->count() . ' movimientos',
                'agrupado' => true,
            ]);
        }

        return compact('movimientos', 'producto', 'saldosAnteriores', 'fechaSaldoAnterior');
    }

    public function generarExcelProductoSubidoMasivo(Request $request)
    {
        if ($request->ajax()) {

            $fecha     = $request->input('reporte_producto_masivo_fecha');
            $productos = Producto::with('categoria')->where('tipo_producto', 'MASIVO')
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
            $hoja->getColumnDimension('D')->setWidth(15); // CATEGORÍA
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
            $hoja->setCellValue('D4', "CATEGORÍA");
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
                $hoja->setCellValue('D' . $contadorInicio, $producto->categoria?->nombre);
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
