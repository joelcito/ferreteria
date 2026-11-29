<?php

namespace App\Http\Controllers;

use Dompdf\Dompdf;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Utils\Respuesta;
use App\Models\Categoria;
use App\Models\Proveedor;
use App\Models\Movimiento;
use Illuminate\Support\Str;
use App\Models\SubCategoria;
use App\Models\TipoProducto;
use App\Models\UnidadMedida;
use Illuminate\Http\Request;
use App\Models\Transferencia;
use App\Models\DependeActividad;
use App\Models\ProductoServicio;
use Illuminate\Support\Facades\DB;
use App\Models\TransferenciaDetalle;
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
        $subCategorias = SubCategoria::all();
        $depende_actividades = DependeActividad::all();
        $productoServicios = ProductoServicio::all();

        return view('producto.listado')->with(compact(['sucursales', 'categorias', 'subCategorias']));
    }

    public function ajaxListado(Request $request)
    {
        if ($request->ajax()) {
            $productos = Producto::with(['movimientos' => function ($query) {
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

    public function listadoSerie()
    {
        $user = Auth::user();
        $sucursales = Sucursal::where('tipo', 'VENTA')->get();
        $categorias = Categoria::all();
        $subCategorias = SubCategoria::all();

        return view('producto.listadoSerie')->with(compact(['user', 'sucursales', 'categorias', 'subCategorias']));
    }

    // public function ajaxListadoSerie(Request $request)
    // {
    //     if (!$request->ajax()) {
    //         return response()->json([
    //             'error' => 'Petición inválida'
    //         ], 400);
    //     }

    //     $productos = Producto::query()
    //         ->whereNotNull('numero_serie')
    //         // ->where('estado_producto', '!=', 'VENDIDO')
    //         ->with([
    //             'movimientos' => function ($q) {
    //                 $q->select(
    //                     'id',
    //                     'producto_id',
    //                     'sucursal_id'
    //                 )
    //                     ->orderBy('id', 'ASC');
    //             },

    //             'movimientos.sucursal:id,nombre'
    //         ])

    //         ->orderBy('id', 'DESC');

    //         if ($request->filled('estado_producto')) {
    //             $productos->where(
    //                 'estado_producto',
    //                 $request->estado_producto
    //             );
    //         }

    //         if ($request->filled('sucursal')) {
    //             $sucursalId = $request->sucursal;
    //             $productos->whereHas('movimientos', function ($q) use ($sucursalId) {
    //                 $q->where('sucursal_id', $sucursalId)
    //                 ->whereRaw("
    //                     movimientos.id = (
    //                         SELECT MAX(m2.id)
    //                         FROM movimientos AS m2
    //                         WHERE m2.producto_id = movimientos.producto_id
    //                         AND m2.deleted_at IS NULL
    //                     )
    //                 ");
    //             });
    //         }


    //     return DataTables::eloquent($productos)

    //         // ======================================================
    //         // SUCURSAL
    //         // ======================================================
    //         // ->addColumn('sucursal', function ($prod) {

    //         //     $movimiento = $prod->movimientos->first();

    //         //     return optional($movimiento?->sucursal)->nombre ?? '-';
    //         // })
    //         // ->filterColumn('sucursal', function ($query, $keyword) {

    //         //     $query->whereHas('movimientos.sucursal', function ($q) use ($keyword) {

    //         //         $q->where('nombre', 'LIKE', "%{$keyword}%");
    //         //     });
    //         // })
    //         ->addColumn('sucursal', function ($prod) {

    //             $movimiento = $prod->movimientos
    //                 ->sortByDesc('id')
    //                 ->first();

    //             return $movimiento?->sucursal?->nombre ?? '-';
    //         })
    //         ->filterColumn('sucursal', function ($query, $keyword) {

    //             $query->whereHas('movimientos', function ($q) use ($keyword) {

    //                 $q->whereRaw("
    //                     movimientos.id = (
    //                         SELECT MAX(m2.id)
    //                         FROM movimientos AS m2
    //                         WHERE m2.producto_id = movimientos.producto_id
    //                         AND m2.deleted_at IS NULL
    //                     )
    //                 ");

    //                 $q->whereHas('sucursal', function ($s) use ($keyword) {
    //                     $s->where('nombre', 'LIKE', "%{$keyword}%");
    //                 });
    //             });
    //         })

    //         // ======================================================
    //         // ESTADO
    //         // ======================================================
    //         ->addColumn('estado_badge', function ($prod) {

    //             return match ($prod->estado_producto) {

    //                 'DISPONIBLE' =>
    //                 '<span class="badge badge-success">DISPONIBLE</span>',

    //                 'VENDIDO' =>
    //                 '<span class="badge badge-dark">VENDIDO</span>',

    //                 'EN SOPORTE' =>
    //                 '<span class="badge badge-warning">EN SOPORTE</span>',

    //                 'DE BAJA' =>
    //                 '<span class="badge badge-danger">DE BAJA</span>',

    //                 default =>
    //                 $prod->estado_producto,
    //             };
    //         })

    //         // ======================================================
    //         // ACCIONES
    //         // ======================================================
    //         ->addColumn('acciones', function ($prod) {

    //             if (
    //                 in_array(
    //                     $prod->estado_producto,
    //                     ['DE BAJA', 'VENDIDO']
    //                 )
    //             ) {
    //                 return '';
    //             }

    //             $json = htmlspecialchars(
    //                 json_encode($prod),
    //                 ENT_QUOTES,
    //                 'UTF-8'
    //             );

    //             $html = '
    //         <div class="btn-group">

    //             <button
    //                 type="button"
    //                 class="btn btn-sm btn-info dropdown-toggle"
    //                 data-bs-toggle="dropdown"
    //                 aria-expanded="false">

    //                 Opciones

    //             </button>

    //             <ul class="dropdown-menu">';

    //                 // ==================================================
    //                 // SOPORTE
    //                 // ==================================================
    //                 if ($prod->estado_producto == "DISPONIBLE") {

    //                     $html .= '
    //                     <li>
    //                         <button
    //                             class="dropdown-item"
    //                             type="button"
    //                             onclick=\'guardarSoporte(' . $json . ')\'>
    //                             <i class="fa fa-gears"></i> Soporte
    //                         </button>
    //                     </li>';
    //                 }


    //                     // ==================================================
    //                     // TRANSFERENCIA
    //                     // ==================================================
    //                 $html .= '
    //                     <li>
    //                         <button
    //                             class="dropdown-item"
    //                             type="button"
    //                             onclick=\'transferenciaSucursal(' . $json . ')\'>
    //                             <i class="fa fa-arrow-right"></i> Transferencia
    //                         </button>
    //                     </li>
    //                     ';

    //                 if(Auth::user()->rol_id == 1){
    //                     $html .= '
    //                         <li>
    //                             <button
    //                                 class="dropdown-item"
    //                                 type="button"
    //                                 onclick=\'editarProducto(' . $json . ')\'>
    //                                 <i class="fa fa-edit"></i> Editar
    //                             </button>
    //                         </li>
    //                         ';
    //                     $html .= '
    //                         <li>
    //                             <button
    //                                 class="dropdown-item"
    //                                 type="button"
    //                                 onclick=\'eliminarProducto(' . $json . ')\'>
    //                                 <i class="fa fa-trash"></i> Dar de Baja
    //                             </button>
    //                         </li>
    //                         ';

    //                     $html .= '
    //                         <li>
    //                             <button
    //                                 class="dropdown-item"
    //                                 type="button"
    //                                 onclick=\'datosProductoLote(' . $json . ')\'>
    //                                 <i class="fa fa-edit"></i> Editar por Lote
    //                             </button>
    //                         </li>
    //                         ';
    //                 }

    //             $html .= '
    //                 </ul>
    //             </div>';

    //             return $html;
    //         })

    //         // ======================================================
    //         // COLUMNAS HTML
    //         // ======================================================
    //         ->rawColumns([
    //             'estado_badge',
    //             'acciones'
    //         ])

    //         ->make(true);
    // }

    public function ajaxListadoSerie(Request $request)
    {
        if (!$request->ajax()) {
            return response()->json([
                'error' => 'Petición inválida'
            ], 400);
        }

        // ======================================================
        // CONSULTA PRINCIPAL
        // ======================================================
        $productos = Producto::query()
            ->whereNotNull('numero_serie')
            ->with([
                'ultimoMovimiento' => function ($q) {
                    $q->select(
                        'movimientos.id',
                        'movimientos.producto_id',
                        'movimientos.sucursal_id'
                    );
                },
                'ultimoMovimiento.sucursal:id,nombre'
            ])
            ->orderByDesc('id');

        // ======================================================
        // FILTRO POR ESTADO
        // ======================================================
        if ($request->filled('estado_producto')) {

            $productos->where(
                'estado_producto',
                $request->estado_producto
            );
        }

        // ======================================================
        // FILTRO POR SUCURSAL
        // ======================================================
        if ($request->filled('sucursal')) {

            $sucursalId = $request->sucursal;

            $productos->whereHas('ultimoMovimiento', function ($q) use ($sucursalId) {
                $q->where('sucursal_id', $sucursalId);
            });
        }

        // ======================================================
        // DATATABLES
        // ======================================================
        return DataTables::eloquent($productos)

            // ==================================================
            // SUCURSAL
            // ==================================================
            ->addColumn('sucursal', function ($prod) {

                return $prod->ultimoMovimiento?->sucursal?->nombre ?? '-';
            })

            ->filterColumn('sucursal', function ($query, $keyword) {

                $query->whereHas('ultimoMovimiento.sucursal', function ($q) use ($keyword) {
                    $q->where('nombre', 'LIKE', "%{$keyword}%");
                });
            })

            // ==================================================
            // ESTADO
            // ==================================================
            ->addColumn('estado_badge', function ($prod) {

                return match ($prod->estado_producto) {

                    'DISPONIBLE' =>
                        '<span class="badge badge-success">DISPONIBLE</span>',

                    'VENDIDO' =>
                        '<span class="badge badge-dark">VENDIDO</span>',

                    'EN SOPORTE' =>
                        '<span class="badge badge-warning">EN SOPORTE</span>',

                    'DE BAJA' =>
                        '<span class="badge badge-danger">DE BAJA</span>',

                    default =>
                        $prod->estado_producto,
                };
            })

            // ==================================================
            // ACCIONES
            // ==================================================
            ->addColumn('acciones', function ($prod) {

                if (
                    in_array(
                        $prod->estado_producto,
                        ['DE BAJA', 'VENDIDO']
                    )
                ) {
                    return '';
                }

                // Mantener estructura movimientos[0] para
                // compatibilidad con funciones JavaScript existentes
                $movimiento = $prod->ultimoMovimiento;

                $datosProducto = $prod->toArray();

                $datosProducto['movimientos'] = $movimiento
                    ? [[
                        'id' => $movimiento->id,
                        'producto_id' => $movimiento->producto_id,
                        'sucursal_id' => $movimiento->sucursal_id,
                        'sucursal' => $movimiento->sucursal?->toArray()
                    ]]
                    : [];

                $datosProducto['sucursal_actual_id'] =
                    $movimiento?->sucursal_id;

                $json = htmlspecialchars(
                    json_encode($datosProducto),
                    ENT_QUOTES,
                    'UTF-8'
                );

                $html = '
                    <div class="btn-group">

                        <button
                            type="button"
                            class="btn btn-sm btn-info dropdown-toggle"
                            data-bs-toggle="dropdown"
                            aria-expanded="false">

                            Opciones

                        </button>

                        <ul class="dropdown-menu">';

                // ==================================================
                // SOPORTE
                // ==================================================
                if ($prod->estado_producto == "DISPONIBLE") {

                    $html .= '
                        <li>
                            <button
                                class="dropdown-item"
                                type="button"
                                onclick=\'guardarSoporte(' . $json . ')\'>

                                <i class="fa fa-gears"></i> Soporte

                            </button>
                        </li>';
                }

                // ==================================================
                // TRANSFERENCIA
                // ==================================================
                $html .= '
                    <li>
                        <button
                            class="dropdown-item"
                            type="button"
                            onclick=\'transferenciaSucursal(' . $json . ')\'>

                            <i class="fa fa-arrow-right"></i> Transferencia

                        </button>
                    </li>';

                // ==================================================
                // OPCIONES ADMINISTRADOR
                // ==================================================
                if (Auth::user()->rol_id == 1) {

                    // EDITAR
                    $html .= '
                        <li>
                            <button
                                class="dropdown-item"
                                type="button"
                                onclick=\'editarProducto(' . $json . ')\'>

                                <i class="fa fa-edit"></i> Editar

                            </button>
                        </li>';

                    // DAR DE BAJA
                    $html .= '
                        <li>
                            <button
                                class="dropdown-item"
                                type="button"
                                onclick=\'eliminarProducto(' . $json . ')\'>

                                <i class="fa fa-trash"></i> Dar de Baja

                            </button>
                        </li>';

                    // EDITAR POR LOTE
                    $html .= '
                        <li>
                            <button
                                class="dropdown-item"
                                type="button"
                                onclick=\'datosProductoLote(' . $json . ')\'>

                                <i class="fa fa-edit"></i> Editar por Lote

                            </button>
                        </li>';
                }

                $html .= '
                        </ul>
                    </div>';

                return $html;
            })

            // ==================================================
            // COLUMNAS HTML
            // ==================================================
            ->rawColumns([
                'estado_badge',
                'acciones'
            ])

            ->make(true);
    }

    public function guardarProducto(Request $request)
    {
        if ($request->ajax()) {

            $request->validate([
                'nombre' => 'required',
                'precio_compra' => 'required',
                'precio_venta' => 'required',
                'numero_serie' => 'nullable',
                'minimo_stock' => 'required_if:numero_serie,null',
                'categoria_id' => 'required',
                'sub_categoria_id' => 'required',
                'garantia' => 'required_unless:numero_serie,null',
                //'numero_imei' => 'required',
            ]);

            $id = $request->input('id');

            $caracteristicas = $request->input('caracteristicas');
            $multiuso = $request->input('multiuso');
            $nombre        = $request->input('nombre');
            $sub_categoria_id = $request->input('sub_categoria_id');
            $numero_imei   = $request->input('numero_imei');
            $numero_serie  = $request->input('numero_serie');
            $precio_compra = $request->input('precio_compra');
            $precio_venta  = $request->input('precio_venta');
            $minimo_stock  = $request->input('minimo_stock');
            $garantia  = $request->input('garantia');
            $accesorio  = $request->input('accesorio') ?? 'false';
            $usuario       = Auth::user();

            if (isset($numero_serie)) {
                if ($usuario->rol_id == 1) {
                    $request->validate([
                        'select_sucursal_id' => 'required'
                    ]);
                    $sucursal_id = $request->input('select_sucursal_id');
                } else {
                    $sucursal_id = $usuario->puntoVenta->sucursal_id;
                }
            }

            if ($id == 0) {
                if (isset($numero_serie)) {
                    $request->validate([
                        'numero_serie' => 'unique:productos,numero_serie'
                    ]);
                }
                $producto                     = new Producto();
                $producto->usuario_creador_id = $usuario->id;
                $producto->estado_producto  = 'DISPONIBLE';
            } else {
                if (isset($numero_serie) && $existe = Producto::where('numero_serie', $numero_serie)->where('id', '!=', $id)->first()) {
                    $request->validate([
                        'numero_serie' => 'unique:productos,numero_serie'
                    ]);
                }
                $producto = Producto::find($id);
                $producto->usuario_modificador_id = $usuario->id;
            }

            $producto->caracteristicas = $caracteristicas;
            $producto->multiuso = $multiuso;
            $producto->nombre = $nombre;
            $producto->sub_categoria_id = $sub_categoria_id;
            $producto->numero_serie  = $numero_serie;
            $producto->numero_imei   = $numero_imei;
            $producto->precio_compra = $precio_compra;
            $producto->precio_venta  = $precio_venta;
            $producto->minimo_stock  = $minimo_stock;
            $producto->garantia  = $garantia;
            $producto->accesorio  = $accesorio == 'true' ? true : false;
            $producto->save();

            if ($id == 0 && isset($numero_serie)) {
                $nuevo              = new Movimiento();
                $nuevo->producto_id = $producto->id;
                $nuevo->sucursal_id = $sucursal_id;
                $nuevo->ingreso = 1;
                $nuevo->salida = 0;
                $nuevo->usuario_creador_id = $usuario->id;
                $nuevo->fecha = date('Y-m-d H:i:s');
                $nuevo->descripcion = 'INGRESO UNICO';
                $nuevo->save();
            } else if (isset($numero_serie) && $usuario->rol_id == 1) {
                $mov = Movimiento::where('producto_id', $producto->id)->orderBy('id', 'ASC')->first();
                $mov->sucursal_id = $sucursal_id;
                $mov->save();
            }

            $data = Respuesta::success(null, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function eliminarProducto(Request $request)
    {
        if ($request->ajax()) {

            $id = $request->input('id');
            $usuario = Auth::user();

            $producto = Producto::find($id);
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

            $producto = Producto::find($id);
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
            $producto = Producto::find($producto_id);
            $valores = [
                'listado' => view('producto.ajaxStockSucursal')->with(compact('sucursales', 'producto'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function guardarStockSucursal(Request $request)
    {
        if ($request->ajax()) {

            $request->validate([
                'producto_id' => 'required',
                'sucursal_id' => 'required',
                'cantidad_ingreso' => 'required|min:1',
            ]);

            $producto_id = $request->input('producto_id');
            $sucursal_id = $request->input('sucursal_id');
            $descripcion = $request->input('descripcion');
            $usuario     = Auth::user();

            $cantidad_ingreso = $request->input('cantidad_ingreso');
            $producto = Producto::find($producto_id);

            $nuevo              = new Movimiento();
            $nuevo->producto_id = $producto_id;
            $nuevo->sucursal_id = $sucursal_id;
            $nuevo->ingreso = $cantidad_ingreso;
            $nuevo->salida = 0;
            $nuevo->usuario_creador_id = $usuario->id;
            $nuevo->fecha              = date('Y-m-d H:i:s');
            $nuevo->descripcion        = $descripcion;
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
                'cantidad_salida' => 'required|min:1',
            ]);

            $producto_id = $request->input('salida_producto_id');
            $sucursal_id = $request->input('salida_sucursal_id');
            $descripcion     = $request->input('salida_descripcion');
            $cantidad_salida = (int)$request->input('cantidad_salida');
            $usuario         = Auth::user();
            $producto = Producto::find($producto_id);

            $mov = new Movimiento();
            $enStock = $mov->cantidaDisponile($sucursal_id, $producto_id);

            if ($cantidad_salida <= 0 || $cantidad_salida > $enStock) {
                return Respuesta::error(null, "No puede tener salidas con valor negativo o mayores a lo que se tiene en stock.\nVerifique por favor!");
            }

            $nuevo              = new Movimiento();
            $nuevo->producto_id = $producto_id;
            $nuevo->sucursal_id = $sucursal_id;
            $nuevo->salida       = $cantidad_salida;
            $nuevo->ingreso             = 0;
            $nuevo->usuario_creador_id = $usuario->id;
            $nuevo->fecha              = date('Y-m-d H:i:s');
            $nuevo->descripcion        = $descripcion;
            $nuevo->save();

            $data = Respuesta::success($producto, "Datos obtenidos correctamente");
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
        if ($request->ajax()) {

            $request->validate([
                'sucursal1_id' => 'required',
                'sucursal2_id' => 'required',
                'salida' => 'required|min:1',
            ]);

            $producto_id             = $request->input('producto_transferencia_id');
            $sucursal1_id            = $request->input('sucursal1_id');
            $sucursal2_id            = $request->input('sucursal2_id');
            $salida                  = (int)$request->input('salida');

            $usuario = Auth::user();

            $movimiento = new Movimiento();
            $stockDisponible = $movimiento->cantidaDisponile($sucursal1_id, $producto_id);

            $producto = Producto::find($producto_id);
            $cantidadIngresoStock = $salida;

            // if( $salida <= $stockDisponible){
            if ($cantidadIngresoStock <= $stockDisponible) {

                $nuevo                     = new Movimiento();
                $nuevo->producto_id        = $producto_id;
                $nuevo->sucursal_id        = $sucursal1_id;
                $nuevo->ingreso            = 0;
                // $nuevo->salida             = $salida;
                $nuevo->salida             = $cantidadIngresoStock;
                $nuevo->usuario_creador_id = $usuario->id;
                $nuevo->fecha              = date('Y-m-d H:i:s');
                $nuevo->descripcion        = 'TRANSFERENCIA';
                $nuevo->save();

                $nuevo2                     = new Movimiento();
                $nuevo2->producto_id        = $producto_id;
                $nuevo2->sucursal_id        = $sucursal2_id;
                // $nuevo2->ingreso            = $salida;
                $nuevo2->ingreso            = $cantidadIngresoStock;
                $nuevo2->salida             = 0;
                $nuevo2->usuario_creador_id = $usuario->id;
                $nuevo2->fecha              = date('Y-m-d H:i:s');
                $nuevo2->descripcion        = 'INGRESO POR TRANSFERENCIA';
                $nuevo2->save();

                $transferencia = new Transferencia();
                $transferencia->usuario_creador_id = $usuario->id;
                $transferencia->de_sucursal_id = $sucursal1_id;
                $transferencia->a_sucursal_id = $sucursal2_id;
                $transferencia->usuario_envia_id = $usuario->id;
                $transferencia->usuario_recepciona_id = $usuario->id;
                $transferencia->fecha_envio = date('Y-m-d H:i:s');
                $transferencia->fecha_recepcion = date('Y-m-d H:i:s');
                $transferencia->tipo = 'DIRECTO';
                $transferencia->estado = 'RECEPCIONADO';
                $transferencia->save();

                $detalle = new TransferenciaDetalle();
                $detalle->usuario_creador_id = $usuario->id;
                $detalle->transferencia_id = $transferencia->id;
                $detalle->producto_id = $producto_id;
                $detalle->cantidad = $cantidadIngresoStock;
                $detalle->save();

                $data = Respuesta::success(null, "Datos obtenidos correctamente");
            } else {
                $data = Respuesta::error(null, "No exite suficiente stcok para la transferencia");
            }
        } else {
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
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
            $hojaListaSubCategoria = $libro->createSheet();
            $hojaListaSubCategoria->setTitle('ListaSubCategorias');

            $subCategorias = SubCategoria::orderBy('nombre', 'asc')
                ->pluck('nombre')
                ->toArray();

            $valoresSubCategorias = $subCategorias;
            foreach ($valoresSubCategorias as $key => $valor)
                $hojaListaSubCategoria->setCellValue('A' . ($key + 1), $valor);

            $listaRangoSubCategorias = 'ListaSubCategorias!$A$1:$A$' . count($valoresSubCategorias);

            //Hoja principal continuacion
            $hoja->setCellValue('A1', "PRODUCTOS PARA IMPORTAR AL SISTEMA");

            $hoja->setCellValue('A2', "NOMBRE");
            $hoja->setCellValue('B2', "SUB CATEGORIA");
            $hoja->setCellValue('C2', "PROVEEDOR");
            $hoja->setCellValue('D2', "PRECIO COMPRA");
            $hoja->setCellValue('E2', "PRECIO VENTA");
            $hoja->setCellValue('F2', "MINIMO STOCK");
            $hoja->setCellValue('G2', "CARACTERISTICAS");
            $hoja->setCellValue('H2', "MULTIUSO");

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
                $validacionDuenio->setFormula1($listaRangoSubCategorias);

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
            $hojaListaSubCategoria->getProtection()->setSheet(true);
            $hojaListaSubCategoria->getProtection()->setSort(true);
            $hojaListaSubCategoria->getProtection()->setInsertRows(true);
            $hojaListaSubCategoria->getProtection()->setFormatCells(true);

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
                $subCategoriaNombre = $row[1]; //"SUB CATEGORIA
                $proveedorNombre = $row[2]; //PROVEEDOR
                $precio_compra   = $row[3]; //"PRECIO COMPRA
                $precio_venta    = $row[4]; //"PRECIO VENTA
                $minimo_stock    = $row[5]; //"MINIMO STOCK
                $caracteristicas = $row[6] ?? null; //CARACTERISTICAS
                $multiuso        = $row[7] ?? null; //MULTIUSO

                if (empty($nombre) && empty($subCategoriaNombre) && empty($proveedorNombre) && empty($precio_compra) && empty($precio_venta) && empty($minimo_stock)) {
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

                $subCategoria = SubCategoria::where('nombre', $subCategoriaNombre)->first();
                $proveedor = Proveedor::where('nombre', $proveedorNombre)->first();

                if (!$subCategoria || !$proveedor) {
                    $errores[] = [
                        'fila' => $key + 1,
                        'texto' => 'Proveedor, SubCategoria o Unidad de Medida no encontrada',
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

                $nuevo = new Producto();
                $nuevo->usuario_creador_id = $usuario->id;
                $nuevo->sub_categoria_id   = $subCategoria->id;
                $nuevo->proveedor_id       = $proveedor->id;
                $nuevo->nombre             = $nombre;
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

    public function descargarFormatoImportarSerieExcel(Request $request)
    {
        if ($request->ajax()) {
            // generacion del excel
            $fileName    = 'ImportarServiciosProductosSerie.xlsx';
            $libro       = new Spreadsheet();
            $hoja        = $libro->getActiveSheet();

            $hoja->getColumnDimension('A')->setWidth(50);
            $hoja->getColumnDimension('B')->setWidth(40);
            $hoja->getColumnDimension('C')->setWidth(40);
            $hoja->getColumnDimension('D')->setWidth(40);
            $hoja->getColumnDimension('E')->setWidth(40);
            $hoja->getColumnDimension('F')->setWidth(20);
            $hoja->getColumnDimension('G')->setWidth(20);
            $hoja->getColumnDimension('H')->setWidth(20);
            $hoja->getColumnDimension('I')->setWidth(50);
            $hoja->getColumnDimension('J')->setWidth(50);
            $hoja->getColumnDimension('K')->setWidth(20);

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
            $hojaListaSubCategoria = $libro->createSheet();
            $hojaListaSubCategoria->setTitle('ListaSubCategorias');

            $subCategorias = SubCategoria::orderBy('nombre', 'asc')
                ->pluck('nombre')
                ->toArray();

            $valoresSubCategorias = $subCategorias;
            foreach ($valoresSubCategorias as $key => $valor)
                $hojaListaSubCategoria->setCellValue('A' . ($key + 1), $valor);

            $listaRangoSubCategorias = 'ListaSubCategorias!$A$1:$A$' . count($valoresSubCategorias);

            // CREAMOS LA HOJA
            $hojaListaSucursal = $libro->createSheet();
            $hojaListaSucursal->setTitle('ListaSucursales');

            $sucursales = Sucursal::orderBy('nombre', 'asc')
                ->where('tipo', 'VENTA')
                ->pluck('nombre')
                ->toArray();

            $valoresSucursales = $sucursales;
            foreach ($valoresSucursales as $key => $valor)
                $hojaListaSucursal->setCellValue('A' . ($key + 1), $valor);

            $listaRangoSucursales = 'ListaSucursales!$A$1:$A$' . count($valoresSucursales);

            //Hoja principal continuacion
            $hoja->setCellValue('A1', "PRODUCTOS PARA IMPORTAR AL SISTEMA");

            $hoja->setCellValue('A2', "NOMBRE");
            $hoja->setCellValue('B2', "NUMERO SERIE");
            $hoja->setCellValue('C2', "SUCURSAL");
            $hoja->setCellValue('D2', "SUB CATEGORIA");
            $hoja->setCellValue('E2', "PROVEEDOR");
            $hoja->setCellValue('F2', "PRECIO COMPRA");
            $hoja->setCellValue('G2', "PRECIO VENTA");
            $hoja->setCellValue('H2', "MINIMO STOCK");
            $hoja->setCellValue('I2', "CARACTERISTICAS");
            $hoja->setCellValue('J2', "MULTIUSO");
            $hoja->setCellValue('K2', "GARANTIA (En Meses)");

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
            $hoja->getStyle('A2:K2')->applyFromArray($encabezadoStyle);

            $contadorCeldas = 3;
            for ($i = $contadorCeldas; $i <= 1000; $i++) {

                // de aqui el seleccionable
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
                $validacionDuenio->setFormula1($listaRangoSucursales);

                $validacionDuenio = $hoja->getCell('D' . $i)->getDataValidation();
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
                $validacionDuenio->setFormula1($listaRangoSubCategorias);

                $validacionDuenio = $hoja->getCell('E' . $i)->getDataValidation();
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
            $hojaListaSucursal->getProtection()->setSheet(true);
            $hojaListaSucursal->getProtection()->setSort(true);
            $hojaListaSucursal->getProtection()->setInsertRows(true);
            $hojaListaSucursal->getProtection()->setFormatCells(true);

            // Proteger la hoja con la lista para evitar modificaciones
            $hojaListaSubCategoria->getProtection()->setSheet(true);
            $hojaListaSubCategoria->getProtection()->setSort(true);
            $hojaListaSubCategoria->getProtection()->setInsertRows(true);
            $hojaListaSubCategoria->getProtection()->setFormatCells(true);

            // Proteger la hoja con la lista para evitar modificaciones
            $hojaListaProveedor->getProtection()->setSheet(true);
            $hojaListaProveedor->getProtection()->setSort(true);
            $hojaListaProveedor->getProtection()->setInsertRows(true);
            $hojaListaProveedor->getProtection()->setFormatCells(true);

            // Aplicar bordes a las celdas de datos
            $hoja->getStyle('A3:K' . ($contadorCeldas - 1))->applyFromArray([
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

    public function importarServiciosProductosSerieExcel(Request $request)
    {
        if ($request->ajax()) {
            $request->validate([
                'excel_producto_masivo' => 'required|file|mimes:xlsx,xls',
            ]);

            if (! $request->hasFile('excel_producto_masivo') || ! $request->file('excel_producto_masivo')->isValid()) {
                return back()->withError('Error al subir el archivo.');
            }

            $archivo     = $request->file('excel_producto_masivo');
            $spreadsheet = IOFactory::load($archivo);
            $hoja        = $spreadsheet->getActiveSheet();
            $rows        = $hoja->toArray();

            $usuario = Auth::user();
            $errores = [];

            $contador = 0;

            //================================== COMENZAMOS LA TRANSACCION ==================================
            DB::beginTransaction();

            foreach ($rows as $key => $row) {
                if ($key < 2) continue; // Saltar encabezados

                $nombre             = $row[0];          //NOMBRE
                $numero_serie       = $row[1];          //NUMERO SERIE
                $sucursalNombre     = $row[2];          //SUCURSAL
                $subCategoriaNombre = $row[3];          //"SUB CATEGORIA
                $proveedorNombre    = $row[4];          //PROVEEDOR
                $precio_compra      = $row[5];          //"PRECIO COMPRA
                $precio_venta       = $row[6];          //"PRECIO VENTA
                $minimo_stock       = $row[7];          //"MINIMO STOCK
                $caracteristicas    = $row[8] ?? null;  //CARACTERISTICAS
                $multiuso           = $row[9] ?? null;  //MULTIUSO
                $garantia           = $row[10];         //GARANTIA

                if (empty($nombre) && empty($numero_serie) && empty($sucursalNombre) && empty($subCategoriaNombre) && empty($proveedorNombre) && empty($precio_compra) && empty($precio_venta) && empty($minimo_stock) && empty($garantia)) {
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

                $subCategoria = SubCategoria::where('nombre', $subCategoriaNombre)->first();
                $proveedor = Proveedor::where('nombre', $proveedorNombre)->first();
                $sucursal = Sucursal::where('nombre', $sucursalNombre)->where('tipo', 'VENTA')->first();

                if (!$subCategoria || !$proveedor || !$sucursal) {
                    $errores[] = [
                        'fila' => $key + 1,
                        'texto' => 'Proveedor, Sucursal, SubCategoria o Unidad de Medida no encontrada',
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

                if (empty($garantia)) {
                    $errores[] = [
                        'fila' => $key + 1,
                        'texto' => 'Producto sin garantia, dato requerido!',
                        'datos' => $row
                    ];
                    continue;
                }

                if (empty($numero_serie)) {
                    $errores[] = [
                        'fila' => $key + 1,
                        'texto' => 'Producto sin número de serie, dato requerido!',
                        'datos' => $row
                    ];
                    continue;
                }

                if ($existe = Producto::where('numero_serie', $numero_serie)->first()) {
                    $errores[] = [
                        'fila' => $key + 1,
                        'texto' => 'Producto con numero de serie ' . $numero_serie . ' ya existe, no puede existir duplicados!',
                        'datos' => $row
                    ];
                    continue;
                }

                $nuevo                     = new Producto();
                $nuevo->usuario_creador_id = $usuario->id;
                $nuevo->sub_categoria_id   = $subCategoria->id;
                $nuevo->proveedor_id       = $proveedor->id;
                $nuevo->nombre             = $nombre;
                $nuevo->precio_compra      = $precio_compra;
                $nuevo->precio_venta       = $precio_venta;
                $nuevo->minimo_stock       = $minimo_stock;
                $nuevo->numero_serie       = $numero_serie;
                $nuevo->estado_producto    = 'DISPONIBLE';
                $nuevo->caracteristicas    = $caracteristicas;
                $nuevo->multiuso           = $multiuso;
                $nuevo->garantia           = $garantia;
                $nuevo->tipo_producto      = "MASIVO";
                $nuevo->save();

                $mov                     = new Movimiento();
                $mov->producto_id        = $nuevo->id;
                $mov->sucursal_id        = $sucursal->id;
                $mov->ingreso            = 1;
                $mov->salida             = 0;
                $mov->usuario_creador_id = $usuario->id;
                $mov->fecha              = date('Y-m-d H:i:s');
                $mov->descripcion        = 'INGRESO UNICO';
                $mov->save();

                $contador++;
            }

            // if (count($errores) > 0) {

            //     // $spreadsheetErrores = new Spreadsheet();
            //     // $sheet = $spreadsheetErrores->getActiveSheet();

            //     // $sheet->setCellValue('A1', 'FILA');
            //     // $sheet->setCellValue('B1', 'ERROR');
            //     // $sheet->setCellValue('C1', 'DATOS');

            //     // $filaExcel = 2;

            //     // foreach ($errores as $error) {

            //     //     $sheet->setCellValue('A' . $filaExcel, $error['fila']);
            //     //     $sheet->setCellValue('B' . $filaExcel, $error['texto']);
            //     //     $sheet->setCellValue(
            //     //         'C' . $filaExcel,
            //     //         implode(' | ', $error['datos'])
            //     //     );

            //     //     $filaExcel++;
            //     // }

            //     // $nombreArchivo = 'errores_importacion.xlsx';
            //     // $rutaArchivo = public_path($nombreArchivo);

            //     // $writer = new Xlsx($spreadsheetErrores);
            //     // $writer->save($rutaArchivo);

            //     // DB::rollBack();

            //     // return [
            //     //     'estado' => 'error',
            //     //     'titulo' => $contador == 0 ? 'ERROR!' : 'SE ENCONTRO DATOS ERRONEOS, NO SE REALIZO NINGUN REGISTRO',
            //     //     'text'   => 'Algunos registros no pudieron ser importados, revise el documento',
            //     //     'errores'=> $errores,
            //     // ];


            //     $spreadsheetErrores = new Spreadsheet();
            //     $sheet = $spreadsheetErrores->getActiveSheet();

            //     $sheet->setCellValue('A1', 'FILA');
            //     $sheet->setCellValue('B1', 'ERROR');
            //     $sheet->setCellValue('C1', 'DATOS');

            //     $filaExcel = 2;

            //     foreach ($errores as $error) {

            //         $sheet->setCellValue('A' . $filaExcel, $error['fila']);
            //         $sheet->setCellValue('B' . $filaExcel, $error['texto']);
            //         $sheet->setCellValue(
            //             'C' . $filaExcel,
            //             implode(' | ', $error['datos'])
            //         );

            //         $filaExcel++;
            //     }

            //     // 👇 NOMBRE ÚNICO
            //     $nombreArchivo = 'errores_importacion_' . time() . '.xlsx';

            //     // 👇 GUARDAR EN public/exports
            //     $rutaCarpeta = public_path('exports');

            //     if (!file_exists($rutaCarpeta)) {
            //         mkdir($rutaCarpeta, 0777, true);
            //     }

            //     $rutaArchivo = $rutaCarpeta . '/' . $nombreArchivo;

            //     $writer = new Xlsx($spreadsheetErrores);
            //     $writer->save($rutaArchivo);

            //     DB::rollBack();

            //     return [
            //         'estado' => 'warning',
            //         'titulo' => $contador == 0
            //             ? 'ERROR!'
            //             : 'SE ENCONTRO DATOS ERRONEOS',

            //         'text'   => 'Se generó un Excel con los errores encontrados',

            //         // 👇 URL PARA DESCARGAR
            //         'archivo' => asset('exports/' . $nombreArchivo),

            //         'errores' => $errores,
            //     ];
            // }

            if (count($errores) > 0) {

                $spreadsheetErrores = new Spreadsheet();
                $sheet = $spreadsheetErrores->getActiveSheet();

                $sheet->setCellValue('A1', 'FILA');
                $sheet->setCellValue('B1', 'ERROR');
                $sheet->setCellValue('C1', 'DATOS');

                $filaExcel = 2;

                foreach ($errores as $error) {

                    $sheet->setCellValue('A' . $filaExcel, $error['fila']);
                    $sheet->setCellValue('B' . $filaExcel, $error['texto']);
                    $sheet->setCellValue(
                        'C' . $filaExcel,
                        implode(' | ', $error['datos'])
                    );

                    $filaExcel++;
                }

                DB::rollBack();

                $nombreArchivo = 'errores_importacion_' . time() . '.xlsx';

                return response()->streamDownload(function () use ($spreadsheetErrores) {

                    $writer = new Xlsx($spreadsheetErrores);
                    $writer->save('php://output');
                }, $nombreArchivo, [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                ]);
            }

            if ($contador == 0) {
                return ['estado' => 'error', 'text' => 'No se realizo ningun registro, revise su archivo excel.'];
            }

            // ================================== Si todo ha pasado correctamente, hacer commit ==================================
            DB::commit();

            return ['estado' => 'success', 'text' => 'Productos importados correctamente'];
        }

        return ['estado' => 'error', 'text' => 'Petición inválida'];
    }

    public function ajaxListadoAccesorios(Request $request)
    {

        if ($request->ajax()) {

            $productos   = Producto::where('accesorio', 1)->get();
            $prodcuto_id = $request->input('prodcuto');
            $usuario     = Auth::user();
            $punto_venta = $usuario->punto_venta;
            $sucursal    = $punto_venta->sucursal;
            $sucursal_id = $sucursal->id;

            $valores = [
                'listado' => view('producto.ajaxListadoAccesorios')->with(compact(['productos', 'prodcuto_id', 'sucursal_id']))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    //BUSQUEDA DE LUGAR DE PRODUCTO
    public function busqueda()
    {
        $categorias = Categoria::all();
        $subCategorias = SubCategoria::all();
        $sucursales = Sucursal::where('tipo', 'VENTA')->get();

        return view('producto.busqueda')->with(compact('categorias', 'subCategorias', 'sucursales'));
    }

    public function ajaxListadoBusqueda(Request $request)
    {
        if ($request->ajax()) {

            $categoria_id = $request->input('categoria_id');
            $sub_categoria_id = $request->input('sub_categoria_id');
            $sucursal_id = $request->input('sucursal_id');
            $nombre_producto = $request->input('nombre_producto');

            // $movimientos = DB::table('movimientos')
            //             ->join('productos', 'productos.id', '=', 'movimientos.producto_id')
            //             ->join('sub_categorias', 'sub_categorias.id', '=', 'productos.sub_categoria_id')
            //             ->join('categorias', 'categorias.id', '=', 'sub_categorias.categoria_id')
            //             ->join('sucursales', 'sucursales.id', '=', 'movimientos.sucursal_id')
            //             ->when($categoria_id, function ($query) use ($categoria_id) {
            //                 $query->where('categorias.id', $categoria_id);
            //             })
            //             ->when($sub_categoria_id, function ($query) use ($sub_categoria_id) {
            //                 $query->where('sub_categorias.id', $sub_categoria_id);
            //             })
            //             ->select(
            //                 'productos.id',
            //                 'productos.nombre AS producto',
            //                 'productos.numero_serie',
            //                 'productos.estado_producto',
            //                 'productos.precio_venta',
            //                 'sub_categorias.nombre AS sub_categoria',
            //                 'categorias.nombre AS categoria',
            //                 'sucursales.nombre AS sucursal',
            //                 DB::raw('COALESCE(SUM(movimientos.ingreso), 0) - COALESCE(SUM(movimientos.salida), 0) AS stock')
            //             )
            //             ->groupBy('productos.id', 'sucursales.id')
            //             ->having('stock', '>', 0)
            //             ->get();

            $stockRaw = 'COALESCE(SUM(movimientos.ingreso),0) - COALESCE(SUM(movimientos.salida),0)';

            $subQuery = DB::table('movimientos')
                ->join('productos', function ($join) {
                    $join->on('productos.id', '=', 'movimientos.producto_id')
                        ->whereNull('productos.deleted_at');
                })

                ->join('sub_categorias', function ($join) {
                    $join->on('sub_categorias.id', '=', 'productos.sub_categoria_id')
                        ->whereNull('sub_categorias.deleted_at');
                })

                ->join('categorias', function ($join) {
                    $join->on('categorias.id', '=', 'sub_categorias.categoria_id')
                        ->whereNull('categorias.deleted_at');
                })

                ->join('sucursales', function ($join) {
                    $join->on('sucursales.id', '=', 'movimientos.sucursal_id')
                        ->whereNull('sucursales.deleted_at');
                })

                ->whereNull('movimientos.deleted_at')

                ->select(
                    'productos.id as producto_id',
                    'productos.nombre as producto',

                    'sub_categorias.id as sub_categoria_id',
                    'sub_categorias.nombre as sub_categoria',

                    'categorias.id as categoria_id',
                    'categorias.nombre as categoria',

                    'sucursales.id as sucursal_id',
                    'sucursales.nombre as sucursal',

                    DB::raw("$stockRaw as stock"),
                    DB::raw('AVG(productos.precio_venta) as precio_promedio')
                )

                ->groupBy(
                    'productos.id',
                    'sucursales.id',
                    'sub_categorias.id',
                    'categorias.id'
                )
                ->havingRaw("$stockRaw > 0");


            $movimientos = DB::query()
                ->fromSub($subQuery, 't')

                ->when($categoria_id, function ($q) use ($categoria_id) {
                    $q->where('t.categoria_id', $categoria_id);
                })

                ->when($sub_categoria_id, function ($q) use ($sub_categoria_id) {
                    $q->where('t.sub_categoria_id', $sub_categoria_id);
                })

                ->when($sucursal_id, function ($q) use ($sucursal_id) {
                    $q->where('t.sucursal_id', $sucursal_id);
                })

                ->when($nombre_producto, function ($q) use ($nombre_producto) {
                    $q->where('t.producto', 'like', '%' . $nombre_producto . '%');
                })

                ->select(
                    DB::raw('MAX(t.producto) as producto'),
                    't.categoria',
                    't.sub_categoria',
                    't.sucursal',

                    DB::raw('SUM(t.stock) as cantidad'),
                    DB::raw('ROUND(AVG(t.precio_promedio),2) as precio_promedio'),
                    DB::raw('SUM(t.stock * t.precio_promedio) as total_valor')
                )

                ->groupBy('t.producto', 't.sucursal', 't.categoria', 't.sub_categoria')

                ->get();

            $valores = [
                'listado' => view('producto.ajaxListadoBusqueda')->with(compact('movimientos'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
    }

    public function verSeriesBusqueda(Request $request)
    {

        if ($request->ajax()) {

            $producto        = $request->input('producto');
            $categoriaNombre       = $request->input('categoria');
            $sub_categoriaNombre   = $request->input('sub_categoria');
            $sucursalNombre        = $request->input('sucursal');
            $cantidad        = $request->input('cantidad');
            $precio_promedio = $request->input('precio_promedio');
            $total_valor     = $request->input('total_valor');


            $categoria     = Categoria::where('nombre', $categoriaNombre)->first();

            // dd($categoriaNombre, $categoria, $sub_categoriaNombre);

            $sub_categoria = SubCategoria::where('nombre', $sub_categoriaNombre)
                ->where('categoria_id', $categoria->id)
                ->first();

            $sucursal      = Sucursal::where('nombre', $sucursalNombre)->first();


            // dd(
            //     $sub_categoria,
            //     $sucursal,
            //     $categoria,

            //     $categoriaNombre,
            //     $sub_categoriaNombre,
            //     $sucursalNombre
            // );

            $sub_categoria_id = $sub_categoria?->id;
            $sucursal_id      = $sucursal?->id;

            $stockRaw = 'COALESCE(SUM(movimientos.ingreso),0) - COALESCE(SUM(movimientos.salida),0)';

            $productos = DB::table('movimientos')
                ->join('productos', 'productos.id', '=', 'movimientos.producto_id')
                ->join('sub_categorias', 'sub_categorias.id', '=', 'productos.sub_categoria_id')
                ->join('sucursales', 'sucursales.id', '=', 'movimientos.sucursal_id')

                ->when($producto, function ($q) use ($producto) {
                    $q->where('productos.nombre', $producto);
                })
                ->when($sub_categoria_id, function ($q) use ($sub_categoria_id) {
                    $q->where('productos.sub_categoria_id', $sub_categoria_id);
                })
                ->when($sucursal_id, function ($q) use ($sucursal_id) {
                    $q->where('movimientos.sucursal_id', $sucursal_id);
                })

                ->select(
                    'productos.id',

                    DB::raw('MAX(productos.nombre) as nombre'),
                    DB::raw('MAX(productos.numero_serie) as numero_serie'),
                    DB::raw('MAX(productos.estado_producto) as estado_producto'),
                    DB::raw('MAX(productos.precio_venta) as precio_venta'),
                    DB::raw('MAX(sucursales.nombre) as nombreSucursal'),
                    DB::raw('MAX(sub_categorias.nombre) as nombreSubCategoria'),

                    DB::raw("$stockRaw as stock")
                )

                ->groupBy('productos.id')

                // ->havingRaw("$stockRaw > 0")

                ->get();

            $valores = [
                'listado' => view('producto.verSeriesBusqueda')->with(compact('productos'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");
        } else {
            $data = Respuesta::error(null, "Error al obtener los datos");
        }
        return $data;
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
                                    ->with('subCategoria.categoria')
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
            $categorias = $productos->pluck('subCategoria.categoria')->filter()->unique('id')->values();

            // Subcategorías únicas
            $subcategorias = $productos->pluck('subCategoria')->filter()->unique()->values();

            $valores = [
                'sucursales' => $sucursales,
                'categorias' => $categorias,
                'subcategorias' => $subcategorias,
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
            $sub_categoria_id = $request->input('cambio_nombre_lote_sub_categoria_id');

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
                $query->whereHas('subCategoria', function ($q) use ($categoria_id) {
                    $q->where('categoria_id', $categoria_id);
                });
            }

            // FILTRO SUBCATEGORÍA
            if ($request->filled('cambio_nombre_lote_sub_categoria_id')) {
                $query->where('productos.sub_categoria_id', $sub_categoria_id);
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

    public function descargarExcelProductoSerie(Request $request){
        if ($request->ajax()) {

            // dd($request->all());

            $tipo = $request->input('tipo');
            $sucursal = $request->input('sucursal');

            // generacion del excel
            $fileName    = 'ImportarServiciosProductosConSerie.xlsx';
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
            $hoja->getColumnDimension('I')->setWidth(50);
            $hoja->getColumnDimension('J')->setWidth(50);
            $hoja->getColumnDimension('K')->setWidth(50);

            $title = is_null($tipo)? "PRODUCTOS CON SERIE ( TODOS )" : "PRODUCTOS CON SERIE ( ".$tipo." )";

            //Hoja principal continuacion
            $hoja->setCellValue('A1', $title);

            $hoja->setCellValue('A2', "NOMBRE");
            $hoja->setCellValue('B2', "NUMERO SERIE");
            $hoja->setCellValue('C2', "SUCURSAL");
            $hoja->setCellValue('D2', "CATEGORIA");
            $hoja->setCellValue('E2', "SUB CATEGORIA");
            $hoja->setCellValue('F2', "PRECIO COMPRA");
            $hoja->setCellValue('G2', "PRECIO VENTA");
            $hoja->setCellValue('H2', "GARANTIA");
            $hoja->setCellValue('I2', "CARACTERISTICAS");
            $hoja->setCellValue('J2', "MULTIUSO");
            $hoja->setCellValue('K2', "ESTADO");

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
            $hoja->getStyle('A2:K2')->applyFromArray($encabezadoStyle);

            $productos = Producto::query()
                ->whereNotNull('numero_serie')
                ->with([
                    'subCategoria.categoria',

                    'movimientos' => function ($q) {
                        $q->select(
                            'id',
                            'producto_id',
                            'sucursal_id'
                        )->orderBy('id', 'ASC');
                    },

                    'movimientos.sucursal:id,nombre'
                ])
                ->orderBy('id', 'DESC');

            // FILTRO POR ESTADO
            if ($request->filled('tipo')) {
                $productos->where('estado_producto', $tipo);
            }

            if ($request->filled('sucursal')) {

                $sucursalId = $sucursal;

                $productos->whereHas('movimientos', function ($q) use ($sucursalId) {

                    $q->where('sucursal_id', $sucursalId)
                        ->whereRaw("
                            movimientos.id = (
                                SELECT MAX(m2.id)
                                FROM movimientos AS m2
                                WHERE m2.producto_id = movimientos.producto_id
                                AND m2.deleted_at IS NULL
                            )
                        ");
                });
            }

            // OBTENER RESULTADOS
            $productos = $productos->get();

            $fila = 3;

            foreach ($productos as $producto) {

                // Categoría y subcategoría
                $categoria = $producto->subCategoria?->categoria?->nombre ?? '';
                $subCategoria = $producto->subCategoria?->nombre ?? '';

                // Sucursales asociadas a los movimientos
                $ultimoMovimiento = $producto->movimientos
                    ->sortByDesc('id')
                    ->first();

                $sucursales = $ultimoMovimiento?->sucursal?->nombre ?? '-';

                $hoja->setCellValue('A' . $fila, $producto->nombre ?? '');
                $hoja->setCellValue('B' . $fila, $producto->numero_serie ?? '');
                $hoja->setCellValue('C' . $fila, $sucursales);
                $hoja->setCellValue('D' . $fila, $categoria);
                $hoja->setCellValue('E' . $fila, $subCategoria);
                $hoja->setCellValue('F' . $fila, $producto->precio_compra ?? 0);
                $hoja->setCellValue('G' . $fila, $producto->precio_venta ?? 0);
                $hoja->setCellValue('H' . $fila, $producto->garantia ?? '');
                $hoja->setCellValue('I' . $fila, $producto->caracteristicas ?? '');
                $hoja->setCellValue('J' . $fila, $producto->multiuso ?? '');
                $hoja->setCellValue('K' . $fila, $producto->estado_producto ?? '');

                $fila++;
            }

            // Aplicar bordes a las celdas de datos
            $hoja->getStyle('A3:K' . ($fila - 1))->applyFromArray([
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
}
