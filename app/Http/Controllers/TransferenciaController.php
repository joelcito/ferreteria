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

    public function guardarTransferencia(Request $request){
        if($request->ajax()){

            $request->validate([
                'de_sucursal_id' => 'required',
                'a_sucursal_id' => 'required',
                'carrito' => 'required',
            ]);

            $carrito = json_decode($request->input('carrito'), true); // lo convertimos a array PHP

            if (empty($carrito) && count($carrito) < 1) {
                return back()->withErrors(['carrito' => 'No existe producto alguno para la transferencia.']);
            }

            $de_sucursal_id = $request->input('de_sucursal_id');
            $a_sucursal_id  = $request->input('a_sucursal_id');
            $usuario        = Auth::user();
            $conRecepcion   = $request->boolean('con_recepcion');

            // dd($request->all(), $conRecepcion);

            $tipo = $conRecepcion ? 'INDIRECTO' : 'DIRECTO';

            $transferencia                     = new Transferencia();
            $transferencia->usuario_creador_id = $usuario->id;
            $transferencia->de_sucursal_id     = $de_sucursal_id;
            $transferencia->a_sucursal_id      = $a_sucursal_id;
            $transferencia->usuario_envia_id   = $usuario->id;
            $transferencia->fecha_envio        = date('Y-m-d H:i:s');
              // $transferencia->tipo               = 'INDIRECTO';
            $transferencia->tipo   = $tipo;
            $transferencia->estado = 'ENVIADO';
            $transferencia->save();

            foreach ($carrito as $fila) {
                $detalle                     = new TransferenciaDetalle();
                $detalle->usuario_creador_id = $usuario->id;
                $detalle->transferencia_id   = $transferencia->id;
                $detalle->producto_id        = $fila['producto_id'];
                $detalle->cantidad           = $fila['cantidad'];
                $detalle->save();

                $mov                     = new Movimiento();
                $mov->usuario_creador_id = $usuario->id;
                $mov->producto_id        = $fila['producto_id'];
                $mov->sucursal_id        = $de_sucursal_id;
                $mov->ingreso            = 0;
                $mov->salida             = $fila['cantidad'];
                $mov->fecha              = date('Y-m-d H:i:s');
                $mov->descripcion        = 'SALIDA POR TRANSFERENCIA';
                $mov->save();
            }

            $data = Respuesta::success(null, "Datos obtenidos correctamente");

            // ESTO PASA SI ES SIN RECEPCION
            if(!$conRecepcion){
                $data = $this->guardarRecepcionTramsferencia($transferencia->id, $usuario);
            }

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function guardarRecepcion(Request $request){
        if($request->ajax()){

            $request->validate([
                'id' => 'required',
            ]);

            $id = $request->input('id');
            $usuario = Auth::user();

            // $transferencia = Transferencia::find($id);
            // $transferencia->usuario_modificador_id = $usuario->id;
            // $transferencia->usuario_recepciona_id = $usuario->id;
            // $transferencia->fecha_recepcion = date('Y-m-d H:i:s');
            // $transferencia->estado = 'RECEPCIONADO';
            // $transferencia->save();

            // foreach ($transferencia->detalles as $fila) {
            //     $mov = new Movimiento();
            //     $mov->usuario_creador_id = $usuario->id;
            //     $mov->producto_id = $fila->producto_id;
            //     $mov->sucursal_id = $transferencia->a_sucursal_id;
            //     $mov->salida = 0;
            //     $mov->ingreso = $fila->cantidad;
            //     $mov->fecha = date('Y-m-d H:i:s');
            //     $mov->descripcion = 'INGRESO POR TRANSFERENCIA';
            //     $mov->save();
            // }

            // $data = Respuesta::success(null, "Datos obtenidos correctamente");

            $data = $this->guardarRecepcionTramsferencia($id, $usuario);
        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function ajaxBuscaProducto(Request $request){
        $search = $request->input('search');
        $sucursal_id = $request->input('sucursal_id');

        $productos = DB::table('productos')
        ->leftJoin('movimientos', function($join) use ($sucursal_id) {
            $join->on('productos.id', '=', 'movimientos.producto_id')
                 ->where('movimientos.sucursal_id', '=', $sucursal_id);
        })
        ->select(
            'productos.id',
            'productos.nombre',
            'productos.numero_serie',
            //'productos.codigo',
            DB::raw('COALESCE(SUM(movimientos.ingreso), 0) - COALESCE(SUM(movimientos.salida), 0) AS stock')
        )
        ->where(function ($query) use ($search) {
            $query->where('productos.nombre', 'LIKE', "%$search%")
                ->orWhere('productos.numero_serie', 'LIKE', "%$search%");
        })
        //->where('productos.nombre', 'LIKE', "%{$search}%")
        ->where('productos.estado_producto', 'DISPONIBLE')
        ->groupBy('productos.id', 'productos.nombre')
        ->having('stock', '>', 0)
        ->limit(10)
        ->get();

        return response()->json($productos);
    }

    public function ajaxObtenerProducto(Request $request){
        $id = $request->input('id');
        $sucursal_id = $request->input('sucursal_id');

        $producto = DB::table('productos')
        ->leftJoin('movimientos', function($join) use ($sucursal_id) {
            $join->on('productos.id', '=', 'movimientos.producto_id')
                 ->where('movimientos.sucursal_id', '=', $sucursal_id);
        })
        ->select(
            'productos.id',
            'productos.nombre',
            'productos.numero_serie',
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

            $productos = DB::table('productos')
                ->leftJoin('movimientos', function($join) use ($sucursal_id) {
                    $join->on('productos.id', '=', 'movimientos.producto_id')
                        ->where('movimientos.sucursal_id', '=', $sucursal_id);
                })
                ->select(
                    'productos.id',
                    'productos.nombre',
                    'productos.numero_serie',
                    //'productos.codigo',
                    DB::raw('COALESCE(SUM(movimientos.ingreso), 0) - COALESCE(SUM(movimientos.salida), 0) AS stock')
                )
                // Excluir productos eliminados lógicamente
                ->whereNull('productos.deleted_at')
                ->where('productos.estado_producto', 'DISPONIBLE')
                ->groupBy('productos.id', 'productos.nombre')
                ->having('stock', '>', 0)
                ->get();

            $valoresProveedores = $productos;
            foreach ($valoresProveedores as $key => $valor){
                $hojaListaProductos->setCellValue('A' . ($key + 1), $valor->numero_serie);
                $hojaListaProductos->setCellValue('B' . ($key + 1), $valor->nombre);
                $hojaListaProductos->setCellValue('C' . ($key + 1), $valor->stock);
            }

            $listaRangoProveedores = 'ListaProductos!$A$1:$A$' . count($valoresProveedores);

            //Hoja principal continuacion
            $hoja->setCellValue('A1', "PRODUCTOS PARA TRANSFERIR");

            $hoja->setCellValue('A2', "NRO SERIE");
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

    public function importarTransferenciaExcel(Request $request){
        if ($request->ajax()) {
            $request->validate([
                'excel_sucursal_id'   => 'required',
                'excel_a_sucursal_id' => 'required',
                'excel_transferencia' => 'required|file|mimes:xlsx,xls',
            ]);

            if (! $request->hasFile('excel_transferencia') || ! $request->file('excel_transferencia')->isValid()) {
                return back()->withError('Error al subir el archivo.');
            }

            // dd($request->all());

            $de_sucursal_id = $request->input('excel_sucursal_id');
            $a_sucursal_id  = $request->input('excel_a_sucursal_id');
            $usuario        = Auth::user();
            $conRecepcion   = $request->boolean('excel_con_recepcion');

            $archivo     = $request->file('excel_transferencia');
            $spreadsheet = IOFactory::load($archivo);
            $hoja        = $spreadsheet->getActiveSheet();
            $rows        = $hoja->toArray();

            $errores = [];

            $contador = 0;

            $tipo = $conRecepcion ? 'INDIRECTO' : 'DIRECTO';

            $transferencia                     = new Transferencia();
            $transferencia->usuario_creador_id = $usuario->id;
            $transferencia->de_sucursal_id     = $de_sucursal_id;
            $transferencia->a_sucursal_id      = $a_sucursal_id;
            $transferencia->usuario_envia_id   = $usuario->id;
            $transferencia->fecha_envio        = date('Y-m-d H:i:s');
            $transferencia->tipo               = $tipo;
            // $transferencia->tipo               = 'INDIRECTO';
            $transferencia->estado             = 'ENVIADO';
            $transferencia->save();

            foreach ($rows as $key => $row) {
                if ($key < 2) continue; // Saltar encabezados

                $serie = $row[0];//nor serie
                $nombre = $row[1];//nombre
                $cantidad = (int)$row[2];//cantidad

                if(empty($nombre) && empty($serie) && empty($cantidad)){
                    break;
                }

                // if (empty($nombre)) {
                //     $errores[] = [
                //         'fila' => $key + 1,
                //         'texto' => 'El producto no tiene nombre alguno, complete el campo',
                //         'datos' => $row
                //     ];
                //     continue;
                // }

                if (empty($cantidad)) {
                    $errores[] = [
                        'fila' => $key + 1,
                        'texto' => 'Ingrese la cantidad que desea tranferir',
                        'datos' => $row
                    ];
                    continue;
                }

                if (empty($serie)) {
                    $prod = Producto::where('nombre', $nombre)->first();
                }else{
                    if(empty($nombre)){
                        $prod = Producto::where('numero_serie', $serie)->first();
                    }else{
                        $prod = Producto::where('nombre', $nombre)->where('numero_serie', $serie)->first();
                    }
                }

                if (!$prod) {
                    $errores[] = [
                        'fila' => $key + 1,
                        'texto' => 'No se encontro el producto, revise si los datos son correctos',
                        'datos' => $row
                    ];
                    continue;
                }

                $detalle                     = new TransferenciaDetalle();
                $detalle->usuario_creador_id = $usuario->id;
                $detalle->transferencia_id   = $transferencia->id;
                $detalle->producto_id        = $prod->id;
                $detalle->cantidad           = $cantidad;
                $detalle->save();

                $mov                     = new Movimiento();
                $mov->usuario_creador_id = $usuario->id;
                $mov->producto_id        = $prod->id;
                $mov->sucursal_id        = $de_sucursal_id;
                $mov->ingreso            = 0;
                $mov->salida             = $cantidad;
                $mov->fecha              = date('Y-m-d H:i:s');
                $mov->descripcion        = 'SALIDA POR TRANSFERENCIA';
                $mov->save();

                $contador++;

            }

            if (count($errores) > 0 && $contador == 0) {

                $transferencia->usuario_eliminador_id             = $usuario->id;
                $transferencia->save();

                Transferencia::destroy($transferencia->id);

                return [
                    'estado' => 'error',
                    'text'   => 'No se realizo ningun registro, revise su archivo excel.',
                    'errores'=> $errores
                ];
            }

            if(count($errores) > 0){
                return [
                    'estado' => 'warning',
                    'titulo' => $contador == 0 ? 'ERROR!' : 'SE REGISTRO, PERO HAY OBSERVACIONES',
                    'text'   => 'Algunos registros no pudieron ser importados',
                    'errores'=> $errores
                ];
            }

            if($contador == 0){
                return ['estado' => 'error', 'text' => 'No se realizo ningun registro, revise su archivo excel.'];
            }

            $data = ['estado' => 'success', 'text' => 'Productos importados correctamente'] ;

            // ESTO PASA SI ES SIN RECEPCION
            if(!$conRecepcion){
                $data = $this->guardarRecepcionTramsferencia($transferencia->id, $usuario);
                if($data->estado){
                    $data = ['estado' => 'success', 'text' => 'Productos importados correctamente'] ;
                }else{
                    $data = ['estado' => 'error', 'text' => 'Se produju un error al guardar la recepcion'] ;
                }
            }

            return $data;
        }

        return ['estado' => 'error', 'text' => 'Petición inválida'];
    }

    private function guardarRecepcionTramsferencia($transferencia_id, User $usuario){

        try {
            $transferencia = Transferencia::find($transferencia_id);
            $transferencia->usuario_modificador_id = $usuario->id;
            $transferencia->usuario_recepciona_id = $usuario->id;
            $transferencia->fecha_recepcion = date('Y-m-d H:i:s');
            $transferencia->estado = 'RECEPCIONADO';
            $transferencia->save();

            foreach ($transferencia->detalles as $fila) {
                $mov = new Movimiento();
                $mov->usuario_creador_id = $usuario->id;
                $mov->producto_id = $fila->producto_id;
                $mov->sucursal_id = $transferencia->a_sucursal_id;
                $mov->salida = 0;
                $mov->ingreso = $fila->cantidad;
                $mov->fecha = date('Y-m-d H:i:s');
                $mov->descripcion = 'INGRESO POR TRANSFERENCIA';
                $mov->save();
            }

            $data = Respuesta::success(null, "Datos obtenidos correctamente");

        } catch (\Exception $e) {
            $data = Respuesta::error(null, "Error en la tramsferencia: ".$e->getMessage());
        }

        return $data;

    }
}
