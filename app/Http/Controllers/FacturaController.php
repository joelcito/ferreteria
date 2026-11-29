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
use App\Models\ProductoImportacion;
use Illuminate\Support\Facades\Auth;
use App\Models\MovimientoImportacion;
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

    public function formulario(Request $request) {

        $usuario    = Auth::user();
        $puntoVenta = $usuario->puntoVenta;
        $sucursal   = $puntoVenta->sucursal;

        $servicios = Producto::select('productos.id', 'productos.nombre', 'productos.precio_venta', 'productos.numero_serie', 'productos.garantia')
                            ->join('movimientos', 'movimientos.producto_id', '=', 'productos.id')
                            ->selectRaw('SUM(movimientos.ingreso) - SUM(movimientos.salida) as stock')
                            ->where('productos.estado_producto', '!=', 'VENDIDO')
                            ->where('productos.estado_producto', '!=', 'EN SOPORTE')
                            ->where('productos.estado_producto', '!=', 'DE BAJA')
                            ->where('movimientos.sucursal_id', $sucursal->id)
                            ->whereNull('movimientos.deleted_at')
                            ->groupBy('productos.id', 'productos.nombre')
                            ->get();
                            // dd(count($servicios));
                            // ->toSql();
                            // dd($servicios, $sucursal->id);

        $qrs = QrBanco::all();

        // PARA VERIFICAR LA CAJA
        $caja = new Caja();
        $cajaAbierta = $caja->sacaCajaVigente($sucursal->id);

        $tipoPagos = QrBanco::all();

        // SACAMOS A LOS VENDEDORES
        // $vendedores = User::where('rol_id', 2)->get();
        $vendedores = User::all();

        return view('factura.formulario')->with(compact('servicios', 'qrs', 'cajaAbierta', 'usuario', 'tipoPagos', 'vendedores'));

    }

    public function ajaxListadoClientesBusqueda(Request $request){
        if($request->ajax()){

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
        $tipo = $request->input('tipo'); // RECIBO | COTIZACION

        DB::beginTransaction();

        try {

            if ($tipo === 'RECIBO') {
                return $this->emitirRecibo($request);
            }

            if ($tipo === 'COTIZACION') {
                return $this->emitirCotizacion($request);
            }

            throw new \Exception("Tipo inválido");

        } catch (\Exception $e) {
            DB::rollBack();
            return Respuesta::error(null, $e->getMessage());
        }
    }

    public function emitirRecibo(Request $request){

        if($request->ajax()){
            try {

                // dd($request->all());

                $usuario                   = Auth::user();

                $punto_venta_objeto        = $usuario->punto_venta;
                $punto_venta_id            = $punto_venta_objeto->id;
                $sucursal_objeto           = $punto_venta_objeto->sucursal;
                $sucursal_id               = $sucursal_objeto->id;
                $carroVentas               = $request->input('carrito');
                $carritoAccesorio          = $request->input('carritoAccesorio');
                $cliente_id                = $request->input('cliente_id');
                $descuento_adicional       = $request->input('descuento_adicional');
                $monto_total               = (float)$request->input('monto_total');
                $tipo_pago_pagado          = $request->input('tipo_pago_pagado');
                $realizo_pago              = $request->input('realizo_pago');
                $monto_total_pagado        = (float)$request->input('monto_total_pagado');
                $monto_pagado              = (float)$request->input('monto_pagado');
                $cambio_pagado             = (float)$request->input('cambio_pagado');
                $qr_banco_id               = $request->input('qr_banco_id');
                $descripcion               = $request->input('descripcion');
                $usuario_vendedor_id       = $request->input('vendedor');

                $tipo_pago_pagado_recibo_2 = $request->input('tipo_pago_pagado_2');
                $monto_pagado_recibo_2     = (float)$request->input('monto_pagado_2');
                $cambio_pagado_recibo_2    = (float)$request->input('cambio_pagado_2');
                $es_cotizacion             = isset($request->es_cotizacion) ? $request->es_cotizacion : null;

                // dd($es_cotizacion);

                // if($descuento_adicional > 0){
                //     $totalSubTotales = 0;
                //     foreach ($carroVentas as $item)
                //         $totalSubTotales += (float) $item['subTotal'];

                //     $descuento_adicional = $totalSubTotales - $monto_total;

                // }

                // PREGUNTAMOS POR LA CAJA
                $caja = new Caja();
                $cajaAbierta = $caja->sacaCajaVigente($sucursal_objeto->id);
                if($cajaAbierta == null){
                    $data['estado'] = "RECHAZADA";
                    $data['text'] = 'NO SE ENCONTRO UN CAJA ABIERTA';
                    return $data;
                }

                // VERIFICAMOS SI PAGO LA TOTALIDAD O NO
                $precio1 = $monto_pagado - $cambio_pagado;
                $precio2 = $monto_pagado_recibo_2 - $cambio_pagado_recibo_2;

                // dd(
                //     $precio1,
                //     $precio2,
                //     $monto_total_pagado,
                //     (($precio1 + $precio2) != $monto_total_pagado),
                //     $request->all()
                // );

                // if(($precio1 + $precio2) != $monto_total_pagado){
                //     $data['estado'] = false;
                //     $data['text']   = 'EL DEBE CANCELAR EN SU TOTALIDAD EL PRECIO DE VENTA';
                //     return $data;
                // }

                $idDetalles = array();

                //================================== COMENZAMOS LA TRANSACCION ==================================
                DB::beginTransaction();

                // ----------------- AGREGAMOS EN L ATABLA DETALLES -----------------
                // dd($carroVentas[0]['servicio_id']);
                foreach($carroVentas as $key => $item){

                    $servicio = Producto::find($item['servicio_id']);

                    $detalle                        = new Detalle();
                    $detalle->usuario_creador_id    = $usuario->id;
                    $detalle->sucursal_id           = $sucursal_id;
                    $detalle->punto_venta_id        = $punto_venta_id;
                    $detalle->cliente_id            = $cliente_id;
                    $detalle->producto_id           = $item['servicio_id'];
                    $detalle->nombre_producto       = $servicio->nombre;
                    $detalle->descripcion_adicional = $item['descripcion_adicional'];
                    $detalle->numero_serie          = $item['numero_serie'];
                    $detalle->numero_imei           = $item['numero_imei'];
                    $detalle->precio                = $item['precio'];
                    $detalle->cantidad              = $item['cantidad'];
                    $detalle->descuento             = $item['descuento'];
                    $detalle->total                 = $item['total'];
                    $detalle->importe               = $item['subTotal'];
                    $detalle->fecha                 = date('Y-m-d H:i:s');
                    $detalle->estado                = 'Parapagar';
                    $detalle->save();

                    // DE AQUI VEREMOS LOS ACCESORIOS QUE TIENE
                    if (isset($carritoAccesorio[$item['servicio_id']])) {
                        $accesorios          = $carritoAccesorio[$item['servicio_id']];  // array de accesorios del producto
                        $detalle->accesorios = $accesorios;
                        $detalle->save();

                        foreach ($accesorios as $key => $accesorio) {

                            //VERIFICAMOS QUE EXISTA EN ALMACEN ANTES DE CONTINUAR
                            $cantidad_almacen = $this->cantidadStockEmpresa($sucursal_id, $accesorio['id']);

                            if($cantidad_almacen->estado){
                                if(1 > $cantidad_almacen->data['cantidad']){
                                    DB::rollBack();
                                    $productoServicio = Producto::find($accesorio['id']);
                                    $data = Respuesta::error(null, 'Cantidad Solicitada 1, cantidad en almacen '.$cantidad_almacen['cantidad'].' del producto '.$productoServicio->descripcion);
                                    return $data;
                                }
                            }else{
                                $data = $cantidad_almacen;
                                DB::rollBack();
                                return $data;
                            }

                            // AGREGAMOS LOS MOVIMIENTOS
                            $movimientoAccesorio                     = new Movimiento();
                            $movimientoAccesorio->usuario_creador_id = $usuario->id;
                            $movimientoAccesorio->sucursal_id        = $sucursal_objeto->id;
                            $movimientoAccesorio->producto_id        = $accesorio['id'];
                            $movimientoAccesorio->detalle_id         = $detalle->id;
                            $movimientoAccesorio->salida             = 1;
                            $movimientoAccesorio->ingreso            = 0;
                            $movimientoAccesorio->fecha              = date('Y-m-d H:i:s');
                            $movimientoAccesorio->descripcion        = "VENTA | ACCESORIO";
                            $movimientoAccesorio->save();
                        }
                    }

                    //VERIFICAMOS QUE EXISTA EN ALMACEN ANTES DE CONTINUAR
                    $cantidad_almacen = $this->cantidadStockEmpresa($sucursal_id, $item['servicio_id']);

                    // dd($cantidad_almacen, $sucursal_id, $item['servicio_id']);

                    if($cantidad_almacen->estado){
                        if($item['cantidad'] > $cantidad_almacen->data['cantidad']){
                            DB::rollBack();
                            $data = Respuesta::error(null, 'Cantidad Solicitada '.$item['cantidad'].', cantidad en almacen '.$cantidad_almacen['cantidad'].' del producto '.$servicio->descripcion);
                            return $data;
                        }
                    }else{
                        $data = $cantidad_almacen;
                        DB::rollBack();
                        return $data;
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


                    //MODIFICAMOS EN LA TABLA DE PRODUCTOS
                    if($servicio->numero_serie != null){
                        $servicio->estado_producto = 'VENDIDO';
                        $servicio->garantia_venta  = $item['garantia'];
                        $servicio->save();
                    }

                    array_push($idDetalles, $detalle->id);
                }

                // ================================== Si todo ha pasado correctamente, hacer commit ==================================
                DB::commit();

                $sucursalEmpresa                     = $sucursal_objeto->codigo_sucursal;

                $numeroFacturaRecibo = $this->numeroRecibo($sucursal_objeto->id, $punto_venta_objeto->id);
                $numeroFacturaRecibo = ($numeroFacturaRecibo == null? 1 : ($numeroFacturaRecibo+1));

                // VERIFICAMOS SI EXISTE LOS DATOS SUFICINTES APRA EL MANDAO DEL CORREO
                $cliente        = Cliente::find($cliente_id);

                // dd($cliente, $cliente_id);

                // ESTO ES PARA LA FACTURA LA CREACION
                $facturaVerdad                          = new Factura();
                $facturaVerdad->usuario_creador_id      = Auth::user()->id;
                $facturaVerdad->cliente_id              = $cliente->id;
                $facturaVerdad->usuario_vendedor_id     = $usuario_vendedor_id;
                $facturaVerdad->sucursal_id             = $sucursal_objeto->id;
                $facturaVerdad->punto_venta_id          = $punto_venta_objeto->id;
                $facturaVerdad->fecha                   = date('Y-m-d H:i:s');
                $facturaVerdad->numero_recibo           = $numeroFacturaRecibo;
                $facturaVerdad->facturado               = "No";
                $facturaVerdad->total                   = $monto_total;
                $facturaVerdad->monto_total_subjeto_iva = $monto_total;
                $facturaVerdad->descuento_adicional     = $descuento_adicional;
                $facturaVerdad->estado_pago             = (($precio1 + $precio2) == $monto_total)? 'PAGADO' : 'DEUDA';
                $facturaVerdad->descripcion             = $descripcion;
                $facturaVerdad->save();

                // AHORA AREMOS PARA LOS DETALLES
                Detalle::whereIn('id', $idDetalles)
                        ->update([
                            'estado'     => 'Finalizado',
                            'factura_id' => $facturaVerdad->id
                        ]);

                if($precio1 > 0){
                    // BUSCAMOS ELTIPO DE PAGO
                    $qrBanco = QrBanco::find($tipo_pago_pagado);

                    // PARA LA TABLA PAGOS
                    $pago                     = new Pago();
                    $pago->usuario_creador_id = $usuario->id;
                    $pago->factura_id         = $facturaVerdad->id;
                    $pago->monto              = $precio1;
                    $pago->punto_venta_id     = $punto_venta_objeto->id;
                    $pago->cambio             = $cambio_pagado;
                    $pago->fecha              = $facturaVerdad->fecha;
                    $pago->descripcion        = 'VENTA';
                    $pago->tipo_pago          = $qrBanco->estado;
                    $pago->qr_banco_id        = $qrBanco->id;
                    $pago->estado             = 'INGRESO';
                    $pago->apertura_caja      = 'No';
                    $pago->caja_id = $cajaAbierta->id;
                    $pago->save();
                }

                // PREGUNTAMOS SI ENVIO EN OTRO PAGO

                if(!is_null($tipo_pago_pagado_recibo_2) && $monto_pagado_recibo_2 > 0){
                    $qrBanco2                  = QrBanco::find($tipo_pago_pagado_recibo_2);
                    $pago2                     = new Pago();
                    $pago2->usuario_creador_id = $usuario->id;
                    $pago2->factura_id         = $facturaVerdad->id;
                    $pago2->monto              = $precio2;
                    $pago2->punto_venta_id     = $punto_venta_objeto->id;
                    $pago2->cambio             = $cambio_pagado_recibo_2;
                    $pago2->fecha              = $facturaVerdad->fecha;
                    $pago2->descripcion        = 'VENTA';
                    $pago2->tipo_pago          = $qrBanco2->estado;
                    $pago2->qr_banco_id        = $qrBanco2->id;
                    $pago2->estado             = 'INGRESO';
                    $pago2->apertura_caja      = 'No';
                    $pago2->caja_id            = $cajaAbierta->id;
                    $pago2->save();
                }

                // ACTUALIZAMOS LA COTIZACION SI ES QUE VIENE DE UNA
                if($es_cotizacion){
                    $cotizacion = Cotizacion::find($es_cotizacion);
                    $cotizacion->factura_id = $facturaVerdad->id;
                    $cotizacion->save();
                }

                $data = Respuesta::success([
                    'url_pdf' => url('factura/imprimeRecibo/'.$facturaVerdad->id),
                    'numero' => $facturaVerdad->id
                ], 'Se registro con exito el recibo!');
            } catch (\Exception $e) {
                $data = Respuesta::error(null, $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
            }
        }else{
            $data = Respuesta::error(null, "No existe");
        }

        return $data;
    }

    private function emitirCotizacion(Request $request){
        $usuario = Auth::user();

        $numero = Cotizacion::max('numero_cotizacion') + 1;

        $punto_venta_objeto  = $usuario->punto_venta;
        $sucursal_id = $punto_venta_objeto->sucursal_id;

        $carrito = collect($request->carrito)->map(function ($item) {
                        $producto = Producto::with('subCategoria.categoria')->where('id', $item['servicio_id'])->first();

                        $adiciones = array(
                            'producto' => (object)[
                                'nombre' => $producto->nombre,
                                'numero_serie' => $producto->numero_serie ?? '',
                                'garantia_venta' => $producto->garantia ?? ''
                            ],
                            'nombre_producto' => $producto->nombre,
                            'sub_categoria' => $producto->subCategoria->nombre,
                            'sub_categoria_id' => $producto->subCategoria->id,
                            'categoria' => $producto->subCategoria->categoria->nombre,
                            'categoria_id' => $producto->subCategoria->categoria->id,
                        );
                        $final = $item + $adiciones;
                        return (object)$final;
                    });

        $cotizacion = new Cotizacion();
        $cotizacion->usuario_creador_id = $usuario->id;
        $cotizacion->sucursal_id = $sucursal_id;
        $cotizacion->numero_cotizacion  = $numero;
        $cotizacion->cliente            = $request->cliente_id;
        $cotizacion->fecha              = now();
        $cotizacion->sub_total          = $request->monto_total;
        $cotizacion->descuento          = $request->descuento_adicional;
        $cotizacion->total              = $request->monto_total;
        $cotizacion->cotizacion         = json_encode([
            'carrito' => $carrito,
            'accesorios' => $request->carritoAccesorio,
            'descripcion' => $request->descripcion,
            'vendedor' => $request->vendedor
        ]);
        $cotizacion->save();

        DB::commit();

        return Respuesta::success([
            'url_pdf' => url('cotizacion/imprimir/'.$cotizacion->id)
        ], 'Cotización generada');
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
                            'facturas.estado_pago',
                            'clientes.cedula',
                            'clientes.nombres',
                            'clientes.ap_paterno',
                            'clientes.ap_materno',
                            )
                            ->join('clientes', 'clientes.id', '=', 'facturas.cliente_id')
                            ->where('facturas.facturado', 'No')
                            // ->where('facturas.sucursal_id', $sucursal_id)
                            // ->where('facturas.punto_venta_id', $punto_venta_id)
                            // ->whereNull('facturas.codigo_descripcion')
                            // ->whereNotNull('facturas.numero_factura')
                            // ->whereNull('facturas.numero_recibo')
                            ;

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

            // if(!is_null($request->input('buscar_cliente_id'))){
            //     $cliente_id = $request->input('buscar_cliente_id');
            //     $query->where('clientes.id', $cliente_id);
            // }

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

            // $servicios           = ProductoImportacion::all();

            $servicios = ProductoImportacion::select('producto_importaciones.id', 'producto_importaciones.nombre', 'producto_importaciones.precio')
                            ->join('movimiento_importaciones', 'movimiento_importaciones.producto_importacion_id', '=', 'producto_importaciones.id')
                            ->selectRaw('SUM(movimiento_importaciones.ingreso) - SUM(movimiento_importaciones.salida) as stock')
                            ->where('movimiento_importaciones.sucursal_id', $sucursal_id)
                            ->groupBy('producto_importaciones.id', 'producto_importaciones.nombre')
                            ->get();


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

            $carroVentas                        = $request->input('carrito');
            $cliente_id                         = $request->input('cliente_id');
            $facturacion_datos_tipo_metodo_pago = $request->input('facturacion_datos_tipo_metodo_pago');
            $facturacion_datos_tipo_moneda      = $request->input('facturacion_datos_tipo_moneda');
            $tipo_documento                     = $request->input('tipo_documento');
            $nit_factura                        = $request->input('nit_factura');
            $razon_factura                      = $request->input('razon_factura');
            $tipo_facturacion                   = $request->input('tipo_facturacion');
            $numero_factura_cafc                = $request->input('numero_factura_cafc');
            $execpcion                          = $request->input('execpcion');
            $complemento                        = $request->input('complemento');
            $descuento_adicional                = $request->input('descuento_adicional');
            $monto_total                        = (float)$request->input('monto_total');
            $uso_cafc                           = $request->input('uso_cafc');
            $numero_tarjeta                     = $request->input('numero_tarjeta');
            $monto_gift_card                    = (float)$request->input('monto_gift_card');
            $numeroEnmascarado                  = ($numero_tarjeta != null)? substr($numero_tarjeta, 0, 4) . str_repeat('0', strlen($numero_tarjeta) - 8) . substr($numero_tarjeta, -4) : null;
            $leyenda                            = $leyendas[array_rand($leyendas)];
            $cufd_offLine                       = $request->input('cufd_offLine');
            $fecha_emision_offLine              = $request->input('fecha_emision_offLine');
            $hora_emision_offLine               = $request->input('hora_emision_offLine');
            $tipo_pago_pagado                   = $request->input('tipo_pago_pagado');
            $realizo_pago                       = $request->input('realizo_pago');
            $monto_total_pagado                 = (float)$request->input('monto_total_pagado');
            $monto_pagado                       = (float)$request->input('monto_pagado');
            $cambio_pagado                      = (float)$request->input('cambio_pagado');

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
            DB::beginTransaction();

            // ----------------- AGREGAMOS EN L ATABLA DETALLES -----------------
            foreach($carroVentas as $key => $item){
                // dd($item);


                $servicio = ProductoImportacion::find($item['servicio_id']);

                if($servicio->unidad_medida_id === (int)config('siat.metro_cuadrado')){
                    $cantidadPiezas = ($servicio->cantidad_por_caja * $item['cantidad_cajas']) + $item['cantidad_piezas'];
                    $cantCaja  = $item['cantidad_cajas'];
                    $cantPieza = $item['cantidad_piezas'];
                }else{
                    $cantidadPiezas = $item['cantidad'];
                    $cantCaja       = null;
                    $cantPieza      = null;
                }

                $detalle                        = new Detalle();
                $detalle->usuario_creador_id    = $usuario->id;
                $detalle->sucursal_id           = $sucursal_id;
                $detalle->punto_venta_id        = $punto_venta_id;
                $detalle->cliente_id            = $cliente_id;
                $detalle->producto_id           = $item['servicio_id'];
                $detalle->descripcion_adicional = $item['descripcion_adicional'];
                $detalle->numero_serie          = $item['numero_serie'];
                $detalle->numero_imei           = $item['numero_imei'];
                $detalle->precio                = $item['precio'];
                $detalle->cantidad              = $cantidadPiezas;
                $detalle->total                 = $item['total'];
                $detalle->descuento             = $item['descuento'];
                $detalle->importe               = $item['subTotal'];
                $detalle->fecha                 = date('Y-m-d H:i:s');
                $detalle->estado                = 'Parapagar';
                $detalle->save();

                //VERIFICAMOS QUE EXISTA EN ALMACEN ANTES DE CONTINUAR
                $cantidad_almacen = $this->cantidadStockEmpresaImprotado($sucursal_id, $item['servicio_id']);

                // dd($cantidad_almacen, $sucursal_id, $item['servicio_id']);

                if($cantidad_almacen->estado){
                    // if((float)$item['cantidad'] > (float)$cantidad_almacen->data['cantidad']){
                    if((float)$cantidadPiezas > (float)$cantidad_almacen->data['cantidad']){

                        // $servicio = Producto::find($item['servicio_id']);

                        if($servicio->unidad_medida_id === (int)config('siat.metro_cuadrado')){
                            $cantidadAlmacenM2 = (float) $cantidad_almacen->data['cantidad'] * (float)$servicio->equivalente_unidad;
                        }else{
                            $cantidadAlmacenM2 = $cantidad_almacen->data['cantidad'];
                        }

                        DB::rollBack();
                        $data['estado'] = 'error';
                        // $data['text']   = 'Cantidad Solicitada '.$item['cantidad'].', cantidad en almacen '.$cantidad_almacen->data['cantidad'].' del producto '.$servicio->descripcion;
                        $data['text']   = 'Cantidad Solicitada '.$item['cantidad'].', cantidad en almacen '.$cantidadAlmacenM2.' del producto '.$servicio->descripcion;
                        return $data;
                    }
                }else{
                    $data = $cantidad_almacen;
                    DB::rollBack();
                    return $data;
                }

                //AQUI LO MOVEREMOS LOS DETALLES PARA NO HACER OTRO FOR ABAJO
                $movimiento                          = new MovimientoImportacion();
                $movimiento->usuario_creador_id      = $usuario->id;
                $movimiento->sucursal_id             = $sucursal_objeto->id;
                $movimiento->producto_importacion_id = $servicio->id;
                $movimiento->detalle_id              = $detalle->id;
                $movimiento->salida                  = $detalle->cantidad;
                $movimiento->ingreso                 = 0;
                $movimiento->fecha                   = date('Y-m-d H:i:s');
                $movimiento->descripcion             = "VENTA";
                $movimiento->save();

                array_push($idDetalles, $detalle->id);

                // ARMAMOS EL CONTENIDO DEL DETALLE
                // dd($servicio, $servicio->siatDependeActividad);
                $contenidoDetalleFcv['actividadEconomica'] = $servicio->siatDependeActividad->codigo_caeb;
                $contenidoDetalleFcv['codigoProductoSin']  = $servicio->siatProductoServicio->codigo_producto;
                $contenidoDetalleFcv['codigoProducto']     = $servicio->id;
                $contenidoDetalleFcv['descripcion']        = $servicio->nombre." ".$item['descripcion_adicional'];
                $contenidoDetalleFcv['cantidad']           = $item['cantidad'];
                $contenidoDetalleFcv['unidadMedida']       = $servicio->unidadMedida->codigo_clasificador;
                $contenidoDetalleFcv['precioUnitario']     = $item['precio'];
                $contenidoDetalleFcv['montoDescuento']     = $item['descuento'];
                $contenidoDetalleFcv['subTotal']           = $item['subTotal'];
                $contenidoDetalleFcv['numeroSerie']        = $item['numero_serie'];
                $contenidoDetalleFcv['numeroImei']         = $item['numero_imei'];

                $DetalleFcv['detalle'] = $contenidoDetalleFcv;

                array_push($contenidoFacturaFcv, $DetalleFcv);

            }

            // ================================== Si todo ha pasado correctamente, hacer commit ==================================
            DB::commit();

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

                // $data['estado']     = 'OFFLINE';
            }

            $archivo = "assets/docs/facturaxml_$nombreArchivo.xml";
            $archivoZip = "assets/docs/facturaxml_$nombreArchivo.xml.zip";

            // Verifica si el archivo existe antes de intentar eliminarlo
            if (file_exists($archivo))
                unlink($archivo);

            if(file_exists($archivoZip))
                unlink($archivoZip);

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

    public function anularRecibo(Request $request){
        if($request->ajax()){

            // dd($request->all());
            $usuario    = Auth::user();
            $factura_id = $request->input('venta');
            $motivo     = $request->input('motivo');

            $factura                        = Factura::find($factura_id);
            $factura->usuario_eliminador_id = $usuario->id;
            $factura->estado                = 'Anulado';
            $factura->motivo_anulacion      = $motivo;
            $factura->save();

            $detalles = Detalle::where('factura_id', $factura_id)->get();

            foreach ($detalles as $key => $detalle) {

                // SACAMOS EL PRODUCTO
                $producto = $detalle->producto;

                if(!is_null($producto->numero_serie)){
                    $producto->estado_producto = 'DISPONIBLE';
                    $producto->save();
                }

                // ELIMINAMOS CADA MOVIMIENTO DEL PRODUCTO
                Movimiento::where('detalle_id', $detalle->id)->delete();
            }

            // ELIMINAMOS LOS DETALLES DE LA FACTURA
            Detalle::where('factura_id', $factura->id)->delete();

            // ELIMINAMOS LOS PAGOS DE LA FACTURA
            Pago::where('factura_id', $factura->id)->delete();

            $data = Respuesta::success(null,"Se elimino con exito el registro.");

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;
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

    public function modalCambioProducto(Request $request){

        if($request){

            $factura_id = $request->input('factura');

            $factura = Factura::find($factura_id);
            $detalles = $factura->detalles;

            $valores = [
                'formulario' => view('factura.modalCambioProducto')->with(compact('factura', 'detalles'))->render()
            ];

            $data = Respuesta::success($valores, "Se proceso con exito.");

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;

    }

    public function recuperarProductoSerie(Request $request){

        if($request->ajax()){

            $detalle_id = $request->input('detalleId');

            $detalle = Detalle::find($detalle_id);

            $usuario    = Auth::user();
            $puntoVenta = $usuario->puntoVenta;
            $sucursal   = $puntoVenta->sucursal;

            $productos = Producto::select(
                'productos.id',
                'productos.nombre',
                'productos.precio_venta',
                'productos.numero_serie',
                'productos.garantia'
            )
                ->join('movimientos', 'movimientos.producto_id', '=', 'productos.id')
                ->selectRaw('SUM(movimientos.ingreso) - SUM(movimientos.salida) AS stock')

                // Excluir productos según su estado
                ->whereNotIn('productos.estado_producto', [
                    'VENDIDO',
                    'EN SOPORTE',
                    'DE BAJA'
                ])

                // Solo productos con número de serie
                ->whereNotNull('productos.numero_serie')
                ->where('productos.numero_serie', '!=', '')

                // Solo productos de la sucursal
                ->where('movimientos.sucursal_id', $sucursal->id)

                // Excluir el producto que se está cambiando
                ->where('productos.id', '!=', $detalle->producto_id)

                // Excluir movimientos eliminados
                ->whereNull('movimientos.deleted_at')

                // Agrupar por producto
                ->groupBy(
                    'productos.id',
                    'productos.nombre',
                    'productos.precio_venta',
                    'productos.numero_serie',
                    'productos.garantia'
                )

                // Solo productos con stock mayor a cero
                ->havingRaw('SUM(movimientos.ingreso) - SUM(movimientos.salida) > 0')

                ->orderBy('productos.nombre')
                ->get();

            $valores = [
                'productos' => $productos
            ];

            $data = Respuesta::success($valores, "Se proceso con exito.");

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;

    }

    public function cambiarProductoSerieVenta(Request $request){

        if($request->ajax()){

            // dd($request->all());
            $detalle_id         = $request->input('detalle_id');
            $producto_cambio_id = $request->input('producto_id');

            $detalle                  = Detalle::find($detalle_id);
            $producto_antiguo_vendido = $detalle->producto;
            $producto_a_vender        = Producto::find($producto_cambio_id);
            $usuario                  = Auth::user();

            // PRIMERO HACEMOS EL REINGRESO DEL SERIE DE LA VENTA
            $movimiento                     = new Movimiento();
            $movimiento->usuario_creador_id = $usuario->id;
            $movimiento->producto_id        = $producto_antiguo_vendido->id;
            $movimiento->sucursal_id        = $detalle->sucursal_id;
            $movimiento->ingreso            = 1;
            $movimiento->salida             = 0;
            $movimiento->fecha              = date('Y-m-d H:i:s');
            $movimiento->descripcion        = "INGRESO POR INTERCAMBIO, POR EL PRODUCTO NRO SERIE: ". $producto_a_vender->numero_serie;
            $movimiento->save();

            $producto_antiguo_vendido->estado_producto = 'DISPONIBLE';
            $producto_antiguo_vendido->save();


            // AHORA HACEMOS EL CAMBIO CON LE NUEVO PRODUCTO
            $movimiento                     = new Movimiento();
            $movimiento->usuario_creador_id = $usuario->id;
            $movimiento->producto_id        = $producto_a_vender->id;
            $movimiento->sucursal_id        = $detalle->sucursal_id;
            $movimiento->ingreso            = 0;
            $movimiento->salida             = 1;
            $movimiento->detalle_id         = $detalle->id;
            $movimiento->fecha              = date('Y-m-d H:i:s');
            $movimiento->descripcion        = "VENTA POR INTERCAMBIO, POR EL PRODUCTO NRO SERIE: " . $producto_antiguo_vendido->numero_serie;
            $movimiento->save();

            // MODIFICAMOS EL NUEVO PRODUCTO VENDIDO
            $producto_a_vender->estado_producto = 'VENDIDO';
            $producto_a_vender->garantia_venta = $producto_antiguo_vendido->garantia_venta;
            $producto_a_vender->save();

            // MODIFICAMOS EL PRODUCTO DISPONIBLE POR QUE SU GARANTIA VUELVE A CERO
            $producto_antiguo_vendido->garantia_venta = null;
            $producto_antiguo_vendido->save();

            // AHROA MODIFICAMOS EL DETALLE
            $detalle->producto_id     = $producto_a_vender->id;
            $detalle->nombre_producto = $producto_a_vender->nombre;
            $detalle->numero_serie    = $producto_a_vender->numero_serie;
            $detalle->save();

            // MODIFICAMOS EL MOVIMIENTO
            $movimiento = Movimiento::where('detalle_id', $detalle_id)
                                    ->where('producto_id', $producto_antiguo_vendido->id)
                                    ->first();

            $movimiento->detalle_id = null;
            $movimiento->save();

            $data = Respuesta::success(null, "Se proceso con exito.");

        }else{
            $data = Respuesta::error(null, "No existe");
        }
        return $data;

    }


    // ********************* FUNCIONES PRIVADAS **************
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

    protected function cantidadStockEmpresaImprotado($sucursal_id, $id_servicio){
        $movimientoModelo = new MovimientoImportacion();
        $stock = $movimientoModelo->cantidaDisponile($sucursal_id, $id_servicio);

        // dd($stock);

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
