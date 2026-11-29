<?php

namespace App\Http\Controllers;

use PDF;
use Carbon\Carbon;
use App\Models\Nit;
use App\Models\Caja;
use App\Models\Cuis;
use App\Models\Pago;
use App\Models\User;
use SimpleXMLElement;
use App\Models\Cliente;
use App\Models\Detalle;
use App\Models\Factura;
use App\Models\QrBanco;
use App\Models\Producto;
use App\Models\Sucursal;
use App\Utils\Respuesta;
use App\Models\Cotizacion;
use App\Models\Movimiento;
use App\Models\PuntoVenta;
use App\Models\TipoMoneda;
use App\Models\UnidadMedida;
use Illuminate\Http\Request;
use Matrix\Decomposition\QR;
use App\Models\TipoMetodoPago;
use App\Models\UrlApiServicio;
use App\Models\MotivoAnulacion;
use App\Models\DependeActividad;
use App\Models\ProductoServicio;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\TipoDocumentoIdentidad;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FacturaController extends Controller
{
    protected $codigo_ambiente;
    protected $codigo_modalidad;
    protected $api_token;
    protected $codigo_sistema;
    protected $nit;
    protected $ID_DOCUMENTO_SECTOR_COMPRA_VENTA;
    protected $razon_social;
    protected $municipio;
    protected $celular;
    protected $cafc;

    public function formulario(Request $request, ?Cotizacion $cotizacion = null)
    {
        $usuario = $request->user();
        $sucursal = $usuario->puntoVenta?->sucursal;
        abort_unless($sucursal, 422, 'El usuario necesita una sucursal.');
        abort_if($cotizacion && ($cotizacion->factura_id || $cotizacion->sucursal_id != $sucursal->id), 403);

        $servicios = Producto::query()->whereNull('productos.numero_serie')
            ->leftJoin('unidad_medidas', 'unidad_medidas.id', '=', 'productos.unidad_medida_id')
            ->join('movimientos', 'movimientos.producto_id', '=', 'productos.id')
            ->where('movimientos.sucursal_id', $sucursal->id)
            ->whereNull('movimientos.deleted_at')
            ->where(fn ($q) => $q->whereNull('productos.estado_producto')->orWhereNotIn('productos.estado_producto', ['VENDIDO', 'EN SOPORTE', 'DE BAJA']))
            ->select('productos.id', 'productos.codigo', 'productos.nombre', 'productos.precio_venta',
                'productos.precio_venta_b', 'productos.precio_venta_c', 'unidad_medidas.descripcion as unidad')
            ->selectRaw('COALESCE(SUM(movimientos.ingreso), 0) - COALESCE(SUM(movimientos.salida), 0) as stock')
            ->groupBy('productos.id', 'unidad_medidas.descripcion')
            ->orderBy('productos.nombre')->get();

        $datosCotizacion = $cotizacion ? json_decode($cotizacion->cotizacion, true) ?? [] : [];
        $cliente = $cotizacion?->cliente()->first();

        return view('factura.formulario', compact('servicios', 'usuario', 'sucursal', 'cotizacion', 'datosCotizacion', 'cliente'));
    }

    public function existenciasSucursales(Producto $producto, Request $request)
    {
        abort_unless($producto->numero_serie === null, 404);
        $sucursal = $request->user()->puntoVenta?->sucursal_id;

        return Sucursal::where('sucursales.id', '!=', $sucursal)->where('sucursales.tipo', 'VENTA')
            ->leftJoin('movimientos', fn ($join) => $join->on('movimientos.sucursal_id', '=', 'sucursales.id')
                ->where('movimientos.producto_id', $producto->id)->whereNull('movimientos.deleted_at'))
            ->select('sucursales.nombre')
            ->selectRaw('COALESCE(SUM(movimientos.ingreso), 0) - COALESCE(SUM(movimientos.salida), 0) as stock')
            ->groupBy('sucursales.id', 'sucursales.nombre')->orderBy('sucursales.nombre')->get();
    }

    public function ajaxListadoClientesBusqueda(Request $request){
        if($request->ajax()){

            if ($request->has('termino')) {
                $termino = trim((string) $request->input('termino'));
                $clientes = Cliente::query()->when($termino !== '', fn ($q) => $q->where(function ($q) use ($termino) {
                    foreach (preg_split('/\\s+/', $termino, -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
                        $q->where(fn ($q) => $q->where('nombres', 'like', "%$palabra%")
                            ->orWhere('ap_paterno', 'like', "%$palabra%")->orWhere('ap_materno', 'like', "%$palabra%")
                            ->orWhere('razon_social', 'like', "%$palabra%")->orWhere('cedula', 'like', "%$palabra%")
                            ->orWhere('nit', 'like', "%$palabra%"));
                    }
                }))->latest('id')->limit(20)->get();

                return response()->json(['results' => $clientes->map(fn ($cliente) => [
                    'id' => $cliente->id,
                    'text' => (trim("$cliente->nombres $cliente->ap_paterno $cliente->ap_materno") ?: $cliente->razon_social)
                        . (($cliente->cedula ?? $cliente->nit) ? ' · ' . ($cliente->cedula ?? $cliente->nit) : ''),
                ])]);
            }

            $query = Cliente::select('*');

            if(!is_null($request->input('nit_escogido'))){
                $nit = $request->input('nit_escogido');
                $query->where('nit', $nit)
                        ->orWhere('cedula', $nit);
            }

            if(!is_null($request->input('nombre_escogido'))){
                $nombre = $request->input('nombre_escogido');
                $query->where('nombres', 'LIKE', "%$nombre%");
            }

            if(!is_null($request->input('ap_paterno_escogido'))){
                $paterno = $request->input('ap_paterno_escogido');
                $query->where('ap_paterno', 'LIKE', "%$paterno%");
            }

            if(!is_null($request->input('ap_materno_escogido'))){
                $materno = $request->input('ap_materno_escogido');
                $query->where('ap_materno', 'LIKE', "%$materno%");
            }

            if(
                !is_null($request->input('cedula_escogido')) &&
                !is_null($request->input('nombre_escogido')) &&
                !is_null($request->input('ap_paterno_escogido')) &&
                !is_null($request->input('ap_materno_escogido'))
            ){

                $clientes = $query->limit(5)->get();

            }else{
                $clientes = $query->orderBy('id', 'desc')->limit(10)->get();
            }

            // dd($clientes, $request->all());

            // $data['text']   = 'No existe';
            // $data['estado'] = 'success';
            // $data['cantidad'] = count($clientes);
            // $data['listado'] = view('factura.ajaxListadoClientesBusqueda')->with(compact('clientes'))->render();

            $valores = [
                'listado' => view('factura.ajaxListadoClientesBusqueda')->with(compact('clientes'))->render(),
                'cantidad' => count($clientes)
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function emitirDocumento(Request $request){
        return match ($request->input('tipo')) {
            'RECIBO' => $this->emitirRecibo($request),
            'COTIZACION' => $this->emitirCotizacion($request),
            default => Respuesta::error(null, 'Tipo de documento inválido'),
        };
    }

    public function emitirRecibo(Request $request){
        $this->validarCarritoFerreteria($request);

        $usuario = $request->user();
        $punto_venta_objeto = $usuario->puntoVenta;
        abort_unless($punto_venta_objeto?->sucursal, 422, 'El usuario necesita una sucursal.');
        $sucursal_objeto = $punto_venta_objeto->sucursal;
        $sucursal_id = $sucursal_objeto->id;
        $punto_venta_id = $punto_venta_objeto->id;
        $carroVentas = $request->input('carrito');
        $cliente_id = $request->input('cliente_id');
        $descripcion = $request->input('descripcion');
        $es_cotizacion = $request->input('es_cotizacion');

        try {
            return DB::transaction(function () use (
                $usuario, $punto_venta_objeto, $punto_venta_id, $sucursal_objeto, $sucursal_id,
                $carroVentas, $cliente_id, $descripcion, $es_cotizacion
            ) {
                Sucursal::whereKey($sucursal_id)->lockForUpdate()->firstOrFail();
                $productos = Producto::whereNull('numero_serie')->whereIn('id', array_column($carroVentas, 'servicio_id'))
                    ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $idDetalles = array();
                $monto_total = 0;
                // ----------------- AGREGAMOS EN L ATABLA DETALLES -----------------
                // dd($carroVentas[0]['servicio_id']);
                foreach($carroVentas as $key => $item){

                    $servicio = $productos->get($item['servicio_id']);
                    if (! $servicio || in_array($servicio->estado_producto, ['VENDIDO', 'DE BAJA', 'EN SOPORTE'])) {
                        throw new \DomainException('El producto no está disponible para venta de ferretería.');
                    }
                    $lista = $item['lista_precio'] ?? 'A';
                    $base = match ($lista) {
                        'B' => $servicio->precio_venta_b,
                        'C' => $servicio->precio_venta_c,
                        default => $servicio->precio_venta,
                    };
                    if ($base === null || (float) $item['precio'] < (float) $base) {
                        throw new \DomainException('El precio de '.$servicio->nombre.' no puede ser inferior al de la lista elegida.');
                    }
                    $importe = round($item['precio'] * $item['cantidad'], 2);
                    $monto_total += $importe;
                    if ($monto_total > 9999999999.99) {
                        throw new \DomainException('El total de la venta excede el importe permitido.');
                    }

                    $detalle                        = new Detalle();
                    $detalle->usuario_creador_id    = $usuario->id;
                    $detalle->sucursal_id           = $sucursal_id;
                    $detalle->punto_venta_id        = $punto_venta_id;
                    $detalle->cliente_id            = $cliente_id;
                    $detalle->producto_id           = $item['servicio_id'];
                    $detalle->nombre_producto       = $servicio->nombre;
                    $detalle->descripcion_adicional = $item['descripcion_adicional'] ?? null;
                    $detalle->precio = $item['precio'];
                    $detalle->cantidad = $item['cantidad'];
                    $detalle->descuento = 0;
                    $detalle->total = $importe;
                    $detalle->importe = $importe;
                    $detalle->lista_precio = $lista;
                    $detalle->costo_unitario = $servicio->precio_compra;
                    $detalle->fecha = date('Y-m-d H:i:s');
                    $detalle->estado = 'Parapagar';
                    $detalle->save();

                    //VERIFICAMOS QUE EXISTA EN ALMACEN ANTES DE CONTINUAR
                    $cantidad_almacen = $this->cantidadStockEmpresa($sucursal_id, $item['servicio_id']);

                    // dd($cantidad_almacen, $sucursal_id, $item['servicio_id']);

                    if (! $cantidad_almacen->estado || $item['cantidad'] > $cantidad_almacen->data['cantidad']) {
                        throw new \DomainException('Stock insuficiente para '.$servicio->nombre);
                    }

                    //AQUI LO MOVEREMOS LOS DETALLES PARA NO HACER OTRO FOR ABAJO
                    $movimiento                     = new Movimiento();
                    $movimiento->usuario_creador_id = $usuario->id;
                    $movimiento->sucursal_id        = $sucursal_objeto->id;
                    $movimiento->producto_id        = $servicio->id;
                    $movimiento->detalle_id         = $detalle->id;
                    $movimiento->salida             = $detalle->cantidad;
                    $movimiento->ingreso            = 0;
                    $movimiento->fecha              = date('Y-m-d H:i:s');
                    $movimiento->descripcion        = "VENTA";
                    $movimiento->save();


                    array_push($idDetalles, $detalle->id);
                }

                $numeroFacturaRecibo = $this->numeroRecibo($sucursal_objeto->id, $punto_venta_objeto->id);
                $numeroFacturaRecibo = ($numeroFacturaRecibo == null? 1 : ($numeroFacturaRecibo+1));

                // VERIFICAMOS SI EXISTE LOS DATOS SUFICINTES APRA EL MANDAO DEL CORREO
                $cliente        = Cliente::find($cliente_id);

                // dd($cliente, $cliente_id);

                // ESTO ES PARA LA FACTURA LA CREACION
                $facturaVerdad = new Factura;
                $facturaVerdad->usuario_creador_id = Auth::user()->id;
                $facturaVerdad->cliente_id = $cliente->id;
                $facturaVerdad->usuario_vendedor_id = $usuario->id;
                $facturaVerdad->sucursal_id = $sucursal_objeto->id;
                $facturaVerdad->punto_venta_id = $punto_venta_objeto->id;
                $facturaVerdad->fecha = date('Y-m-d H:i:s');
                $facturaVerdad->numero_recibo = $numeroFacturaRecibo;
                $facturaVerdad->facturado = 'No';
                $facturaVerdad->total = $monto_total;
                $facturaVerdad->monto_total_subjeto_iva = $monto_total;
                $facturaVerdad->descuento_adicional = 0;
                $facturaVerdad->estado_pago = 'PENDIENTE';
                $facturaVerdad->descripcion = $descripcion;
                $facturaVerdad->save();

                // AHORA AREMOS PARA LOS DETALLES
                Detalle::whereIn('id', $idDetalles)
                        ->update([
                            'estado'     => 'Finalizado',
                            'factura_id' => $facturaVerdad->id
                        ]);

                // ACTUALIZAMOS LA COTIZACION SI ES QUE VIENE DE UNA
                if($es_cotizacion){
                    $cotizacion = Cotizacion::where('sucursal_id', $sucursal_id)->whereNull('factura_id')->lockForUpdate()->findOrFail($es_cotizacion);
                    $cotizacion->factura_id = $facturaVerdad->id;
                    $cotizacion->save();
                }

                return Respuesta::success(['numero' => $facturaVerdad->id], 'Venta enviada a caja para el cobro.');
            }, 3);
        } catch (\DomainException $error) {
            return Respuesta::error(null, $error->getMessage());
        }
    }

    private function emitirCotizacion(Request $request)
    {
        $datos = $this->validarCarritoFerreteria($request);
        $usuario = $request->user();
        $sucursal = $usuario->puntoVenta?->sucursal_id;
        abort_unless($sucursal, 422, 'El usuario necesita una sucursal.');
        $productos = Producto::whereNull('numero_serie')
            ->whereIn('id', array_column($datos['carrito'], 'servicio_id'))->get()->keyBy('id');

        $carrito = collect($datos['carrito'])->map(function ($item) use ($productos) {
            $producto = $productos->get($item['servicio_id']);
            $lista = $item['lista_precio'] ?? 'A';
            $base = match ($lista) {
                'B' => $producto?->precio_venta_b,
                'C' => $producto?->precio_venta_c,
                default => $producto?->precio_venta,
            };
            abort_if(!$producto || $base === null || $item['precio'] < $base, 422, 'Hay un producto o precio inválido en la cotización.');
            return $item + [
                'producto' => ['nombre' => $producto->nombre, 'codigo' => $producto->codigo],
                'nombre_producto' => $producto->nombre,
                'descuento' => 0,
                'total' => round($item['precio'] * $item['cantidad'], 2),
            ];
        });

        $total = $carrito->sum('total');
        abort_if($total > 9999999999.99, 422, 'El total supera el importe permitido.');
        $cotizacion = new Cotizacion;
        $cotizacion->usuario_creador_id = $usuario->id;
        $cotizacion->sucursal_id = $sucursal;
        $cotizacion->numero_cotizacion = Cotizacion::max('numero_cotizacion') + 1;
        $cotizacion->cliente = $datos['cliente_id'];
        $cotizacion->fecha = now();
        $cotizacion->sub_total = $total;
        $cotizacion->descuento = 0;
        $cotizacion->total = $total;
        $cotizacion->cotizacion = json_encode([
            'carrito' => $carrito,
            'descripcion' => $datos['descripcion'] ?? null,
            'vendedor' => $usuario->id,
        ], JSON_THROW_ON_ERROR);
        $cotizacion->save();

        return Respuesta::success(['numero' => $cotizacion->id, 'url_pdf' => route('cotizacion.imprimir', $cotizacion->id)], 'Cotización guardada.');
    }

    private function validarCarritoFerreteria(Request $request): array
    {
        return $request->validate([
            'cliente_id' => 'required|exists:clientes,id,deleted_at,NULL',
            'carrito' => 'required|array|min:1|max:200',
            'carrito.*.servicio_id' => 'required|integer',
            'carrito.*.cantidad' => 'required|numeric|decimal:0,2|min:0.01|max:9999999999.99',
            'carrito.*.precio' => 'required|numeric|decimal:0,2|min:0.01|max:9999999999.99',
            'carrito.*.lista_precio' => 'nullable|in:A,B,C',
            'carrito.*.descripcion_adicional' => 'nullable|string|max:1000',
            'es_cotizacion' => 'nullable|integer',
            'carrito.*.descuento' => 'nullable|numeric|in:0',
            'descuento_adicional' => 'nullable|numeric|in:0',
            'descripcion' => 'nullable|string|max:1000',
        ]);
    }

    public function numeroRecibo($sucursal_id, $punto_venta_id){

        $numeroRecibo = Factura::where('sucursal_id', $sucursal_id)
                                ->where('punto_venta_id', $punto_venta_id)
                                ->selectRaw('MAX(CAST(numero_recibo AS UNSIGNED)) as numero_recibo')
                                ->pluck('numero_recibo')
                                ->first();

        return $numeroRecibo;
    }

    public function listado(Request $request){

        $usuario = Auth::user();

        $siat_motivo_anulaciones = MotivoAnulacion::all();
        $clientes                = Cliente::all();

        if($usuario->rol_id == 1){ //PARA ADMIN
            $sucursales              = Sucursal::all();
            // $vendedores              = User::whereIn('rol_id', [1,2])->get();
            $vendedores              = User::all();
        }elseif($usuario->rol_id == 6){ //PARA COLABORADOR
            $sucursales              = Sucursal::where('id', $usuario->punto_venta->sucursal->id)->get();
            $vendedores              = User::where('punto_venta_id', $usuario->punto_venta->id)->get();
        }else{ //PARA OTRO QUE NO SEA NI COLABORADOR NI ADMIN
            $sucursales              = Sucursal::where('id', $usuario->punto_venta->sucursal->id)->get();
            $vendedores              = User::where('id', $usuario->id)->get();
        }


        return view('factura.listado')->with(compact('siat_motivo_anulaciones', 'clientes', 'vendedores', 'sucursales'));

    }

    public function listadoFactura(Request $request){

        $siat_motivo_anulaciones = MotivoAnulacion::all();

        return view('factura.listadoFactura')->with(compact('siat_motivo_anulaciones'));

    }

    public function ajaxListadoFacturas(Request $request){
        if($request->ajax()){

            // dd($request->all());

            // $this->inicializarVariables();

            $usuario    = Auth::user();
            $usuario_id = Auth::user()->id;

            // if(!Auth::user()->isAdmin()){
            //     // DE AQUI ESE EL ANTIGUO
            //     $punto_venta_id = Auth::user()->punto_venta_id;
            //     $punto_venta    = PuntoVenta::find($punto_venta_id);
            //     $sucursal_id    = $punto_venta->sucursal->id;
            // }

            // DE AQUI ESE EL ANTIGUO

            // $query = Factura::select('*')
            $query = Factura::select(
                'facturas.numero_cafc',
                'facturas.estado',
                'facturas.codigo_descripcion',
                'facturas.tipo_factura',
                'facturas.uso_cafc',
                'facturas.nit',
                'facturas.cuf',
                'facturas.id',
                'facturas.fecha',
                'facturas.total',
                'facturas.numero_factura',
                'facturas.usuario_creador_id',
                'facturas.usuario_vendedor_id',
                'facturas.facturado',
                'facturas.numero_recibo',
                'facturas.sucursal_id',
                'facturas.motivo_anulacion',
                'facturas.descripcion',
                'facturas.estado_pago',
                'clientes.cedula',
                'clientes.nombres',
                'clientes.ap_paterno',
                'clientes.ap_materno',
            )
                ->join('clientes', 'clientes.id', '=', 'facturas.cliente_id')
                ->where('facturas.facturado', 'No');
            // ->where('facturas.sucursal_id', $sucursal_id)
            // ->where('facturas.punto_venta_id', $punto_venta_id)
            // ->whereNull('facturas.codigo_descripcion')
            // ->whereNotNull('facturas.numero_factura')
            // ->whereNull('facturas.numero_recibo')

            if(Auth::user()->rol_id != 1){
                if(Auth::user()->rol_id == 6){
                    $query->where('facturas.sucursal_id', Auth::user()->punto_venta->sucursal->id)
                        ->where('facturas.punto_venta_id', Auth::user()->punto_venta->id)
                        ;
                }else{
                    $query->where('facturas.sucursal_id', Auth::user()->punto_venta->sucursal->id)
                            ->where('facturas.punto_venta_id', Auth::user()->punto_venta->id)
                            ->where('facturas.usuario_vendedor_id', Auth::user()->id);
                }
            }

            if ($request->filled('buscar_cliente_id')) {
                $query->where('clientes.id', $request->input('buscar_cliente_id'));
            }
            if (in_array($request->input('buscar_estado_pago'), ['PENDIENTE', 'PAGADO', 'DEUDA'], true)) {
                $query->where('facturas.estado_pago', $request->input('buscar_estado_pago'));
            }

            if (!is_null($request->input('buscar_sucursal_id'))) {
                $sucursal_id = $request->input('buscar_sucursal_id');
                $query->where('facturas.sucursal_id', $sucursal_id);
            }



            if (!is_null($request->input('buscar_vendedor_id'))) {
                $vendedor_id = $request->input('buscar_vendedor_id');
                $query->where('facturas.usuario_vendedor_id', $vendedor_id);
            }

            if(!is_null($request->input('buscar_fecha_inicio')) && !is_null($request->input('buscar_fecha_fin'))){
                $fecha_ini = $request->input('buscar_fecha_inicio');
                $fecha_fin = $request->input('buscar_fecha_fin');
                $query->whereBetween('facturas.fecha', [$fecha_ini." 00:00:00", $fecha_fin." 23:59:59"]);
            }

            if(
                !is_null($request->input('buscar_cliente_id')) &&
                !is_null($request->input('buscar_vendedor_id')) &&
                !is_null($request->input('buscar_fecha_inicio')) &&
                !is_null($request->input('buscar_fecha_fin'))
            ){
                $facturas = $query->with(['sucursal', 'vendedor', 'usuarioCreador', 'detalles.producto.proveedor'])->orderByDesc('facturas.id')->limit(500)->get();
            }else{
                $facturas = $query->with(['sucursal', 'vendedor', 'usuarioCreador', 'detalles.producto.proveedor'])->orderByDesc('facturas.id')->limit(100)->get();
                // $facturas = $query->orderBy('facturas.id', 'desc')->with('empresa')->get();
            }

            // $urlApiServicioSiat = new UrlApiServicio();
            // $UrlVerificaFactura = $urlApiServicioSiat->getUrlVerificaFactura($this->codigo_ambiente);
            // $url_verifica_factura = $UrlVerificaFactura->url_servicio;
            // $nitEmpresa = $this->nit;

            $url_verifica_factura = null;
            $nitEmpresa = null;

            $valores = [
                'listado' => view('factura.ajaxListadoFacturas')->with(compact('facturas', 'url_verifica_factura', 'nitEmpresa'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");

        }else{
            // $data['text']   = 'No existe';
            // $data['estado'] = 'error';
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function ajaxListadoFacturasVenta(Request $request){

        if($request->ajax()){

            // $this->inicializarVariables();

            $usuario    = Auth::user();
            $usuario_id = Auth::user()->id;

            // if(!Auth::user()->isAdmin()){
            //     // DE AQUI ESE EL ANTIGUO
            //     $punto_venta_id = Auth::user()->punto_venta_id;
            //     $punto_venta    = PuntoVenta::find($punto_venta_id);
            //     $sucursal_id    = $punto_venta->sucursal->id;
            // }

            // DE AQUI ESE EL ANTIGUO

            // $query = Factura::select('*')
            $query = Factura::select(
                            'facturas.numero_cafc',
                            'facturas.estado',
                            'facturas.codigo_descripcion',
                            'facturas.tipo_factura',
                            'facturas.uso_cafc',
                            'facturas.nit',
                            'facturas.cuf',
                            'facturas.id',
                            'facturas.fecha',
                            'facturas.total',
                            'facturas.numero_factura',
                            'facturas.usuario_creador_id',
                            'facturas.facturado',
                            'facturas.numero_recibo',
                            'facturas.sucursal_id',
                            'clientes.cedula',
                            'clientes.nombres',
                            'clientes.ap_paterno',
                            'clientes.ap_materno',
                            )
                            ->join('clientes', 'clientes.id', '=', 'facturas.cliente_id')
                            ->where('facturas.facturado', 'Si')
                            // ->where('facturas.sucursal_id', $sucursal_id)
                            // ->where('facturas.punto_venta_id', $punto_venta_id)
                            // ->whereNull('facturas.codigo_descripcion')
                            // ->whereNotNull('facturas.numero_factura')
                            // ->whereNull('facturas.numero_recibo')
                            ;

            if(Auth::user()->rol_id != 1){
                $query->where('facturas.sucursal_id', Auth::user()->punto_venta->sucursal->id)
                        ->where('facturas.punto_venta_id', Auth::user()->punto_venta->id);
            }

            if(!is_null($request->input('buscar_nro_factura'))){
                $numero_factura = $request->input('buscar_nro_factura');
                $query->where('facturas.numero_factura', $numero_factura);
            }

            if(!is_null($request->input('buscar_nro_cedula'))){
                $cedula = $request->input('buscar_nro_cedula');
                $query->where('clientes.cedula', $cedula);
            }

            if(!is_null($request->input('buscar_nit'))){
                $nit = $request->input('buscar_nit');
                $query->where('facturas.nit', $nit);
            }

            if(!is_null($request->input('buscar_fecha_inicio')) && !is_null($request->input('buscar_fecha_fin'))){
                $fecha_ini = $request->input('buscar_fecha_inicio');
                $fecha_fin = $request->input('buscar_fecha_fin');
                $query->whereBetween('facturas.fecha', [$fecha_ini." 00:00:00", $fecha_fin." 23:59:59"]);
            }

            if(
                !is_null($request->input('buscar_nro_factura')) &&
                !is_null($request->input('buscar_nro_cedula')) &&
                !is_null($request->input('buscar_fecha_inicio')) &&
                !is_null($request->input('buscar_fecha_fin'))
            ){
                $facturas = $query->limit(500)->get();
            }else{
                $facturas = $query->orderBy('facturas.id', 'desc')->limit(100)->get();
                // $facturas = $query->orderBy('facturas.id', 'desc')->with('empresa')->get();
            }

            // $urlApiServicioSiat = new UrlApiServicio();
            // $UrlVerificaFactura = $urlApiServicioSiat->getUrlVerificaFactura($this->codigo_ambiente);
            // $url_verifica_factura = $UrlVerificaFactura->url_servicio;
            // $nitEmpresa = $this->nit;

            $url_verifica_factura = null;
            $nitEmpresa = null;

            $valores = [
                'listado' => view('factura.ajaxListadoFacturas')->with(compact('facturas', 'url_verifica_factura', 'nitEmpresa'))->render()
            ];
            $data = Respuesta::success($valores, "Datos obtenidos correctamente");

        }else{
            // $data['text']   = 'No existe';
            // $data['estado'] = 'error';
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
    }

    public function verificarNit(Request $request){

        if($request->ajax()){

            $nitSeleccionado = session('nit_seleccionado');
            $puntoVentaSeleccionado = session('puntoVenta_seleccionado');

            $punto_venta_objeto    = $puntoVentaSeleccionado;

            $this->inicializarVariables(
                $nitSeleccionado->api_key,
                $nitSeleccionado->codigo_sistema,
                $nitSeleccionado->numero,
                $nitSeleccionado->razon_social,
                $nitSeleccionado->municipio,
                $nitSeleccionado->celular,
                $nitSeleccionado->cafc,
                $nitSeleccionado->codigo_ambiente,
                $nitSeleccionado->codigo_modalidad
            );

            $nitVerificar       = $request->input('nit');
            $usuario            = Auth::user();

            $cuisModelo  = new Cuis();
            $cuis_objeto = $cuisModelo->cuisVigente($punto_venta_objeto->sucursal->id, $punto_venta_objeto->id, $this->codigo_ambiente);

            $urlApiServicioSiat = new UrlApiServicio();
            $UrlSincronizacion  = $urlApiServicioSiat->getUrlCodigos($this->codigo_ambiente, $this->codigo_modalidad);

            $siat = app(SiatController::class);

            $verificarNit = json_decode($siat->verificarNit(
                $UrlSincronizacion->url_servicio,
                $this->api_token,
                $this->codigo_ambiente,
                $punto_venta_objeto->nombrePuntoVenta,
                $this->codigo_sistema,
                $punto_venta_objeto->sucursal->codigo_sucursal,
                $cuis_objeto->codigo,
                $this->nit,
                $nitVerificar
            ));

            if($verificarNit->estado == "success"){
                $valores = [
                    'estadoSiat' => $verificarNit->resultado->RespuestaVerificarNit->transaccion,
                ];
                $data = Respuesta::success($valores, $verificarNit->resultado->RespuestaVerificarNit->mensajesList);
            }else{
                $data = Respuesta::error(null, $verificarNit);
            }
        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;

    }

    public function formularioFacturacion(Request $request){

        $nitSeleccionado = session('nit_seleccionado');
        $sucursalSeleccionado = session('sucursal_seleccionado');
        $puntoVentaSeleccionado = session('puntoVenta_seleccionado');

        $usuario        = Auth::user();
        $nit_asignados = json_decode($usuario->nit_asignados, true) ?? [];
        $nits           = Nit::whereIn('id', $nit_asignados)->get();

        // dd(
        //     $nitSeleccionado,
        //     $sucursalSeleccionado,
        //     $puntoVentaSeleccionado
        // );

        if (
            $nitSeleccionado &&
            $sucursalSeleccionado &&
            $puntoVentaSeleccionado
            ) {
            // $punto_venta_id = $usuario->punto_venta_id;
            // $punto_venta    = $usuario->punto_venta;
            // $sucursal_id    = $punto_venta->sucursal_id;
            // $sucursal       = $punto_venta->sucursal;

            $punto_venta_id = $puntoVentaSeleccionado->id;
            $punto_venta    = $puntoVentaSeleccionado;
            $sucursal_id    = $sucursalSeleccionado->id;
            $sucursal       = $sucursalSeleccionado;

            $this->inicializarVariables(
                $nitSeleccionado->api_key,
                $nitSeleccionado->codigo_sistema,
                $nitSeleccionado->numero,
                $nitSeleccionado->razon_social,
                $nitSeleccionado->municipio,
                $nitSeleccionado->celular,
                $nitSeleccionado->cafc,
                $nitSeleccionado->codigo_ambiente,
                $nitSeleccionado->codigo_modalidad
            );

            // dd($this->codigo_ambiente, $this->codigo_modalidad);

            $urlApiServicioSiat = new UrlApiServicio();
            $UrlSincronizacion  = $urlApiServicioSiat->getUrlCodigos($this->codigo_ambiente, $this->codigo_modalidad);

            $url1   = $UrlSincronizacion->url_servicio;
            $header = $this->api_token;

            $siat_documento_sector_id = $this->ID_DOCUMENTO_SECTOR_COMPRA_VENTA;

            // para el siat LA CONECCION
            $siat = app(SiatController::class);
            $verificacionSiat = json_decode($siat->verificarComunicacion(
                $url1,
                $header
            ));

            // SACAMOS EL CUIS VIGENTE
            $cuisModelo = new Cuis();
            $cuis       = $cuisModelo->cuisVigente($sucursal_id, $punto_venta_id, $this->codigo_ambiente);
            // dd($cuis, $sucursal_id, $punto_venta_id, $this->codigo_ambiente);

            // SACAMOS EL CUFD VIGENTE
            $cufd = $siat->verificarConeccion($sucursal_id, $cuis->id, $punto_venta->id, $this->codigo_ambiente, $this->codigo_modalidad, $this->api_token, $this->codigo_sistema, $this->nit);

            $servicios = $this->catalogoFiscal($sucursal_id)
                ->join('movimientos', 'movimientos.producto_id', '=', 'productos.id')
                ->where('movimientos.sucursal_id', $sucursal_id)
                ->whereNull('movimientos.deleted_at')
                ->select('productos.id', 'productos.codigo', 'productos.nombre', 'productos.precio_venta as precio')
                ->selectRaw('COALESCE(SUM(movimientos.ingreso), 0) - COALESCE(SUM(movimientos.salida), 0) as stock')
                ->groupBy('productos.id')
                ->having('stock', '>', 0)->orderBy('productos.nombre')->get();

            $tipoDocumento       = TipoDocumentoIdentidad::all();
            $tipoMetodoPago      = TipoMetodoPago::all();
            $tipoMonedas         = TipoMoneda::all();
            $activiadesEconomica = DependeActividad::all();
            $productoServicio    = ProductoServicio::all();
            $unidadMedida        = UnidadMedida::all();

            return view('factura.formularioFacturacion')->with(compact(
                'verificacionSiat',
                'nitSeleccionado',
                'nits',
                'punto_venta_id',
                'sucursal_id',
                'sucursalSeleccionado',
                'puntoVentaSeleccionado',
                'cuis',
                'cufd',
                'servicios',
                'tipoDocumento',
                'tipoMetodoPago',
                'tipoMonedas',
                'activiadesEconomica',
                'productoServicio',
                'unidadMedida',
                'usuario'
            ));

        }else{
            $punto_venta_id = $usuario->punto_venta_id;
            $punto_venta    = $usuario->punto_venta;
            $sucursal_id    = $punto_venta->sucursal_id;
            $sucursal       = $punto_venta->sucursal;

            return view('factura.formularioFacturacion')->with(compact(
                'nitSeleccionado',
                'nits',
                'punto_venta_id',
                'sucursal_id',
                'sucursalSeleccionado',
                'puntoVentaSeleccionado',
            ));
        }


    }

    public function seleccionarNit(Request $request){

        $request->validate([
            'nit_id'                         => 'required|exists:nits,id',
            'sucursal_id_seleccionar_nit'    => 'required',
            'punto_venta_id_seleccionar_nit' => 'required'
        ]);

        $nit_id         = $request->input('nit_id');
        $sucursal_id    = $request->input('sucursal_id_seleccionar_nit');
        $punto_venta_id = $request->input('punto_venta_id_seleccionar_nit');

        $nit = Nit::find($nit_id);
        $sucursal = Sucursal::find($sucursal_id);
        $punto_venta = PuntoVenta::find($punto_venta_id);

        session(['nit_seleccionado' => $nit]);
        session(['sucursal_seleccionado' => $sucursal]);
        session(['puntoVenta_seleccionado' => $punto_venta]);
        return redirect()->route('factura.formularioFacturacion');
    }

    public function emitirFacturaCv(Request $request){

        if($request->ajax()){

            // dd($request->all());

            $nitSeleccionado = session('nit_seleccionado');
            $sucursalSeleccionado = session('sucursal_seleccionado');
            $puntoVentaSeleccionado = session('puntoVenta_seleccionado');

            $this->inicializarVariables(
                $nitSeleccionado->api_key,
                $nitSeleccionado->codigo_sistema,
                $nitSeleccionado->numero,
                $nitSeleccionado->razon_social,
                $nitSeleccionado->municipio,
                $nitSeleccionado->celular,
                $nitSeleccionado->cafc,
                $nitSeleccionado->codigo_ambiente,
                $nitSeleccionado->codigo_modalidad
            );

            $usuario        = Auth::user();
            $punto_venta_id = $puntoVentaSeleccionado->id;

            $punto_venta_objeto = $puntoVentaSeleccionado;
            $sucursal_id        = $sucursalSeleccionado->id;
            $sucursal_objeto    = $sucursalSeleccionado;

            // SACAMOS EL CUIS VIGENTE
            $cuisModelo  = new Cuis();
            $cuis_objeto = $cuisModelo->cuisVigente($sucursal_id, $punto_venta_id, $this->codigo_ambiente);

            $documento_sector = 1;

            $leyendas = [
                "Ley N° 453: Tienes derecho a un trato equitativo sin discriminación en la oferta de servicios.",
                "Ley N° 453: En caso de incumplimiento a lo ofertado o convenido, el proveedor debe reparar o sustituir el servicio.",
                "Ley N° 453: El proveedor debe exhibir certificaciones de habilitación o documentos que acrediten las capacidades u ofertas de servicios especializados.",
                "Ley N° 453: Tienes derecho a recibir información sobre las características y contenidos de los servicios que utilices.",
                "Ley N° 453: El proveedor de servicios debe habilitar medios e instrumentos para efectuar consultas y reclamaciones.",
                "Ley N° 453: El proveedor deberá suministrar el servicio en las modalidades y términos ofertados o convenidos.",
                "Ley N° 453: La interrupción del servicio debe comunicarse con anterioridad a las Autoridades que correspondan y a los usuarios afectados.",
                "Ley N° 453: Los servicios deben suministrarse en condiciones de inocuidad, calidad y seguridad.",
            ];

            $request->validate([
                'carrito' => 'required|array|min:1|max:200',
                'carrito.*.servicio_id' => 'required|integer',
                'carrito.*.precio' => 'required|numeric|decimal:0,2|min:0.01|max:9999999999.99',
                'carrito.*.cantidad' => 'required|numeric|decimal:0,2|min:0.01|max:9999999999.99',
                'carrito.*.descuento' => 'nullable|numeric|in:0',
                'descuento_adicional' => 'nullable|numeric|in:0',
            ]);
            $carroVentas = $request->input('carrito');
            $catalogo = $this->catalogoFiscal($sucursal_id)
                ->with(['siatProductoServicio', 'unidadMedida'])
                ->whereIn('id', array_column($carroVentas, 'servicio_id'))->get()->keyBy('id');
            foreach ($carroVentas as &$item) {
                $precio = $catalogo->get($item['servicio_id'])?->precio_venta;
                abort_if($precio === null || (float) $item['precio'] < (float) $precio, 422, 'El precio de venta no puede ser inferior al precio del catálogo fiscal.');
                $item['descuento'] = 0;
                $item['total'] = $item['subTotal'] = round($item['precio'] * $item['cantidad'], 2);
            }
            unset($item);
            $cliente_id = $request->input('cliente_id');
            $facturacion_datos_tipo_metodo_pago = $request->input('facturacion_datos_tipo_metodo_pago');
            $facturacion_datos_tipo_moneda = $request->input('facturacion_datos_tipo_moneda');
            $tipo_documento = $request->input('tipo_documento');
            $nit_factura = $request->input('nit_factura');
            $razon_factura = $request->input('razon_factura');
            $tipo_facturacion = $request->input('tipo_facturacion');
            $numero_factura_cafc = $request->input('numero_factura_cafc');
            $execpcion = $request->input('execpcion');
            $complemento = $request->input('complemento');
            $descuento_adicional = 0;
            $monto_total = array_sum(array_column($carroVentas, 'subTotal'));
            $uso_cafc = $request->input('uso_cafc');
            $numero_tarjeta = $request->input('numero_tarjeta');
            $monto_gift_card = (float) $request->input('monto_gift_card');
            $numeroEnmascarado = ($numero_tarjeta != null) ? substr($numero_tarjeta, 0, 4).str_repeat('0', strlen($numero_tarjeta) - 8).substr($numero_tarjeta, -4) : null;
            $leyenda = $leyendas[array_rand($leyendas)];
            $cufd_offLine = $request->input('cufd_offLine');
            $fecha_emision_offLine = $request->input('fecha_emision_offLine');
            $hora_emision_offLine = $request->input('hora_emision_offLine');
            $tipo_pago_pagado = $request->input('tipo_pago_pagado');
            $realizo_pago = $request->input('realizo_pago');
            $monto_total_pagado = (float) $request->input('monto_total_pagado');
            $monto_pagado = (float) $request->input('monto_pagado');
            $cambio_pagado = (float) $request->input('cambio_pagado');

            $contenidoabeceraFcv      = array();
            $cabeceraFcv              = array();
            $contenidoFacturaFcv      = array();
            $contenidoDetalleFcv      = array();
            $DetalleFcv               = array();
            $contenidoFacturaPadreFcv = array();
            $idDetalles               = array();

            $contenidoabeceraFcv['nitEmisor']                    = $this->nit;
            $contenidoabeceraFcv['razonSocialEmisor']            = $this->razon_social;
            $contenidoabeceraFcv['municipio']                    = $this->municipio;
            $contenidoabeceraFcv['telefono']                     = $this->celular;
            $contenidoabeceraFcv['numeroFactura']                = null;
            $contenidoabeceraFcv['cuf']                          = null;
            $contenidoabeceraFcv['cufd']                         = null;
            $contenidoabeceraFcv['codigoSucursal']               = $sucursal_objeto->codigo_sucursal;
            $contenidoabeceraFcv['direccion']                    = null;
            $contenidoabeceraFcv['codigoPuntoVenta']             = null;

            // dd($request->all());

            if($tipo_facturacion === "online"){
                $formattedDateTime = $this->sacarFechaFacura();
            }else{
                if($fecha_emision_offLine == null && $hora_emision_offLine == null){
                    $formattedDateTime = $this->sacarFechaFacura();
                }else{
                    $formattedDateTime = Carbon::createFromFormat('Y-m-d H:i', "$fecha_emision_offLine $hora_emision_offLine")->format('Y-m-d\TH:i:s.v');
                }
            }

            // dd($formattedDateTime);

            $contenidoabeceraFcv['fechaEmision']                 = $formattedDateTime;
            $contenidoabeceraFcv['nombreRazonSocial']            = $razon_factura;
            $contenidoabeceraFcv['codigoTipoDocumentoIdentidad'] = $tipo_documento;

            $contenidoabeceraFcv['numeroDocumento']              = $nit_factura;
            $contenidoabeceraFcv['complemento']                  = ($complemento != null && $complemento != '')? $complemento : null;
            $contenidoabeceraFcv['codigoCliente']                = $cliente_id;
            $contenidoabeceraFcv['codigoMetodoPago']             = $facturacion_datos_tipo_metodo_pago;
            $contenidoabeceraFcv['numeroTarjeta']                = ($facturacion_datos_tipo_metodo_pago == 1)? null : (($numero_tarjeta == null)? null : $numeroEnmascarado);
            $contenidoabeceraFcv['montoTotal']                   = $monto_total;
            $contenidoabeceraFcv['montoTotalSujetoIva']          = ($monto_gift_card != null)? (($monto_total - $monto_gift_card)) : $monto_total;
            $contenidoabeceraFcv['codigoMoneda']                 = $facturacion_datos_tipo_moneda;
            $contenidoabeceraFcv['tipoCambio']                   = 1;
            $contenidoabeceraFcv['montoTotalMoneda']             = $monto_total;
            $contenidoabeceraFcv['montoGiftCard']                = $monto_gift_card;
            $contenidoabeceraFcv['descuentoAdicional']           = $descuento_adicional;
            // $contenidoabeceraFcv['codigoExcepcion']              = ($execpcion === "true")? 1 : 0;
            $contenidoabeceraFcv['codigoExcepcion'] =
                            ($tipo_facturacion === "online")
                            ? ( ($execpcion === "true") ? 1 : 0 )  // valor si $tipo_facturacion es "online"
                            : 1;                                  // valor si NO es "online"
            $contenidoabeceraFcv['cafc']                         = null;
            $contenidoabeceraFcv['leyenda']                      = $leyenda;
            $contenidoabeceraFcv['usuario']                      = $usuario->email;
            $contenidoabeceraFcv['codigoDocumentoSector']        = $documento_sector;

            $cabeceraFcv['cabecera'] = $contenidoabeceraFcv;

            array_push($contenidoFacturaFcv, $cabeceraFcv);

            //================================== COMENZAMOS LA TRANSACCION ==================================
            $nivelTransaccion = DB::transactionLevel();
            DB::beginTransaction();
            try {
                Sucursal::whereKey($sucursal_id)->lockForUpdate()->firstOrFail();
                Producto::whereIn('id', $catalogo->keys())->orderBy('id')->lockForUpdate()->get();

            // ----------------- AGREGAMOS EN L ATABLA DETALLES -----------------
            foreach($carroVentas as $key => $item){
                // dd($item);


                $servicio = $catalogo->get($item['servicio_id']);
                $cantidadVenta = $item['cantidad'];
                $cantidadDisponible = (new Movimiento)->cantidaDisponile($sucursal_id, $servicio->id);
                abort_if($cantidadVenta > $cantidadDisponible, 422, 'Stock insuficiente para ' . $servicio->nombre);

                $detalle                        = new Detalle();
                $detalle->usuario_creador_id    = $usuario->id;
                $detalle->sucursal_id           = $sucursal_id;
                $detalle->punto_venta_id        = $punto_venta_id;
                $detalle->cliente_id            = $cliente_id;
                $detalle->producto_id           = $item['servicio_id'];
                $detalle->descripcion_adicional = $item['descripcion_adicional'] ?? null;
                $detalle->nombre_producto = $servicio->nombre;
                $detalle->costo_unitario = $servicio->precio_compra;
                $detalle->precio                = $item['precio'];
                $detalle->cantidad              = $cantidadVenta;
                $detalle->total                 = $item['total'];
                $detalle->descuento             = $item['descuento'];
                $detalle->importe               = $item['subTotal'];
                $detalle->fecha                 = date('Y-m-d H:i:s');
                $detalle->estado                = 'Parapagar';
                $detalle->save();

                //AQUI LO MOVEREMOS LOS DETALLES PARA NO HACER OTRO FOR ABAJO
                $movimiento                          = new Movimiento();
                $movimiento->usuario_creador_id      = $usuario->id;
                $movimiento->sucursal_id             = $sucursal_objeto->id;
                $movimiento->producto_id = $servicio->id;
                $movimiento->detalle_id              = $detalle->id;
                $movimiento->salida                  = $detalle->cantidad;
                $movimiento->ingreso                 = 0;
                $movimiento->fecha                   = date('Y-m-d H:i:s');
                $movimiento->descripcion             = "VENTA";
                $movimiento->save();

                array_push($idDetalles, $detalle->id);

                // ARMAMOS EL CONTENIDO DEL DETALLE
                // dd($servicio, $servicio->siatDependeActividad);
                $contenidoDetalleFcv['actividadEconomica'] = $servicio->siatProductoServicio->codigo_actividad;
                $contenidoDetalleFcv['codigoProductoSin']  = $servicio->siatProductoServicio->codigo_producto;
                $contenidoDetalleFcv['codigoProducto']     = $servicio->codigo ?? (string) $servicio->id;
                $contenidoDetalleFcv['descripcion']        = trim($servicio->nombre . ' ' . ($item['descripcion_adicional'] ?? ''));
                $contenidoDetalleFcv['cantidad']           = $item['cantidad'];
                $contenidoDetalleFcv['unidadMedida']       = $servicio->unidadMedida->codigo_clasificador;
                $contenidoDetalleFcv['precioUnitario']     = $item['precio'];
                $contenidoDetalleFcv['montoDescuento']     = $item['descuento'];
                $contenidoDetalleFcv['subTotal']           = $item['subTotal'];

                $DetalleFcv['detalle'] = $contenidoDetalleFcv;

                array_push($contenidoFacturaFcv, $DetalleFcv);

            }



            $contenidoFacturaPadreFcv['factura'] = $contenidoFacturaFcv;
            $datos                               = $contenidoFacturaPadreFcv;
            $valoresCabecera                     = $datos['factura'][0]['cabecera'];
            $puntoVenta                          = $punto_venta_objeto->codigo;
            $nitEmisorEmpresa                    = $this->nit;
            $sucursalEmpresa                     = $sucursal_objeto->codigo_sucursal;

            if($uso_cafc === "Si"){
                $numeroFacturaEmpresa = $numero_factura_cafc;
            }else{
                $numeroFacturaEmpresa = $this->numeroFactura($sucursal_objeto->id, $punto_venta_objeto->id);
                $numeroFacturaEmpresa = ($numeroFacturaEmpresa == null? 1 : ($numeroFacturaEmpresa+1));
            }

            $nitEmisor          = str_pad($nitEmisorEmpresa,13,"0",STR_PAD_LEFT);
            $fechaEmision       = str_replace(".","",str_replace(":","",str_replace("-","",str_replace("T", "",$valoresCabecera['fechaEmision']))));
            $sucursal           = str_pad($sucursalEmpresa,4,"0",STR_PAD_LEFT);
            $modalidad          = $this->codigo_modalidad;
            $numeroFactura      = str_pad($numeroFacturaEmpresa,10,"0",STR_PAD_LEFT);

            if($tipo_facturacion === "online"){
                $tipoEmision        = 1;
            }
            else{
                if($uso_cafc === "Si"){
                    $datos['factura'][0]['cabecera']['cafc']          = $this->cafc;
                    $datos['factura'][0]['cabecera']['numeroFactura'] = $numero_factura_cafc;
                }
                $tipoEmision = 2;
            }

            $tipoFactura        = ($documento_sector == 8)? 2 : 1; // Factura sin Derecho a Crédito Fiscal
            $tipoFacturaSector  = str_pad($valoresCabecera['codigoDocumentoSector'],2,"0",STR_PAD_LEFT);;
            $puntoVenta         = str_pad($puntoVenta,4,"0",STR_PAD_LEFT);

            $cadena = $nitEmisor.$fechaEmision.$sucursal.$modalidad.$tipoEmision.$tipoFactura.$tipoFacturaSector.$numeroFactura.$puntoVenta;

            // VERIFICAMOS SI EXISTE LOS DATOS SUFICINTES APRA EL MANDAO DEL CORREO
            $cliente        = Cliente::find($cliente_id);
            $swFacturaEnvio = true;
            if(!($cliente && $cliente->correo != null && $cliente->correo != '')){
                // $data['estado'] = "error_email";
                // $data['text']    = "La persona no tiene correo";
                // return $data;
                $swFacturaEnvio = false;
            }

            // dd($datos, $cliente, $cliente_id, $request->all());

            $cliente->nit              = $datos['factura'][0]['cabecera']['numeroDocumento'];
            $cliente->razon_social     = $datos['factura'][0]['cabecera']['nombreRazonSocial'];
            $cliente->save();

            // CODIGO DE JOEL ESETE LO HIZMOMOS NOSOTROS
            $cadenaConM11 = $cadena.$this->calculaDigitoMod11($cadena, 1, 9, false);
            if($tipo_facturacion === "online"){

                $siat = app(SiatController::class);

                $cufdVigente = json_decode(
                    $siat->verificarConeccion(
                        $sucursal_objeto->id,
                        $cuis_objeto->id,
                        $punto_venta_objeto->id,
                        $this->codigo_ambiente,
                        $this->codigo_modalidad,
                        $this->api_token,
                        $this->codigo_sistema,
                        $this->nit
                    ));

                if($cufdVigente == null){
                    $data = Respuesta::error(null, 'No existe un CUFD Vigente');
                    return $data;
                }

                $scufd                  = $cufdVigente->codigo;
                $scodigoControl         = $cufdVigente->codigo_control;
                $sdireccion             = $cufdVigente->direccion;
                $sfechaVigenciaCufd     = $cufdVigente->fecha_vigencia;

            }else{
                // $eventoSignificadoControlller = app(EventoSignificativoController::class);

                // // $empresa_id      = $empresa_objeto->id;
                // $sucursal_id     = $sucursal_objeto->id;
                // $punto_venta_id  = $punto_venta_objeto->id;
                // $codigo_ambiente = $this->codigo_ambiente;

                // //BUSCAMOS EL CUFD ENVIADO
                // $cufdEnviadoUsaurio = Cufd::find($cufd_offLine);

                // $scufd_id           = $cufdEnviadoUsaurio->id;
                // $scufd              = $cufdEnviadoUsaurio->codigo;
                // $scodigoControl     = $cufdEnviadoUsaurio->codigo_control;
                // $sdireccion         = $cufdEnviadoUsaurio->direccion;
                // $sfechaVigenciaCufd = $cufdEnviadoUsaurio->fecha_vigencia;

            }

            $cufPro                                                 = $this->generarBase16($cadenaConM11).$scodigoControl;

            $datos['factura'][0]['cabecera']['numeroFactura']     = $numeroFacturaEmpresa;
            $datos['factura'][0]['cabecera']['cuf']                 = $cufPro;
            $datos['factura'][0]['cabecera']['cufd']                = $scufd;
            $datos['factura'][0]['cabecera']['direccion']           = $sdireccion;
            $datos['factura'][0]['cabecera']['codigoPuntoVenta']    = $puntoVenta;

            $temporal = $datos['factura'];

            $dar = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
                    <facturaComputarizadaCompraVenta xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:noNamespaceSchemaLocation="facturaComputarizadaCompraVenta.xsd">
                    </facturaComputarizadaCompraVenta>';

            $xml_temporal = new SimpleXMLElement($dar);
            $this->formato_xml($temporal, $xml_temporal);

            $nombreArchivo = $cufPro."_".$numeroFacturaEmpresa."_".$nitEmisorEmpresa;

            $xml_temporal->asXML("assets/docs/facturaxml_$nombreArchivo.xml");

            // COMPRIMIMOS EL ARCHIVO A ZIP
            $gzdato = gzencode(file_get_contents("assets/docs/facturaxml_$nombreArchivo.xml",9));
            $fiape = fopen("assets/docs/facturaxml_$nombreArchivo.xml.zip","w");
            fwrite($fiape,$gzdato);
            fclose($fiape);

            //  hashArchivo EL ARCHIVO
            $archivoZip = $gzdato;
            $hashArchivo = hash("sha256", file_get_contents("assets/docs/facturaxml_$nombreArchivo.xml"));

            if($tipo_facturacion === "online"){

                $urlApiServicioSiat = new UrlApiServicio();
                $UrlSincronizacion  = $urlApiServicioSiat->getUrlFacturacionCompraVentaElctronica($this->codigo_ambiente, $this->codigo_modalidad);

                $header                 = $this->api_token;
                $url3                   = $UrlSincronizacion->url_servicio;
                $codigoAmbiente         = $this->codigo_ambiente;
                $codigoDocumentoSector  = $documento_sector;
                $codigoModalidad        = $this->codigo_modalidad;
                $codigoPuntoVenta       = $punto_venta_objeto->codigo;
                $codigoSistema          = $this->codigo_sistema;
                $codigoSucursal         = $sucursal_objeto->codigo_sucursal;
                $scufd                  = $cufdVigente->codigo;
                $scuis                  = $cuis_objeto->codigo;
                $nit                    = $this->nit;
                $tipoFacturaDocumento   = 1;

                $siat = app(SiatController::class);
                // dd($valoresCabecera['fechaEmision']);
                $for  = json_decode($siat->recepcionFactura(
                    $header,
                    $url3,
                    $codigoAmbiente,
                    $codigoDocumentoSector,
                    $codigoModalidad,
                    $codigoPuntoVenta,
                    $codigoSistema,
                    $codigoSucursal,
                    $scufd,
                    $scuis,
                    $nit,
                    $tipoFacturaDocumento,

                    $archivoZip, $valoresCabecera['fechaEmision'],$hashArchivo)
                );

                // NUEVO CODIGO PARA EVITAR ERROES DE GENERACION DE FACTURAS Y EVITAR QUE SE CREE MAS FACTURAS ASI NOMAS
                if($for->estado === "success"){

                    // $codigo_descripcion = $for->resultado->RespuestaServicioFacturacion->codigoDescripcion;
                    if($for->resultado->RespuestaServicioFacturacion->transaccion){
                        $codigo_descripcion = $for->resultado->RespuestaServicioFacturacion->codigoDescripcion;

                        // ESTO ES PARA LA FACTURA LA CREACION
                        $facturaVerdad                          = new Factura();
                        $facturaVerdad->usuario_creador_id      = Auth::user()->id;
                        $facturaVerdad->cliente_id              = $cliente->id;
                        $facturaVerdad->sucursal_id             = $sucursal_objeto->id;
                        $facturaVerdad->punto_venta_id          = $punto_venta_objeto->id;
                        $facturaVerdad->nit_id                  = $nitSeleccionado->id;
                        $facturaVerdad->cufd_id                 = $cufdVigente->id;
                        $facturaVerdad->fecha                   = $datos['factura'][0]['cabecera']['fechaEmision'];
                        $facturaVerdad->nit                     = $datos['factura'][0]['cabecera']['numeroDocumento'];
                        $facturaVerdad->razon_social            = $datos['factura'][0]['cabecera']['nombreRazonSocial'];
                        $facturaVerdad->numero_factura          = $numeroFacturaEmpresa;
                        $facturaVerdad->facturado               = "Si";
                        $facturaVerdad->total                   = $datos['factura'][0]['cabecera']['montoTotal'];
                        $facturaVerdad->monto_total_subjeto_iva = $datos['factura'][0]['cabecera']['montoTotalSujetoIva'];
                        $facturaVerdad->descuento_adicional     = $datos['factura'][0]['cabecera']['descuentoAdicional'];
                        $facturaVerdad->cuf                     = $datos['factura'][0]['cabecera']['cuf'];
                        $facturaVerdad->productos_xml           = file_get_contents("assets/docs/facturaxml_$nombreArchivo.xml");
                        $facturaVerdad->codigo_descripcion      = $codigo_descripcion;
                        $facturaVerdad->codigo_recepcion        = $for->resultado->RespuestaServicioFacturacion->codigoRecepcion;
                        $facturaVerdad->codigo_transaccion      = $for->resultado->RespuestaServicioFacturacion->transaccion;
                        $facturaVerdad->descripcion             = NULL;
                        $facturaVerdad->uso_cafc                = "No";
                        $facturaVerdad->tipo_factura            = "online";
                        $facturaVerdad->estado_pago             = ($monto_pagado >= $monto_total)? 'PAGADO' : 'DEUDA' ;
                        $facturaVerdad->save();

                        // AHORA AREMOS PARA LOS DETALLES
                        Detalle::whereIn('id', $idDetalles)
                                ->update([
                                    'estado'     => 'Finalizado',
                                    'factura_id' => $facturaVerdad->id
                                ]);

                        // if($realizo_pago == "true"){
                        //     // PARA LA TABLA PAGOS
                        //     $pago                     = new Pago();
                        //     $pago->usuario_creador_id = $usuario->id;
                        //     $pago->factura_id         = $facturaVerdad->id;
                        //     $pago->caja_id            = $cajaAbierta->id;
                        //     $pago->monto              = ($monto_pagado <= $monto_total)? $monto_pagado : $monto_total ;
                        //     $pago->punto_venta_id     = $punto_venta_objeto->id;
                        //     $pago->cambio             = $cambio_pagado;
                        //     $pago->fecha              = $datos['factura'][0]['cabecera']['fechaEmision'];
                        //     $pago->descripcion        = 'VENTA';
                        //     $pago->apertura_caja      = 'No';
                        //     $pago->tipo_pago          = $tipo_pago_pagado;
                        //       // $pago->estado             = $tipo_pago_pagado === 'EFECTIVO'? 'INGRESO' : 'SALIDA';
                        //     $pago->estado = 'INGRESO';
                        //     $pago->save();
                        // }

                        // DE AQUI VERIFICAMOS SI ES PRODUCTO O SERVICIO

                        DB::commit();
                        $data['estado'] = $codigo_descripcion;
                        $data['numero'] = $facturaVerdad->id;

                        // ***************** ENVIAMOS EL CORREO DE LA FACTURA *****************
                            if($swFacturaEnvio){
                                $nombre = $cliente->nombres." ".$cliente->ap_paterno." ".$cliente->ap_materno;
                                // $this->enviaCorreo(
                                //     $cliente->correo,
                                //     $nombre,
                                //     $numeroFacturaEmpresa,
                                //     $facturaVerdad->fecha,
                                //     $facturaVerdad->id
                                // );

                                // dd($d);
                            }

                    }else{
                        $data['estado'] = "RECHAZADA";
                        $data['text'] = json_encode($for->resultado->RespuestaServicioFacturacion->mensajesList);
                    }
                }else{
                    $data['estado'] = "RECHAZADA";
                    $data['text'] = $for->msg;
                }
            }else{

                // // ESTO ES PARA LA FACTURA LA CREACION
                // $facturaVerdad                          = new Factura();
                // $facturaVerdad->usuario_creador_id      = Auth::user()->id;
                // $facturaVerdad->cliente_id              = $cliente->id;
                // $facturaVerdad->sucursal_id             = $sucursal_objeto->id;
                // $facturaVerdad->punto_venta_id          = $punto_venta_objeto->id;
                // $facturaVerdad->cufd_id                 = $scufd_id;
                // $facturaVerdad->fecha                   = $datos['factura'][0]['cabecera']['fechaEmision'];
                // $facturaVerdad->nit                     = $datos['factura'][0]['cabecera']['numeroDocumento'];
                // $facturaVerdad->razon_social            = $datos['factura'][0]['cabecera']['nombreRazonSocial'];

                // if($uso_cafc === "Si")
                //     $facturaVerdad->numero_cafc          = $numeroFacturaEmpresa;
                // else
                //     $facturaVerdad->numero_factura       = $numeroFacturaEmpresa;

                // $facturaVerdad->facturado                = "Si";
                // $facturaVerdad->total                    = $datos['factura'][0]['cabecera']['montoTotal'];
                // $facturaVerdad->monto_total_subjeto_iva  = $datos['factura'][0]['cabecera']['montoTotalSujetoIva'];
                // $facturaVerdad->descuento_adicional      = $datos['factura'][0]['cabecera']['descuentoAdicional'];
                // $facturaVerdad->cuf                      = $datos['factura'][0]['cabecera']['cuf'];
                // $facturaVerdad->productos_xml            = file_get_contents("assets/docs/facturaxml_$nombreArchivo.xml");
                // $facturaVerdad->codigo_descripcion       = NULL;
                // $facturaVerdad->codigo_recepcion         = NULL;
                // $facturaVerdad->codigo_transaccion       = NULL;
                // $facturaVerdad->descripcion              = NULL;
                // $facturaVerdad->uso_cafc                 = ($uso_cafc === "Si")? "Si" : "No";
                // $facturaVerdad->tipo_factura             = "offline";

                // $facturaVerdad->save();

                // // AHORA AREMOS PARA LOS PAGOS
                // Detalle::whereIn('id', $idDetalles)
                // ->update([
                //     'estado'     => 'Finalizado',
                //     'factura_id' => $facturaVerdad->id
                // ]);

                // if($swFacturaEnvio){
                //     // ***************** ENVIAMOS EL CORREO DE LA FACTURA *****************
                //     $nombre = $cliente->nombres." ".$cliente->ap_paterno." ".$cliente->ap_materno;
                //     // $this->enviaCorreo(
                //     //     $cliente->correo,
                //     //     $nombre,
                //     //     $numeroFacturaEmpresa,
                //     //     $facturaVerdad->fecha,
                //     //     $facturaVerdad->id
                //     // );
                // }

                $data = ['estado' => 'error', 'text' => 'La emisión fuera de línea no está habilitada.'];
            }

            $archivo = "assets/docs/facturaxml_$nombreArchivo.xml";
            $archivoZip = "assets/docs/facturaxml_$nombreArchivo.xml.zip";

            // Verifica si el archivo existe antes de intentar eliminarlo
            if (file_exists($archivo))
                unlink($archivo);

            if(file_exists($archivoZip))
                unlink($archivoZip);

            } finally {
                if (DB::transactionLevel() > $nivelTransaccion) {
                    DB::rollBack($nivelTransaccion);
                }
            }
        }else{
            $data['text']   = 'No existe';
            $data['estado'] = 'error';
        }
        return $data;
    }

    public function numeroFactura($sucursal_id, $punto_venta_id){


        $numeroFactura = Factura::where('sucursal_id', $sucursal_id)
                                ->where('punto_venta_id', $punto_venta_id)
                                ->selectRaw('MAX(CAST(numero_factura AS UNSIGNED)) as numero_factura')
                                ->pluck('numero_factura')
                                ->first();

        return $numeroFactura;
    }

    public function generaPdfFacturaNewCv(Request $request, $factura_id){

        $usuario = Auth::user();
        $nitSeleccionado = session('nit_seleccionado');
        $sucursalSeleccionado = session('sucursal_seleccionado');
        $puntoVentaSeleccionado = session('puntoVenta_seleccionado');
        $this->inicializarVariables(
            $nitSeleccionado->api_key,
            $nitSeleccionado->codigo_sistema,
            $nitSeleccionado->numero,
            $nitSeleccionado->razon_social,
            $nitSeleccionado->municipio,
            $nitSeleccionado->celular,
            $nitSeleccionado->cafc,
            $nitSeleccionado->codigo_ambiente,
            $nitSeleccionado->codigo_modalidad
        );

        // $empresa_id     = $usuario->empresa_id;
        $punto_venta_id = $usuario->punto_venta_id;
        // $sucursal_id    = $usuario->sucursal_id;
        // $empresa        = $usuario->empresa;

        $factura = Factura::find($factura_id);

        if($factura){
            // if($factura->empresa_id == $empresa_id){

                $xml     = $factura['productos_xml'];

                $archivoXML = new SimpleXMLElement($xml);

                $cabeza = (array) $archivoXML;

                $cuf            = (string)$cabeza['cabecera']->cuf;
                $numeroFactura  = (string)$cabeza['cabecera']->numeroFactura;


                $urlApiServicioSiat = new UrlApiServicio();
                $UrlVerificaFactura = $urlApiServicioSiat->getUrlVerificaFactura($this->codigo_ambiente);

                // Genera el texto para el código QR
                // $textoQR = $factura->empresa->url_verifica."?nit=".$empresa->nit."&cuf=".$factura->cuf."&numero=".$numeroFactura."&t=2";
                $textoQR = $UrlVerificaFactura->url_servicio."?nit=".$this->nit."&cuf=".$factura->cuf."&numero=".$numeroFactura."&t=2";
                // Genera la ruta temporal para guardar la imagen del código QR
                $rutaImagenQR = storage_path('app/public/qr_code.png');
                // Genera el código QR y guarda la imagen en la ruta temporal
                QrCode::generate($textoQR, $rutaImagenQR);

                $pdf = PDF::loadView('factura.pdf.generaPdfFacturaNewCv', compact('factura', 'archivoXML','rutaImagenQR'))->setPaper('letter');

                return $pdf->stream('facturaCv.pdf');
            // }else{
            //     throw new AuthorizationException();
            // }
        }else{
            throw new NotFoundHttpException();
        }
    }

    public function imprimeRecibo(Request $request, $factura_id){

        $usuario = Auth::user();
        $titulo = 'Recibo';

        $factura = Factura::find($factura_id);

        if($factura){
            // if($factura->empresa_id == $empresa_id){

                $pdf = PDF::loadView('factura.pdf.imprimeRecibo', compact('factura', 'titulo'))->setPaper('letter');

                return $pdf->stream('recibo.pdf');
            // }else{
            //     throw new AuthorizationException();
            // }
        }else{
            throw new NotFoundHttpException();
        }

    }

    public function imprimeReciboSinPrecio(Request $request, $factura_id){
        $usuario = Auth::user();
        $titulo = 'Recibo';

        $factura = Factura::find($factura_id);

        if ($factura) {
            $pdf = PDF::loadView('factura.pdf.imprimeReciboSinPrecio', compact('factura', 'titulo'))->setPaper('letter');
            return $pdf->stream('recibo.pdf');
        } else {
            throw new NotFoundHttpException();
        }
    }

    public function anularRecibo(Request $request)
    {
        $datos = $request->validate([
            'venta' => 'required|integer',
            'motivo' => 'required|string|max:255',
            'password' => 'required|string|current_password',
        ]);

        return DB::transaction(function () use ($request, $datos) {
            $sucursal = Factura::findOrFail($datos['venta'])->sucursal_id;
            $cajaAbierta = (new Caja)->sacaCajaVigente($sucursal);
            $caja = $cajaAbierta ? Caja::where('estado', 'Abierta')->lockForUpdate()->find($cajaAbierta->id) : null;
            $factura = Factura::whereKey($datos['venta'])->lockForUpdate()->firstOrFail();
            abort_if($factura->estado === 'Anulado' || $factura->facturado === 'Si', 422, 'Solo se pueden anular recibos vigentes desde esta opción.');

            $detalles = $factura->detalles()->get();
            $productos = Producto::withTrashed()->whereIn('id', $detalles->pluck('producto_id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($detalles as $detalle) {
                $producto = $productos->get($detalle->producto_id);
                if ($producto?->numero_serie) {
                    $producto->estado_producto = 'DISPONIBLE';
                    $producto->save();
                }
                Movimiento::where('detalle_id', $detalle->id)->delete();
            }

            $factura->usuario_eliminador_id = $request->user()->id;
            $factura->estado = 'Anulado';
            $factura->motivo_anulacion = $datos['motivo'];
            $factura->save();
            $factura->detalles()->delete();
            $pagos = $factura->pagos()->where('estado', 'INGRESO')->whereNull('fecha_anulacion')->get();
            abort_if($pagos->isNotEmpty() && ! $caja, 422, 'La sucursal necesita una caja abierta para registrar la devolución.');
            foreach ($pagos as $pago) {
                Pago::create([
                    'factura_id' => $factura->id,
                    'usuario_creador_id' => $request->user()->id,
                    'punto_venta_id' => $caja->punto_venta_id,
                    'caja_id' => $caja->id,
                    'monto' => $pago->monto,
                    'cambio' => 0,
                    'fecha' => now(),
                    'descripcion' => 'DEVOLUCIÓN POR ANULACIÓN',
                    'tipo_pago' => $pago->tipo_pago,
                    'apertura_caja' => 'No',
                    'estado' => 'SALIDA',
                ]);
            }

            return Respuesta::success(null, 'Se anul? la venta.');
        });
    }

    public function reportePDF(Request $request){

        if($request->ajax()){

            // DE AQUI ESE EL ANTIGUO
            $usuario_id     = Auth::user()->id;
            $empresa_id     = Auth::user()->empresa_id;
            $sucursal_id    = Auth::user()->sucursal_id;
            $punto_venta_id = Auth::user()->punto_venta_id;
            $empresa        = Auth::user()->empresa;

            $query = Factura::select(
                'facturas.numero_cafc',
                'facturas.estado',
                'facturas.codigo_descripcion',
                'facturas.tipo_factura',
                'facturas.uso_cafc',
                'facturas.nit',
                'facturas.cuf',
                'facturas.id',
                'facturas.fecha',
                'facturas.total',
                'facturas.razon_social',
                'facturas.numero_factura',
                'facturas.numero_recibo',
                'facturas.motivo_anulacion',
                'facturas.sucursal_id',
                // 'facturas.empresa_id',
                // 'facturas.siat_documento_sector_id',
                'facturas.usuario_creador_id',
                'facturas.usuario_vendedor_id',

                'clientes.cedula',
                'clientes.nombres',
                'clientes.ap_paterno',
                'clientes.ap_materno',
                )
            ->join('clientes', 'clientes.id', '=', 'facturas.cliente_id')
            ->whereNull('facturas.estado')
            // ->where('facturas.empresa_id', $empresa_id)
            // ->where('facturas.sucursal_id', $sucursal_id)
            // ->where('facturas.punto_venta_id', $punto_venta_id)
            ;

            // dd($request->all());

            // if(!is_null($request->input('buscar_nro_factura'))){
            //     $numero_factura = $request->input('buscar_nro_factura');
            //     $query->where('facturas.numero_factura', $numero_factura);
            // }

            // if(!is_null($request->input('buscar_cliente_id'))){
            //     $cliente_id = $request->input('buscar_cliente_id');
            //     $query->where('clientes.id', $cliente_id);
            // }

            if(!is_null($request->input('buscar_vendedor_id'))){
                $vendedor_id = $request->input('buscar_vendedor_id');
                $query->where('facturas.usuario_vendedor_id', $vendedor_id);
            }

            if (!is_null($request->input('buscar_sucursal_id'))) {
                $sucursal_id = $request->input('buscar_sucursal_id');
                $query->where('facturas.sucursal_id', $sucursal_id);
            }

            if(!is_null($request->input('buscar_fecha_inicio')) && !is_null($request->input('buscar_fecha_fin'))){
                $fecha_ini = $request->input('buscar_fecha_inicio');
                $fecha_fin = $request->input('buscar_fecha_fin');
                $query->whereBetween('facturas.fecha', [$fecha_ini." 00:00:00", $fecha_fin." 23:59:59"]);
            }

            $facturas = $query->get();

            // Generar el PDF, configurando la orientación y el tamaño
            $pdf = PDF::loadView('factura.pdf.reportePDF', compact('facturas','empresa'))
            ->setPaper('letter', 'landscape'); // 'letter' es tamaño carta, 'landscape' es horizontal

            // Forzar la descarga del PDF con un nombre específico
            return $pdf->download('reporte_facturas.pdf');

        }else{
            $data['text']   = 'No existe';
            $data['estado'] = 'error';
        }

        return $data;

    }

    public function reporteExcel(Request $request)
    {

        if ($request->ajax()) {

            // DE AQUI ESE EL ANTIGUO
            $usuario_id     = Auth::user()->id;
            $empresa_id     = Auth::user()->empresa_id;
            $sucursal_id    = Auth::user()->sucursal_id;
            $punto_venta_id = Auth::user()->punto_venta_id;
            $empresa        = Auth::user()->empresa;

            $query = Factura::select(
                'facturas.numero_cafc',
                'facturas.estado',
                'facturas.codigo_descripcion',
                'facturas.tipo_factura',
                'facturas.uso_cafc',
                'facturas.nit',
                'facturas.cuf',
                'facturas.id',
                'facturas.fecha',
                'facturas.total',
                'facturas.razon_social',
                'facturas.numero_factura',
                'facturas.numero_recibo',
                'facturas.motivo_anulacion',
                'facturas.sucursal_id',
                'facturas.usuario_creador_id',
                'facturas.usuario_vendedor_id',

                'clientes.cedula',
                'clientes.nombres',
                'clientes.ap_paterno',
                'clientes.ap_materno',
            )
                ->join('clientes', 'clientes.id', '=', 'facturas.cliente_id')
            ;

            if (!is_null($request->input('buscar_vendedor_id'))) {
                $vendedor_id = $request->input('buscar_vendedor_id');
                $query->where('facturas.usuario_vendedor_id', $vendedor_id);
            }

            if (!is_null($request->input('buscar_sucursal_id'))) {
                $sucursal_id = $request->input('buscar_sucursal_id');
                $query->where('facturas.sucursal_id', $sucursal_id);
            }

            if (!is_null($request->input('buscar_fecha_inicio')) && !is_null($request->input('buscar_fecha_fin'))) {
                $fecha_ini = $request->input('buscar_fecha_inicio');
                $fecha_fin = $request->input('buscar_fecha_fin');
                $query->whereBetween('facturas.fecha', [$fecha_ini . " 00:00:00", $fecha_fin . " 23:59:59"]);
            }

            $facturas = $query->get();

            // generacion del excel
            $fileName = 'Facturas.xlsx';
            $libro = new Spreadsheet();
            $hoja = $libro->getActiveSheet();

            // Ajustar ancho de columnas
            $hoja->getColumnDimension('A')->setWidth(15); // N°
            $hoja->getColumnDimension('B')->setWidth(25); // SUCURSAL
            $hoja->getColumnDimension('C')->setWidth(25); // CLIENTE
            $hoja->getColumnDimension('D')->setWidth(15); // VENDEDOR
            $hoja->getColumnDimension('E')->setWidth(20); // RAZON SOCIAL
            $hoja->getColumnDimension('F')->setWidth(15); // NIT
            $hoja->getColumnDimension('G')->setWidth(20); // FECHA
            $hoja->getColumnDimension('H')->setWidth(20); // ESTADO
            $hoja->getColumnDimension('I')->setWidth(20); // MOTIVO ANULACION
            $hoja->getColumnDimension('J')->setWidth(20); // MONTO
            $hoja->getColumnDimension('K')->setWidth(20); // MONTO

            // Añadir datos a la hoja de cálculo
            $hoja->setCellValue('A1', "REPORTE CENTRALIZADO DE VENTAS");
            $hoja->setCellValue('A2', "LISTADO DE FACTURAS");
            $hoja->setCellValue('A3', date('d/m/Y H:i:s'));

            $hoja->setCellValue('A4', "N°");
            $hoja->setCellValue('B4', "SUCURSAL");
            $hoja->setCellValue('C4', "CLIENTE");
            $hoja->setCellValue('D4', "VENDEDOR");
            $hoja->setCellValue('E4', "RAZON SOCIAL");
            $hoja->setCellValue('F4', "NIT");
            $hoja->setCellValue('G4', "FECHA");
            $hoja->setCellValue('H4', "ESTADO");
            $hoja->setCellValue('I4', "MOTIVO ANULACION");
            $hoja->setCellValue('J4', "MONTO");
            $hoja->setCellValue('k4', "PROVEEDOR");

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

            $hoja->mergeCells('A1:k1');
            $hoja->mergeCells('A2:k2');
            $hoja->mergeCells('A3:k3');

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
            foreach ($facturas  as $key => $fac) {
                $num_fac = $fac->numero_recibo;

                $hoja->setCellValue('A' . $contadorInicio, $num_fac);
                $hoja->setCellValue('B' . $contadorInicio, $fac->sucursal->nombre);
                $hoja->setCellValue('C' . $contadorInicio, $fac->nombres . " " . $fac->ap_paterno . " " . $fac->ap_materno);
                $hoja->setCellValue('D' . $contadorInicio, $fac->vendedor?->nombres." ". $fac->vendedor?->ap_paterno . " " . $fac->vendedor?->ap_materno);
                $hoja->setCellValue('E' . $contadorInicio, $fac->razon_social);
                $hoja->setCellValue('F' . $contadorInicio, $fac->nit);
                $hoja->setCellValue('G' . $contadorInicio, $fac->fecha);
                $hoja->setCellValue('H' . $contadorInicio, (!is_null($fac->estado) ? $fac->estado : 'Vigente'));
                $hoja->setCellValue('I' . $contadorInicio, $fac->motivo_anulacion);
                $hoja->setCellValue('J' . $contadorInicio, $fac->total);

                $proveedores = $fac->detalles
                                    ->pluck('producto.proveedor')
                                    ->filter()
                                    ->unique('id')
                                    ->values();

                $p = "";

                if($proveedores->isNotEmpty()){
                    foreach ($proveedores as $key => $proveedor) {
                        $p.=  $proveedor->nombre." , ";
                    }
                }

                $hoja->setCellValue('K' . $contadorInicio, $p);

                // AQUI PARA LOS PAGOS
                $pagos = $fac->pagos;
                $tipoPagos = "";
                $cantidad = count($pagos);
                foreach ($pagos as $key => $pago) {
                    $complemento = (($key + 1) < $cantidad) ? " / " : "";
                    $tipoPagos   = $tipoPagos . $pago->tipo_pago . $complemento;
                }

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

    protected function cantidadStockEmpresa($sucursal_id, $id_servicio){
        $movimientoModelo = new Movimiento();
        $stock = $movimientoModelo->cantidaDisponile($sucursal_id, $id_servicio);

        if($stock > 0){
            $valores = [
                'cantidad' => $stock,
            ];
            $data = Respuesta::success($valores, "Cantidad Existente en almacen");
        }else{
            $data = Respuesta::error(null, "Cantidad no disponible en almacen");
        }
        return $data;
    }

    private function catalogoFiscal(int $sucursalId)
    {
        return Producto::whereNull('productos.numero_serie')
            ->where(fn ($query) => $query->whereNull('productos.estado_producto')
                ->orWhereNotIn('productos.estado_producto', ['VENDIDO', 'EN SOPORTE', 'DE BAJA']))
            ->whereHas('siatProductoServicio', fn ($query) => $query
                ->where('sucursal_id', $sucursalId)
                ->whereNotNull('codigo_actividad')->whereNotNull('codigo_producto'))
            ->whereHas('unidadMedida', fn ($query) => $query->whereNotNull('codigo_clasificador'));
    }

    private function inicializarVariables(
        $api_token,
        $codigo_sistema,
        $nit,
        $razon_social,
        $municipio,
        $celular,
        $cafc,
        $codigo_ambiente,
        $codigo_modalidad
    ){
        $this->codigo_ambiente                  = $codigo_ambiente;
        $this->codigo_modalidad                 = $codigo_modalidad;
        $this->ID_DOCUMENTO_SECTOR_COMPRA_VENTA = config('siat.ID_DOCUMENTO_SECTOR_COMPRA_VENTA');
        $this->api_token                        = "apikey: TokenApi ".$api_token;
        $this->codigo_sistema                   = $codigo_sistema;
        $this->nit                              = $nit;
        $this->razon_social                     = $razon_social;
        $this->municipio                        = $municipio;
        $this->celular                          = $celular;
        $this->cafc                             = $cafc;
    }

    protected function sacarFechaFacura(){
        $microtime         = microtime(true);
        $seconds           = floor($microtime);
        $milliseconds      = round(($microtime - $seconds) * 1000);
        $formattedDateTime = date("Y-m-d\TH:i:s.") . str_pad($milliseconds, 3, '0', STR_PAD_LEFT);
        return $formattedDateTime;
    }

    protected function calculaDigitoMod11($cadena, $numDig, $limMult, $x10){

        $mult = 0;
        $suma = 0;
        $dig = 0;
        $i = 0;
        $n = 0;

        if (!$x10) {
            $numDig = 1;
        }

        for ($n = 1; $n <= $numDig; $n++) {
            $suma = 0;
            $mult = 2;

            for ($i = strlen($cadena) - 1; $i >= 0; $i--) {
                $suma += ($mult * intval(substr($cadena, $i, 1)));

                if (++$mult > $limMult) {
                    $mult = 2;
                }
            }

            if ($x10) {
                $dig = (($suma * 10) % 11) % 10;
            } else {
                $dig = $suma % 11;
            }

            if ($dig == 10) {
                $cadena .= "1";
            }

            if ($dig == 11) {
                $cadena .= "0";
            }

            if ($dig < 10) {
                $cadena .= strval($dig);
            }
        }

        return substr($cadena, strlen($cadena) - $numDig, $numDig);
    }

    protected function formato_xml($temporal, $xml_temporal){
        $ns_xsi = "http://www.w3.org/2001/XMLSchema-instance";
        foreach($temporal as $key => $value){
            if(is_array($value)){
                if(!is_numeric($key)){
                    $subnodo = $xml_temporal->addChild("$key");
                    $this->formato_xml($value, $subnodo);
                }else{
                    $this->formato_xml($value, $xml_temporal);
                }
            }else{
                if($value == null && $value <> '0'){
                    $hijo = $xml_temporal->addChild("$key",htmlspecialchars("$value"));
                    $hijo->addAttribute('xsi:nil','true', $ns_xsi);
                }else{
                    $xml_temporal->addChild("$key", htmlspecialchars("$value"));
                }
            }
        }
    }

    protected function generarBase16($caracteres) {
        $pString = ltrim($caracteres, '0');
        $vValor  = gmp_init($pString);
        return strtoupper(gmp_strval($vValor, 16));
    }
}
