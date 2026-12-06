<?php

namespace App\Http\Controllers;

use Dompdf\Dompdf;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Utils\Respuesta;
use App\Models\Categoria;
use App\Models\Proveedor;
use App\Models\Movimiento;
use App\Models\TipoProducto;
use App\Models\UnidadMedida;
use Illuminate\Http\Request;
use App\Models\ProductoServicio;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use Yajra\DataTables\Facades\DataTables;

class ProductoController extends Controller
{
    public function listado()
    {
        $sucursales = Sucursal::where('tipo', 'VENTA')->get();
        $categorias = Categoria::all();
        $productoServicios = ProductoServicio::with('sucursal')->orderBy('descripcion_producto')->get();

        $unidades = UnidadMedida::orderBy('descripcion')->get();
        $productosCompra = Producto::with('unidadMedida:id,descripcion')->whereNull('numero_serie')->orderBy('nombre')
            ->get(['id', 'nombre', 'codigo', 'unidad_medida_id', 'precio_compra', 'precio_venta']);
        $proveedores = Proveedor::orderBy('id')->get();

        return view('producto.listado', compact('sucursales', 'categorias', 'unidades', 'proveedores', 'productosCompra', 'productoServicios'));
    }

    public function ajaxListado(Request $request)
    {
        if ($request->ajax()) {
            $productos = Producto::with(['categoria', 'unidadMedida', 'movimientos' => function ($query) {
                $query->orderBy('id', 'ASC')->first();
            }])
                ->whereNull('numero_serie')
                ->orderBy('id', 'DESC')
                ->get();
            $valores = [
                'listado' => view('producto.ajaxListado')->with(compact('productos'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function guardarProducto(Request $request)
    {
        $id = (int) $request->input('id');
        $datos = $request->validate([
            'nombre' => 'required|string|max:255',
            'codigo' => ['required', 'string', 'max:80', Rule::unique('productos', 'codigo')->ignore($id)],
            'pais_origen' => 'nullable|string|max:100',
            'familia' => 'nullable|string|max:100',
            'unidad_medida_id' => 'required|exists:unidad_medidas,id,deleted_at,NULL',
            'producto_servicio_id' => 'nullable|exists:producto_servicios,id,deleted_at,NULL',
            'foto' => 'nullable|image|max:32768|dimensions:max_width=12000,max_height=12000',
            'precio_compra' => 'required|numeric|decimal:0,2|min:0|max:9999999999.99',
            'precio_venta' => 'required|numeric|decimal:0,2|min:0|max:9999999999.99',
            'precio_venta_b' => 'required|numeric|decimal:0,2|min:0|max:9999999999.99',
            'precio_venta_c' => 'required|numeric|decimal:0,2|min:0|max:9999999999.99',
            'minimo_stock' => 'nullable|numeric|decimal:0,2|min:0|max:9999999999.99',
            'categoria_id' => 'required|exists:categorias,id,deleted_at,NULL',
            'caracteristicas' => 'nullable|string',
            'multiuso' => 'nullable|string',
        ]);
        $foto = $datos['foto'] ?? null;
        unset($datos['foto']);
        $disco = Storage::disk('public');
        $rutaFoto = null;

        if ($foto) {
            $contenido = $this->comprimirFotoProducto($foto);
            $rutaFoto = 'productos/' . Str::uuid() . '.webp';
            if (!$disco->put($rutaFoto, $contenido)) {
                throw ValidationException::withMessages(['foto' => 'No se pudo guardar la foto del producto.']);
            }
        }

        try {
            $fotoAnterior = DB::transaction(function () use ($id, $datos, $rutaFoto, $request) {
                $producto = $id ? Producto::whereNull('numero_serie')->lockForUpdate()->findOrFail($id) : new Producto;
                if ($producto->exists) {
                    $producto->usuario_modificador_id = $request->user()->id;
                } else {
                    $producto->usuario_creador_id = $request->user()->id;
                    $producto->estado_producto = 'DISPONIBLE';
                }
                foreach ($datos as $campo => $valor) {
                    $producto->{$campo} = $valor;
                }
                $anterior = $producto->foto;
                if ($rutaFoto !== null) {
                    $producto->foto = $rutaFoto;
                }
                $producto->save();

                return $anterior;
            });
        } catch (\Throwable $error) {
            if ($rutaFoto !== null) {
                $disco->delete($rutaFoto);
            }

            throw $error;
        }

        if ($rutaFoto !== null && $fotoAnterior && str_starts_with($fotoAnterior, 'productos/')
            && !Producto::withTrashed()->where('foto', $fotoAnterior)->exists()) {
            $disco->delete($fotoAnterior);
        }

        return Respuesta::success(null, 'Producto guardado.');
    }

    private function comprimirFotoProducto(UploadedFile $foto): string
    {
        $ruta = $foto->getPathname();
        $dimensiones = @getimagesize($ruta);
        if (!$dimensiones) {
            throw ValidationException::withMessages(['foto' => 'No se pudieron leer las dimensiones de la foto.']);
        }
        if ($dimensiones[0] * $dimensiones[1] > 80000000) {
            throw ValidationException::withMessages(['foto' => 'La foto debe tener como máximo 80 megapíxeles.']);
        }

        $imagen = match ($dimensiones[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($ruta),
            IMAGETYPE_PNG => @imagecreatefrompng($ruta),
            IMAGETYPE_WEBP => @imagecreatefromwebp($ruta),
            IMAGETYPE_GIF => @imagecreatefromgif($ruta),
            IMAGETYPE_BMP => @imagecreatefrombmp($ruta),
            default => false,
        };
        if (!$imagen) {
            throw ValidationException::withMessages(['foto' => 'No se pudo leer la imagen. Prueba con JPG, PNG o WebP.']);
        }

        [$ancho, $alto] = $dimensiones;
        foreach ([1600, 1200, 900, 640] as $ladoMaximo) {
            $escala = min(1, $ladoMaximo / max($ancho, $alto));
            $anchoFinal = max(1, (int) round($ancho * $escala));
            $altoFinal = max(1, (int) round($alto * $escala));
            $copia = imagecreatetruecolor($anchoFinal, $altoFinal);
            imagealphablending($copia, false);
            imagesavealpha($copia, true);
            imagecopyresampled($copia, $imagen, 0, 0, 0, 0, $anchoFinal, $altoFinal, $ancho, $alto);

            ob_start();
            try {
                $convertida = imagewebp($copia, null, 78);
            } finally {
                $contenido = ob_get_clean();
            }

            if ($convertida && $contenido !== '' && strlen($contenido) < 1000000) {
                return $contenido;
            }
        }

        throw ValidationException::withMessages(['foto' => 'No se pudo comprimir la foto a menos de 1 MB.']);
    }

    public function eliminarProducto(Request $request)
    {
        if ($request->ajax()) {

            $id = $request->input('id');
            $usuario = Auth::user();

            $producto = Producto::whereNull('numero_serie')->findOrFail($id);
            $producto->usuario_eliminador_id = $usuario->id;
            $producto->save();

            Producto::destroy($id);

            $data = Respuesta::success(null, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }
    public function darBajaProducto(Request $request)
    {
        if ($request->ajax()) {

            $id = $request->input('id');
            $usuario = Auth::user();

            $producto = Producto::whereNull('numero_serie')->findOrFail($id);
            $producto->usuario_eliminador_id = $usuario->id;
            $producto->estado_producto = 'DE BAJA';
            $producto->save();

            $data = Respuesta::success(null, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    //ADICIONES EN MOVIMIENTOS
    public function ajaxStockSucursal(Request $request)
    {
        if ($request->ajax()) {
            $producto_id = $request->input('producto_id');

            $sucursales = Sucursal::withSum(['movimientos' => function ($query) use ($producto_id) {
                $query->where('producto_id', $producto_id);
            }], 'ingreso')
                ->withSum(['movimientos' => function ($query) use ($producto_id) {
                    $query->where('producto_id', $producto_id);
                }], 'salida')
                ->where('tipo', 'VENTA')
                ->get();
            $producto = Producto::whereNull('numero_serie')->findOrFail($producto_id);
            $valores = [
                'listado' => view('producto.ajaxStockSucursal')->with(compact('sucursales', 'producto'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function guardarCompra(Request $request)
    {
        $usuario = $request->user();
        $administrador = (int) $usuario->rol_id === 1;
        $datos = $request->validateWithBag('compra', [
            'sucursal_id' => $administrador
                ? ['required', 'integer', Rule::exists('sucursales', 'id')->where('tipo', 'VENTA')->whereNull('deleted_at')]
                : ['prohibited'],
            'proveedor_id' => 'required|exists:proveedores,id,deleted_at,NULL',
            'observacion' => 'nullable|string|max:500',
            'items' => 'required|array|min:1|max:200',
            'items.*.producto_id' => 'required|integer|distinct|exists:productos,id,deleted_at,NULL',
            'items.*.cantidad' => 'required|numeric|decimal:0,2|min:0.01|max:9999999999.99',
            'items.*.costo' => 'required|numeric|decimal:0,2|min:0|max:9999999999.99',
            'items.*.precio_venta' => 'required|numeric|decimal:0,2|min:0|max:9999999999.99',
        ]);
        $sucursal = $administrador ? $datos['sucursal_id'] : $usuario->puntoVenta?->sucursal_id;
        if ($sucursal === null) {
            throw ValidationException::withMessages([
                'sucursal_id' => 'Asigne una sucursal al usuario antes de registrar la compra.',
            ])->errorBag('compra');
        }

        DB::transaction(function () use ($datos, $usuario, $sucursal) {
            $referencia = (string) Str::uuid();
            $productos = Producto::whereIn('id', array_column($datos['items'], 'producto_id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($datos['items'] as $item) {
                $producto = $productos->get($item['producto_id']);
                abort_unless($producto && ! $producto->numero_serie, 422, 'El producto no pertenece al catálogo de ferretería.');
                $producto->update([
                    'proveedor_id' => $datos['proveedor_id'],
                    'usuario_modificador_id' => $usuario->id,
                    'precio_compra' => $item['costo'],
                    'precio_venta' => $item['precio_venta'],
                ]);

                $movimiento = new Movimiento([
                    'producto_id' => $producto->id,
                    'usuario_creador_id' => $usuario->id,
                    'sucursal_id' => $sucursal,
                    'ingreso' => $item['cantidad'],
                    'salida' => 0,
                    'fecha' => now(),
                    'descripcion' => 'COMPRA'.(! empty($datos['observacion']) ? ' | '.$datos['observacion'] : ''),
                ]);
                $movimiento->proveedor_id = $datos['proveedor_id'];
                $movimiento->referencia_compra = $referencia;
                $movimiento->costo_unitario = $item['costo'];
                $movimiento->precio_venta_registrado = $item['precio_venta'];
                $movimiento->save();
            }
        }, 3);

        return back()->with('compra_registrada', 'Compra registrada y existencias actualizadas.');
    }

    public function guardarStockSucursal(Request $request)
    {
        if ($request->ajax()) {

            $request->validate([
                'producto_id' => 'required',
                'sucursal_id' => 'required',
                'cantidad_ingreso' => 'required|numeric|decimal:0,2|min:0.01|max:9999999999.99',
            ]);

            $producto_id = $request->input('producto_id');
            $sucursal_id = $request->input('sucursal_id');
            $descripcion = $request->input('descripcion');
            $usuario     = Auth::user();
            abort_unless($usuario->rol_id == 1 || $usuario->puntoVenta?->sucursal_id == $sucursal_id, 403);

            $cantidad_ingreso = $request->input('cantidad_ingreso');
            $producto = Producto::whereNull('numero_serie')->findOrFail($producto_id);

            $nuevo              = new Movimiento();
            $nuevo->producto_id = $producto_id;
            $nuevo->sucursal_id = $sucursal_id;
            $nuevo->ingreso = $cantidad_ingreso;
            $nuevo->salida = 0;
            $nuevo->usuario_creador_id = $usuario->id;
            $nuevo->fecha = date('Y-m-d H:i:s');
            $nuevo->descripcion = 'AJUSTE DE INGRESO | '.$descripcion;
            $nuevo->save();

            $data = Respuesta::success($producto, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function guardarSalidaSucursal(Request $request)
    {
        if ($request->ajax()) {

            $request->validate([
                'salida_producto_id' => 'required',
                'salida_sucursal_id' => 'required',
                'cantidad_salida' => 'required|numeric|decimal:0,2|min:0.01|max:9999999999.99',
            ]);

            $producto_id = $request->input('salida_producto_id');
            $sucursal_id = $request->input('salida_sucursal_id');
            $descripcion = $request->input('salida_descripcion');
            $cantidad_salida = (float) $request->input('cantidad_salida');
            $usuario = Auth::user();
            abort_unless($usuario->rol_id == 1 || $usuario->puntoVenta?->sucursal_id == $sucursal_id, 403);

            return DB::transaction(function () use ($producto_id, $sucursal_id, $descripcion, $cantidad_salida, $usuario) {
                $producto = Producto::whereNull('numero_serie')->whereKey($producto_id)->lockForUpdate()->firstOrFail();

                $mov = new Movimiento;
                $enStock = $mov->cantidaDisponile($sucursal_id, $producto_id);

                if ($cantidad_salida <= 0 || $cantidad_salida > $enStock) {
                    return Respuesta::error(null, "No puede tener salidas con valor negativo o mayores a lo que se tiene en stock.\nVerifique por favor!");
                }

                $nuevo = new Movimiento;
                $nuevo->producto_id = $producto_id;
                $nuevo->sucursal_id = $sucursal_id;
                $nuevo->salida = $cantidad_salida;
                $nuevo->ingreso = 0;
                $nuevo->usuario_creador_id = $usuario->id;
                $nuevo->fecha = date('Y-m-d H:i:s');
                $nuevo->descripcion = 'AJUSTE DE SALIDA | '.$descripcion;
                $nuevo->save();

                return Respuesta::success($producto, 'Ajuste de salida registrado.');
            }, 3);
        } else {
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function ajaxFormTransferencia(Request $request)
    {
        if ($request->ajax()) {
            $producto_id = $request->input('producto_id');

            $sucursales = Sucursal::where('tipo', 'VENTA')->get();
            $sucursalesSalida = Sucursal::with(['movimientos'])
                ->whereHas('movimientos', function ($q) use ($producto_id) {
                    $q->where('producto_id', $producto_id);
                })
                ->where('tipo', 'VENTA')
                ->get();

            $producto = Producto::find($producto_id);

            $valores = [
                'formulario' => view('producto.ajaxFormTransferencia')->with(compact(['sucursales', 'sucursalesSalida', 'producto_id', 'producto']))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function guardarTransferenciaSucursal(Request $request)
    {
        $request->merge([
            'de_sucursal_id' => $request->input('sucursal1_id'),
            'a_sucursal_id' => $request->input('sucursal2_id'),
            'carrito' => json_encode([[
                'producto_id' => $request->input('producto_transferencia_id'),
                'cantidad' => $request->input('salida'),
            ]]),
            'con_recepcion' => false,
        ]);

        return app(TransferenciaController::class)->guardarTransferencia($request);
    }

    //EXCEL
    public function descargarFormatoImportarExcel(Request $request)
    {
        if ($request->ajax()) {
            // generacion del excel
            $fileName    = 'ImportarServiciosProductos.xlsx';
            $libro       = new Spreadsheet();
            $hoja        = $libro->getActiveSheet();

            $hoja->getColumnDimension('A')->setWidth(50);
            $hoja->getColumnDimension('B')->setWidth(40);
            $hoja->getColumnDimension('C')->setWidth(40);
            $hoja->getColumnDimension('D')->setWidth(20);
            $hoja->getColumnDimension('E')->setWidth(20);
            $hoja->getColumnDimension('F')->setWidth(20);
            $hoja->getColumnDimension('G')->setWidth(50);
            $hoja->getColumnDimension('H')->setWidth(50);

            // CREAMOS LA HOJA
            $hojaListaProveedor = $libro->createSheet();
            $hojaListaProveedor->setTitle('ListaProveedores');

            $proveedores = Proveedor::orderBy('nombre', 'asc')
                ->pluck('nombre')
                ->toArray();

            $valoresProveedores = $proveedores;
            foreach ($valoresProveedores as $key => $valor)
                $hojaListaProveedor->setCellValue('A' . ($key + 1), $valor);

            $listaRangoProveedores = 'ListaProveedores!$A$1:$A$' . count($valoresProveedores);
            // dd($listaRangoProveedores, $valoresProveedores);

            // CREAMOS LA HOJA
            $hojaListaCategoria = $libro->createSheet();
            $hojaListaCategoria->setTitle('ListaCategorias');

            $categorias = Categoria::orderBy('nombre', 'asc')
                ->pluck('nombre')
                ->toArray();

            $valoresCategorias = $categorias;
            foreach ($valoresCategorias as $key => $valor)
                $hojaListaCategoria->setCellValue('A' . ($key + 1), $valor);

            $listaRangoCategorias = 'ListaCategorias!$A$1:$A$' . count($valoresCategorias);

            //Hoja principal continuacion
            $hoja->setCellValue('A1', "PRODUCTOS PARA IMPORTAR AL SISTEMA");

            $hoja->setCellValue('A2', "NOMBRE");
            $hoja->setCellValue('B2', "CATEGORÍA");
            $hoja->setCellValue('C2', "PROVEEDOR");
            $hoja->setCellValue('D2', "PRECIO COMPRA");
            $hoja->setCellValue('E2', "PRECIO VENTA");
            $hoja->setCellValue('F2', "MINIMO STOCK");
            $hoja->setCellValue('G2', "CARACTERISTICAS");
            $hoja->setCellValue('H2', 'MULTIUSO');
            $hoja->setCellValue('I2', 'CÓDIGO');
            $hoja->setCellValue('J2', 'UNIDAD DE MEDIDA');
            $hoja->setCellValue('K2', 'PAÍS DE ORIGEN');
            $hoja->setCellValue('L2', 'PRECIO B');
            $hoja->setCellValue('M2', 'PRECIO C');
            $hoja->setCellValue('N2', 'FAMILIA');
            $hoja->getStyle('I3:I1000')->getNumberFormat()->setFormatCode('@');
            $hoja->getStyle('A2:N2')->getFont()->setBold(true);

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

            $hoja->mergeCells('A1:H1');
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
            $hoja->getStyle('A2:H2')->applyFromArray($encabezadoStyle);

            $contadorCeldas = 3;
            for ($i = $contadorCeldas; $i <= 1000; $i++) {

                // de aqui el seleccionable
                $validacionDuenio = $hoja->getCell('B' . $i)->getDataValidation();
                $validacionDuenio->setType(DataValidation::TYPE_LIST);
                $validacionDuenio->setErrorStyle(DataValidation::STYLE_STOP);
                $validacionDuenio->setAllowBlank(true);
                $validacionDuenio->setShowInputMessage(true);
                $validacionDuenio->setShowErrorMessage(true);
                $validacionDuenio->setShowDropDown(true);
                $validacionDuenio->setErrorTitle('Valor inválido');
                $validacionDuenio->setError('El valor ingresado no es válido.');
                $validacionDuenio->setPromptTitle('Seleccione de la lista');
                $validacionDuenio->setPrompt('Seleccione un valor de la lista.');
                $validacionDuenio->setFormula1($listaRangoCategorias);

                $validacionDuenio = $hoja->getCell('C' . $i)->getDataValidation();
                $validacionDuenio->setType(DataValidation::TYPE_LIST);
                $validacionDuenio->setErrorStyle(DataValidation::STYLE_STOP);
                $validacionDuenio->setAllowBlank(true);
                $validacionDuenio->setShowInputMessage(true);
                $validacionDuenio->setShowErrorMessage(true);
                $validacionDuenio->setShowDropDown(true);
                $validacionDuenio->setErrorTitle('Valor inválido');
                $validacionDuenio->setError('El valor ingresado no es válido.');
                $validacionDuenio->setPromptTitle('Seleccione de la lista');
                $validacionDuenio->setPrompt('Seleccione un valor de la lista.');
                $validacionDuenio->setFormula1($listaRangoProveedores);

                $contadorCeldas++;
            }

            // Proteger la hoja con la lista para evitar modificaciones
            $hojaListaCategoria->getProtection()->setSheet(true);
            $hojaListaCategoria->getProtection()->setSort(true);
            $hojaListaCategoria->getProtection()->setInsertRows(true);
            $hojaListaCategoria->getProtection()->setFormatCells(true);

            // Proteger la hoja con la lista para evitar modificaciones
            $hojaListaProveedor->getProtection()->setSheet(true);
            $hojaListaProveedor->getProtection()->setSort(true);
            $hojaListaProveedor->getProtection()->setInsertRows(true);
            $hojaListaProveedor->getProtection()->setFormatCells(true);

            // Aplicar bordes a las celdas de datos
            $hoja->getStyle('A3:H' . ($contadorCeldas - 1))->applyFromArray([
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

    public function importarServiciosProductosExcel(Request $request)
    {
        if ($request->ajax()) {
            $request->validate([
                'excel_producto_masivo' => 'required|file|mimes:xlsx,xls',
            ]);

            if (! $request->hasFile('excel_producto_masivo') || ! $request->file('excel_producto_masivo')->isValid()) {
                return back()->withError('Error al subir el archivo.');
            }

            $archivo = $request->file('excel_producto_masivo');
            $spreadsheet = IOFactory::load($archivo);
            $hoja = $spreadsheet->getActiveSheet();
            $rows = $hoja->toArray();

            $usuario = Auth::user();
            $errores = [];

            $contador = 0;

            foreach ($rows as $key => $row) {
                if ($key < 2) continue; // Saltar encabezados

                $nombre = $row[0]; //NOMBRE
                $categoriaNombre = $row[1]; //"CATEGORÍA
                $proveedorNombre = $row[2]; //PROVEEDOR
                $precio_compra   = $row[3]; //"PRECIO COMPRA
                $precio_venta    = $row[4]; //"PRECIO VENTA
                $minimo_stock    = $row[5]; //"MINIMO STOCK
                $caracteristicas = $row[6] ?? null; //CARACTERISTICAS
                $multiuso        = $row[7] ?? null; //MULTIUSO

                if (empty($nombre) && empty($categoriaNombre) && empty($proveedorNombre) && empty($precio_compra) && empty($precio_venta) && empty($minimo_stock)) {
                    break;
                }

                if (empty($nombre)) {
                    $errores[] = [
                        'fila' => $key + 1,
                        'texto' => 'El producto no tiene nombre alguno, complete el campo',
                        'datos' => $row
                    ];
                    continue;
                }

                $categoria = Categoria::where('nombre', $categoriaNombre)->first();
                $proveedor = Proveedor::where('nombre', $proveedorNombre)->first();

                if (!$categoria || !$proveedor) {
                    $errores[] = [
                        'fila' => $key + 1,
                        'texto' => 'Proveedor, categoría no encontrada',
                        'datos' => $row
                    ];
                    continue;
                }

                if (!is_numeric($precio_compra) || !is_numeric($precio_venta) || !is_numeric($minimo_stock)) {
                    $errores[] = [
                        'fila' => $key + 1,
                        'texto' => 'Precio(s) inválido(s) o Minimo stock invalido',
                        'datos' => $row
                    ];
                    continue;
                }

                $codigo = trim((string) ($row[8] ?? ''));
                $unidad = UnidadMedida::where('descripcion', trim((string) ($row[9] ?? '')))->first();
                $validacion = validator([
                    'familia' => isset($row[13]) ? trim((string) $row[13]) : null,
                    'codigo' => $codigo, 'precio_b' => $row[11] ?? null, 'precio_c' => $row[12] ?? null,
                ], [
                    'codigo' => 'required|string|max:80|unique:productos,codigo',
                    'familia' => 'nullable|string|max:100',
                    'precio_b' => 'required|numeric|decimal:0,2|min:0|max:9999999999.99',
                    'precio_c' => 'required|numeric|decimal:0,2|min:0|max:9999999999.99',
                ]);
                if (!$unidad || $validacion->fails()) {
                    $errores[] = [
                        'fila' => $key + 1,
                        'texto' => 'Revisa el código, la familia, la unidad de medida y los precios B y C.',
                        'datos' => $row,
                    ];
                    continue;
                }

                $nuevo = new Producto();
                $nuevo->usuario_creador_id = $usuario->id;
                $nuevo->categoria_id   = $categoria->id;
                $nuevo->proveedor_id       = $proveedor->id;
                $nuevo->nombre             = $nombre;
                $nuevo->codigo = $codigo;
                $nuevo->familia = $validacion->validated()['familia'];
                $nuevo->unidad_medida_id = $unidad->id;
                $nuevo->pais_origen = isset($row[10]) ? mb_substr((string) $row[10], 0, 100) : null;
                $nuevo->precio_venta_b = $row[11];
                $nuevo->precio_venta_c = $row[12];
                $nuevo->precio_compra      = $precio_compra;
                $nuevo->precio_venta       = $precio_venta;
                $nuevo->minimo_stock       = $minimo_stock;
                $nuevo->caracteristicas    = $caracteristicas;
                $nuevo->multiuso           = $multiuso;
                $nuevo->estado_producto  = 'DISPONIBLE';
                $nuevo->save();

                $contador++;
            }

            if (count($errores) > 0) {
                return [
                    'estado' => 'warning',
                    'titulo' => $contador == 0 ? 'ERROR!' : 'SE REGISTRO, PERO HAY OBSERVACIONES',
                    'text'   => 'Algunos registros no pudieron ser importados',
                    'errores' => $errores
                ];
            }

            if ($contador == 0) {
                return ['estado' => 'error', 'text' => 'No se realizo ningun registro, revise su archivo excel.'];
            }

            return ['estado' => 'success', 'text' => 'Productos importados correctamente'];
        }

        return ['estado' => 'error', 'text' => 'Petición inválida'];
    }

    public function busqueda()
    {
        $categorias = Categoria::all();
        $sucursales = Sucursal::where('tipo', 'VENTA')->get();

        return view('producto.busqueda')->with(compact('categorias', 'sucursales'));
    }

    public function ajaxListadoBusqueda(Request $request)
    {
        $movimientos = Movimiento::query()
            ->join('productos', 'productos.id', '=', 'movimientos.producto_id')
            ->join('sucursales', 'sucursales.id', '=', 'movimientos.sucursal_id')
            ->leftJoin('categorias', 'categorias.id', '=', 'productos.categoria_id')
            ->leftJoin('unidad_medidas', 'unidad_medidas.id', '=', 'productos.unidad_medida_id')
            ->whereNull('productos.numero_serie')->whereNull('productos.deleted_at')->whereNull('sucursales.deleted_at')
            ->when($request->input('sucursal_id'), fn ($q, $id) => $q->where('sucursales.id', $id))
            ->when($request->input('categoria_id'), fn ($q, $id) => $q->where('categorias.id', $id))
            ->when($request->input('nombre_producto'), fn ($q, $texto) => $q->where(fn ($q) =>
                $q->where('productos.nombre', 'like', "%$texto%")->orWhere('productos.codigo', 'like', "%$texto%")))
            ->select('productos.codigo', 'productos.nombre as producto', 'unidad_medidas.descripcion as unidad',
                'sucursales.nombre as sucursal', 'categorias.nombre as categoria')
            ->selectRaw('COALESCE(SUM(movimientos.ingreso), 0) - COALESCE(SUM(movimientos.salida), 0) as cantidad')
            ->groupBy('productos.id', 'sucursales.id', 'categorias.id', 'unidad_medidas.id')
            ->orderBy('productos.nombre')->get();

        return Respuesta::success([
            'listado' => view('producto.ajaxListadoBusqueda', compact('movimientos'))->render(),
        ], 'Existencias por sucursal.');
    }

    public function datosProductoLote(Request $request){

        if($request->ajax()){

            $prodcuto_id = $request->input('producto');

            $producto = Producto::find($prodcuto_id);

            // $productos = Producto::where('nombre', $producto->nombre)->get();
            $productos = Producto::select(
                                    'productos.*',
                                    'movimientos.sucursal_id',
                                    'sucursales.nombre AS sucursal_nombre'
                                )
                                    ->with('categoria')
                                    ->selectRaw('SUM(movimientos.ingreso) - SUM(movimientos.salida) AS stock')
                                    ->join('movimientos', 'movimientos.producto_id', '=', 'productos.id')
                                    ->join('sucursales', 'sucursales.id', '=', 'movimientos.sucursal_id')
                                    ->where('productos.nombre', $producto->nombre)
                                    ->where('productos.estado_producto', 'DISPONIBLE')
                                    ->whereNull('movimientos.deleted_at')
                                    ->groupBy(
                                        'productos.id',
                                        'movimientos.sucursal_id',
                                        'sucursales.nombre'
                                    )
                                    ->havingRaw('SUM(movimientos.ingreso) - SUM(movimientos.salida) > 0')
                                    ->get();

            // Sucursales únicas
            $sucursales = $productos->map(function ($producto) {
                                            return [
                                                'id' => $producto->sucursal_id,
                                                'nombre' => $producto->sucursal_nombre,
                                            ];
                                        })
                                        ->unique('id')
                                        ->values();

            // Categorías únicas
            // $categorias = $productos->pluck('categoria_id')->filter()->unique()->values();
            $categorias = $productos->pluck('categoria')->filter()->unique('id')->values();

            // Subcategorías únicas

            $valores = [
                'sucursales' => $sucursales,
                'categorias' => $categorias,
                'productos' => $productos,
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function guardarProductoLote(Request $request){

        if($request->all()){

            // dd($request->all());

            $sucursal_id      = $request->input('cambio_nombre_lote_sucursal_id');
            $categoria_id     = $request->input('cambio_nombre_lote_categoria_id');

            $nombre           = $request->input('cambio_nombre_lote_nombre');
            $precio_venta     = $request->input('cambio_nombre_lote_precio_venta');
            $garantia         = $request->input('cambio_nombre_lote_garantia');
            $usuario = Auth::user();

            // IMPORTANTE: debe ser el nombre ORIGINAL utilizado en datosProductoLote()
            $nombre_original = $request->input('nombre_original');

            $query = Producto::query()
                ->select(
                    'productos.id',
                    'movimientos.sucursal_id'
                )
                ->join('movimientos', 'movimientos.producto_id', '=', 'productos.id')
                ->where('productos.nombre', $nombre_original)
                ->where('productos.estado_producto', 'DISPONIBLE')
                ->whereNull('movimientos.deleted_at');

            // FILTRO SUCURSAL
            if ($request->filled('cambio_nombre_lote_sucursal_id')) {
                $query->where('movimientos.sucursal_id', $sucursal_id);
            }

            // FILTRO CATEGORÍA
            if ($request->filled('cambio_nombre_lote_categoria_id')) {
                $query->where('productos.categoria_id', $categoria_id);
            }

            // MISMA AGRUPACIÓN Y CONDICIÓN DE STOCK
            $query->groupBy(
                'productos.id',
                'movimientos.sucursal_id'
            )
                ->havingRaw(
                    'SUM(movimientos.ingreso) - SUM(movimientos.salida) > 0'
                );

            $productos = $query->get();
            $productosIds = $productos->pluck('id')->unique()->values()->all();

            // Preparar los campos que se van a modificar
            $datosActualizar = [
                'usuario_modificador_id' => $usuario->id,
            ];

            // Solo actualizar los campos que tengan valores
            if ($request->filled('cambio_nombre_lote_nombre')) {
                $datosActualizar['nombre'] = $nombre;
            }

            if ($request->filled('cambio_nombre_lote_precio_venta')) {
                $datosActualizar['precio_venta'] = $precio_venta;
            }

            if ($request->filled('cambio_nombre_lote_garantia')) {
                $datosActualizar['garantia'] = $garantia;
            }

            // Actualizar únicamente los productos filtrados
            $cantidadActualizados = 0;

            if ( count($datosActualizar) > 1 && !empty($productosIds) ) {
                $cantidadActualizados = Producto::whereIn('id', $productosIds)->update($datosActualizar);
            }

            $valores = [
                'cantidadActualizados' => $cantidadActualizados
            ];

            $data = Respuesta::success($valores, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;

    }

    public function migracionProducto(Request $request){
        $path = public_path('assets/migration/PARA_MIGRACION_SIST_NUEVO.xlsx');

        $spreadsheet = IOFactory::load($path);
        $hoja        = $spreadsheet->getSheet(0);
        $data        = $hoja->toArray();
        $usuario = Auth::user();

        $productos = [];

        foreach ($data as $index => $row) {

            // Saltar encabezado
            if ($index == 0) continue;

            // Saltar filas vacías
            if (empty(trim((string) $row[0]))) continue;

            $codigo_producto     = trim((string) $row[0]);
            $nombre_producto     = trim((string) $row[1]);
            $unidad_medidaNombre = trim((string) $row[2]);
            $pais_origen         = trim((string) $row[3]);
            $precio_compra       = $row[4];
            $precio_a            = $row[5];
            $precio_b            = $row[6];
            $precio_c            = $row[7];
            $familia             = trim((string) $row[8]);
            $categoriaNombre     = trim((string) $row[9]);

            // VERIFICAMOS SI EXISTE LA UNIDAD DE MEDIDA
            $unidadMedida = UnidadMedida::where('descripcion',$unidad_medidaNombre)->first();
            if(is_null($unidadMedida)){
                $unidadMedida                     = new UnidadMedida();
                $unidadMedida->usuario_creador_id = $usuario->id;
                $unidadMedida->descripcion        = $unidad_medidaNombre;
                $unidadMedida->save();
            }

            // AHORA VERIFICAMOS LA CATEGORIA
            $categoria = Categoria::where('nombre', $categoriaNombre)->first();
            if(is_null($categoria)){
                $categoria                     = new Categoria();
                $categoria->usuario_creador_id = $usuario->id;
                $categoria->nombre             = $categoriaNombre;
                $categoria->save();
            }

            $producto                     = new Producto();
            $producto->usuario_creador_id = $usuario->id;
            $producto->unidad_medida_id   = $unidadMedida->id;
            $producto->categoria_id       = $categoria->id;
            $producto->nombre             = $nombre_producto;
            $producto->precio_compra      = $precio_compra;
            $producto->precio_venta       = $precio_a;
            $producto->minimo_stock       = 10;
            $producto->estado_producto    = 'DISPONIBLE';
            $producto->codigo             = $codigo_producto;
            $producto->pais_origen        = $pais_origen;
            $producto->precio_venta_b     = $precio_b;
            $producto->precio_venta_c     = $precio_c;
            $producto->familia            = $familia;
            $producto->save();



            // dd(
            //     $codigo_producto,
            //     $nombre_producto,
            //     $unidad_medida,
            //     $pais_origen,
            //     $precio_compra,
            //     $precio_a,
            //     $precio_b,
            //     $precio_c,
            //     $familia,
            //     $categoria
            // );

            $productos[] = [
                'fila_excel'      => $index + 1,
                'codigo_producto' => $codigo_producto,
                'nombre_producto' => $nombre_producto,
                'unidad_medida'   => $unidadMedida,
                'pais_origen'     => $pais_origen,
                'precio_compra'   => $precio_compra,
                'precio_a'        => $precio_a,
                'precio_b'        => $precio_b,
                'precio_c'        => $precio_c,
                'familia'         => $familia,
                'categoria'       => $categoria,
            ];
        }

        dd($productos);
    }

}


