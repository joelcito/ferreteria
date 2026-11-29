<?php

namespace App\Http\Controllers;

use App\Models\Movimiento;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Models\Transferencia;
use App\Models\TransferenciaDetalle;
use App\Models\User;
use App\Utils\Respuesta;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class TransferenciaController extends Controller
{
    public function listado(){
        $sucursales = Sucursal::where('tipo', 'VENTA')->get();

        return view('transferencia.listado')->with(compact(['sucursales']));
    }

    public function ajaxListado(Request $request){
        if($request->ajax()){
            $usuario = Auth::user();
            if( $usuario->rol_id == 1 ){
                $transferencias = Transferencia::with(['deSucursal', 'aSucursal', 'usuarioEnvia', 'usuarioRecepcion'])->orderBy('id', 'DESC')->get();
            }else{
                $sucursal_id = $usuario->puntoVenta->sucursal_id;
                $transferencias = Transferencia::with(['deSucursal', 'aSucursal', 'usuarioEnvia', 'usuarioRecepcion'])
                                            ->where('de_sucursal_id', $sucursal_id)
                                            ->orWhere('a_sucursal_id', $sucursal_id)
                                            ->orderBy('id', 'DESC')
                                            ->get();
            }
            $valores = [
                'listado' => view('transferencia.ajaxListado')->with(compact('transferencias'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function guardarTransferencia(Request $request)
    {
        $datos = $request->validate([
            'de_sucursal_id' => 'required|integer|exists:sucursales,id,deleted_at,NULL',
            'a_sucursal_id' => 'required|integer|different:de_sucursal_id|exists:sucursales,id,deleted_at,NULL',
            'carrito' => 'required|json',
        ]);
        $filas = validator(['items' => json_decode($datos['carrito'], true)], [
            'items' => 'required|array|min:1|max:200',
            'items.*.producto_id' => 'required|integer|distinct|exists:productos,id,deleted_at,NULL',
            'items.*.cantidad' => 'required|numeric|decimal:0,2|min:0.01|max:9999999999.99',
        ])->validate()['items'];
        $usuario = $request->user();
        $origen = $datos['de_sucursal_id'];
        abort_unless($usuario->rol_id == 1 || $usuario->puntoVenta?->sucursal_id == $origen, 403);
        $conRecepcion = $request->boolean('con_recepcion');

        return DB::transaction(function () use ($datos, $filas, $usuario, $origen, $conRecepcion) {
            $productos = Producto::whereNull('numero_serie')->whereIn('id', array_column($filas, 'producto_id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($filas as $fila) {
                $producto = $productos->get($fila['producto_id']);
                $stock = (new Movimiento)->cantidaDisponile($origen, $fila['producto_id']);
                abort_unless($producto && $fila['cantidad'] <= $stock, 422, 'Uno de los productos no tiene el stock solicitado.');
            }

            $transferencia = new Transferencia;
            $transferencia->usuario_creador_id = $usuario->id;
            $transferencia->de_sucursal_id = $origen;
            $transferencia->a_sucursal_id = $datos['a_sucursal_id'];
            $transferencia->usuario_envia_id = $usuario->id;
            $transferencia->fecha_envio = now();
            $transferencia->tipo = $conRecepcion ? 'INDIRECTO' : 'DIRECTO';
            $transferencia->estado = 'ENVIADO';
            $transferencia->save();

            foreach ($filas as $fila) {
                $detalle = new TransferenciaDetalle;
                $detalle->usuario_creador_id = $usuario->id;
                $detalle->transferencia_id = $transferencia->id;
                $detalle->producto_id = $fila['producto_id'];
                $detalle->cantidad = $fila['cantidad'];
                $detalle->save();

                Movimiento::create([
                    'usuario_creador_id' => $usuario->id,
                    'producto_id' => $fila['producto_id'],
                    'sucursal_id' => $origen,
                    'ingreso' => 0,
                    'salida' => $fila['cantidad'],
                    'fecha' => now(),
                    'descripcion' => 'SALIDA POR TRANSFERENCIA #' . $transferencia->id,
                ]);
            }

            if (!$conRecepcion) {
                return $this->guardarRecepcionTramsferencia($transferencia->id, $usuario);
            }

            return Respuesta::success(null, 'Transferencia enviada.');
        }, 3);
    }

    public function guardarRecepcion(Request $request)
    {
        $datos = $request->validate(['id' => 'required|integer']);
        $transferencia = Transferencia::findOrFail($datos['id']);
        $usuario = $request->user();
        abort_unless($usuario->rol_id == 1 || $usuario->puntoVenta?->sucursal_id == $transferencia->a_sucursal_id, 403);

        return $this->guardarRecepcionTramsferencia($transferencia->id, $usuario);
    }

    public function ajaxBuscaProducto(Request $request){
        $search = $request->input('search');
        $sucursal_id = $request->input('sucursal_id');

        $productos = DB::table('productos')->whereNull('productos.numero_serie')->whereNull('productos.deleted_at')
        ->leftJoin('movimientos', function($join) use ($sucursal_id) {
            $join->on('productos.id', '=', 'movimientos.producto_id')
                 ->where('movimientos.sucursal_id', '=', $sucursal_id)->whereNull('movimientos.deleted_at');
        })
        ->select(
            'productos.id',
            'productos.nombre',
            'productos.codigo',
            //'productos.codigo',
            DB::raw('COALESCE(SUM(movimientos.ingreso), 0) - COALESCE(SUM(movimientos.salida), 0) AS stock')
        )
        ->where(function ($query) use ($search) {
            $query->where('productos.nombre', 'LIKE', "%$search%")
                ->orWhere('productos.codigo', 'LIKE', "%$search%");
        })
        //->where('productos.nombre', 'LIKE', "%{$search}%")
        ->where(fn ($q) => $q->whereNull('productos.estado_producto')->orWhere('productos.estado_producto', 'DISPONIBLE'))
        ->groupBy('productos.id', 'productos.nombre')
        ->having('stock', '>', 0)
        ->limit(10)
        ->get();

        return response()->json($productos);
    }

    public function ajaxObtenerProducto(Request $request){
        $id = $request->input('id');
        $sucursal_id = $request->input('sucursal_id');

        $producto = DB::table('productos')->whereNull('productos.numero_serie')->whereNull('productos.deleted_at')
        ->leftJoin('movimientos', function($join) use ($sucursal_id) {
            $join->on('productos.id', '=', 'movimientos.producto_id')
                 ->where('movimientos.sucursal_id', '=', $sucursal_id)->whereNull('movimientos.deleted_at');
        })
        ->select(
            'productos.id',
            'productos.nombre',
            'productos.codigo',
            'productos.precio_venta',
            DB::raw('COALESCE(SUM(movimientos.ingreso), 0) - COALESCE(SUM(movimientos.salida), 0) AS stock')
        )
        ->where('productos.id', $id)
        ->groupBy('productos.id')
        ->having('stock', '>', 0)
        ->first();

        return response()->json($producto);
    }

    public function imprimir($id){
        $transferencia = Transferencia::with('detalles.producto', 'deSucursal', 'aSucursal', 'usuarioEnvia', 'usuarioRecepcion')->where('id', $id)->first();

        $html = View::make('transferencia.imprimirTransferencia', compact(['transferencia']))->render();
        $dompdf = new Dompdf();
        $dompdf->setPaper('letter');//cambio orientacion de la hoja
        $dompdf->loadHtml($html);
        $dompdf->render();

        return response($dompdf->output())
        ->header('Content-Type', 'application/pdf')
        ->header('Content-Disposition', 'inline; filename=Transferencia.pdf');
    }

    public function descargarFormatoTransferenciaExcel(Request $request){
        if($request->ajax()){
            $request->validate([
                'sucursal_id' => 'required',
            ]);

            $sucursal_id = $request->input('sucursal_id');

            // generacion del excel
            $fileName    = 'ImportarProductos.xlsx';
            $libro       = new Spreadsheet();
            $hoja        = $libro->getActiveSheet();

            $hoja->getColumnDimension('A')->setWidth(50);
            $hoja->getColumnDimension('B')->setWidth(40);
            $hoja->getColumnDimension('C')->setWidth(40);

            // CREAMOS LA HOJA
            $hojaListaProductos = $libro->createSheet();
            $hojaListaProductos->setTitle('ListaProductos');

            $productos = DB::table('productos')->whereNull('productos.numero_serie')->whereNull('productos.deleted_at')
                ->leftJoin('movimientos', function($join) use ($sucursal_id) {
                    $join->on('productos.id', '=', 'movimientos.producto_id')
                        ->where('movimientos.sucursal_id', '=', $sucursal_id)->whereNull('movimientos.deleted_at');
                })
                ->select(
                    'productos.id',
                    'productos.nombre',
                    'productos.codigo',
                    //'productos.codigo',
                    DB::raw('COALESCE(SUM(movimientos.ingreso), 0) - COALESCE(SUM(movimientos.salida), 0) AS stock')
                )
                // Excluir productos eliminados lógicamente
                ->whereNull('productos.deleted_at')
                ->where(fn ($q) => $q->whereNull('productos.estado_producto')->orWhere('productos.estado_producto', 'DISPONIBLE'))
                ->groupBy('productos.id', 'productos.nombre')
                ->having('stock', '>', 0)
                ->get();

            $valoresProveedores = $productos;
            foreach ($valoresProveedores as $key => $valor){
                $hojaListaProductos->setCellValue('A' . ($key + 1), $valor->codigo);
                $hojaListaProductos->setCellValue('B' . ($key + 1), $valor->nombre);
                $hojaListaProductos->setCellValue('C' . ($key + 1), $valor->stock);
            }

            $listaRangoProveedores = 'ListaProductos!$A$1:$A$' . count($valoresProveedores);

            //Hoja principal continuacion
            $hoja->setCellValue('A1', "PRODUCTOS PARA TRANSFERIR");

            $hoja->setCellValue('A2', "CÓDIGO");
            $hoja->setCellValue('B2', "PRODUCTO");
            $hoja->setCellValue('C2', "CANTIDAD");

            $encabezadoStyle =[
                'font' => [
                    'bold' => true,
                    'size' => 12,
                ],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                    'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                ],
            ];

            $hoja->mergeCells('A1:C1');
            $hoja->getStyle('A1')->applyFromArray($encabezadoStyle);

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
            $hoja->getStyle('A2:C2')->applyFromArray($encabezadoStyle);

            $contadorCeldas = 3;
            for($i = $contadorCeldas ; $i <= 1000 ; $i++){
                $contadorCeldas++;
            }

            // Proteger la hoja con la lista para evitar modificaciones
            $hojaListaProductos->getProtection()->setSheet(true);
            $hojaListaProductos->getProtection()->setSort(true);
            $hojaListaProductos->getProtection()->setInsertRows(true);
            $hojaListaProductos->getProtection()->setFormatCells(true);

            // Aplicar bordes a las celdas de datos
            $hoja->getStyle('A3:C'.($contadorCeldas-1))->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                    ],
                ],
            ]);

            // Establecer los encabezados para forzar la descarga
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="'. $fileName .'"');
            header('Cache-Control: max-age=0');

            // Guardar el archivo
            $writer = new Xlsx($libro);
            $writer->save('php://output');
            exit;

        }else{
            $data['text']   = 'No existe';
            $data['estado'] = 'error';
        }
        return $data;
    }

    public function importarTransferenciaExcel(Request $request)
    {
        $datos = $request->validate([
            'excel_sucursal_id' => 'required|integer',
            'excel_a_sucursal_id' => 'required|integer',
            'excel_transferencia' => 'required|file|mimes:xlsx,xls',
        ]);
        $hoja = IOFactory::load($datos['excel_transferencia']->getRealPath())->getActiveSheet();
        $filas = [];
        foreach (array_slice($hoja->toArray(), 2) as $indice => $fila) {
            [$codigo, $nombre, $cantidad] = array_pad($fila, 3, null);
            if ($codigo === null && $nombre === null && $cantidad === null) {
                continue;
            }
            $producto = Producto::whereNull('numero_serie')->where('codigo', trim((string) $codigo))->first();
            abort_if(!$producto || !is_numeric($cantidad) || $cantidad <= 0, 422,
                'Revisa el código y la cantidad en la fila ' . ($indice + 3) . '.');
            $filas[] = ['producto_id' => $producto->id, 'cantidad' => $cantidad];
        }
        $request->merge([
            'de_sucursal_id' => $datos['excel_sucursal_id'],
            'a_sucursal_id' => $datos['excel_a_sucursal_id'],
            'carrito' => json_encode($filas, JSON_THROW_ON_ERROR),
            'con_recepcion' => $request->boolean('excel_con_recepcion'),
        ]);
        $resultado = $this->guardarTransferencia($request);

        return ['estado' => $resultado->estado ? 'success' : 'error', 'text' => $resultado->mensaje];
    }

    private function guardarRecepcionTramsferencia($transferencia_id, User $usuario)
    {
        return DB::transaction(function () use ($transferencia_id, $usuario) {
            $transferencia = Transferencia::lockForUpdate()->findOrFail($transferencia_id);
            if ($transferencia->estado === 'RECEPCIONADO') {
                return Respuesta::success(null, 'La transferencia ya fue recibida.');
            }
            abort_unless($transferencia->estado === 'ENVIADO', 422, 'La transferencia no está pendiente de recepción.');

            $transferencia->usuario_modificador_id = $usuario->id;
            $transferencia->usuario_recepciona_id = $usuario->id;
            $transferencia->fecha_recepcion = now();
            $transferencia->estado = 'RECEPCIONADO';
            $transferencia->save();

            foreach ($transferencia->detalles as $fila) {
                Movimiento::create([
                    'usuario_creador_id' => $usuario->id,
                    'producto_id' => $fila->producto_id,
                    'sucursal_id' => $transferencia->a_sucursal_id,
                    'salida' => 0,
                    'ingreso' => $fila->cantidad,
                    'fecha' => now(),
                    'descripcion' => 'INGRESO POR TRANSFERENCIA #' . $transferencia->id,
                ]);
            }

            return Respuesta::success(null, 'Transferencia recibida.');
        }, 3);
    }
}
