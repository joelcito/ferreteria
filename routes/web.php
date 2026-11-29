<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\NitController;
use App\Http\Controllers\RolController;
use App\Http\Controllers\CajaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\FacturaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QrBancoController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\GarantiaController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\SucursalController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\CotizacionController;
use App\Http\Controllers\PuntoVentaController;
use App\Http\Controllers\SubCategoriaController;
use App\Http\Controllers\TransferenciaController;
use App\Http\Controllers\UrlApiServicioController;
use App\Http\Controllers\SiatSincronizacionController;
use App\Http\Controllers\ProductoImportacionController;

Route::get('/', function () {
    // return view('welcome');
    // return redirect('home');
    return redirect('factura/formulario');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/home', [HomeController::class, 'index'])->middleware(['auth', 'verified'])->name('home');
    Route::prefix('/home')->group(function () {
        Route::post('/ajaxMejorVendedor', [HomeController::class, 'ajaxMejorVendedor'])->name('home.ajaxMejorVendedor');
        Route::post('/ajaxProductoMasVendido', [HomeController::class, 'ajaxProductoMasVendido'])->name('home.ajaxProductoMasVendido');
    });

    Route::middleware(['rol:1,6'])->group(function () { //ADMIN, COLABORADOR
        // ROL
        Route::prefix('/rol')->group(function () {
            Route::get('/listado', [RolController::class, 'listado'])->name('rol.listado');
            Route::post('/ajaxListado', [RolController::class, 'ajaxListado'])->name('rol.ajaxListado');
            Route::post('/guardarRol', [RolController::class, 'guardarRol'])->name('rol.guardarRol');
            Route::post('/eliminarRol', [RolController::class, 'eliminarRol'])->name('rol.eliminarRol');
        });
        // QR
        Route::prefix('/qr')->group(function () {
            Route::get('/listado', [QrBancoController::class, 'listado'])->name('qr.listado');
            Route::post('/ajaxListado', [QrBancoController::class, 'ajaxListado'])->name('qr.ajaxListado');
            Route::post('/guardarQr', [QrBancoController::class, 'guardarQr'])->name('qr.guardarQr');
            Route::post('/eliminarQr', [QrBancoController::class, 'eliminarQr'])->name('qr.eliminarQr');
        });
        // PROVEEDOR
        Route::prefix('/proveedor')->group(function () {
            Route::get('/listado', [ProveedorController::class, 'listado'])->name('proveedor.listado');
            Route::post('/ajaxListado', [ProveedorController::class, 'ajaxListado'])->name('proveedor.ajaxListado');
            Route::post('/guardarProveedor', [ProveedorController::class, 'guardarProveedor'])->name('proveedor.guardarProveedor');
            Route::post('/eliminarProveedor', [ProveedorController::class, 'eliminarProveedor'])->name('proveedor.eliminarProveedor');
        });
        //USUARIO
        Route::prefix('/usuario')->group(function () {
            Route::get('/listado', [UserController::class, 'listado'])->name('usuario.listado');
            Route::post('/ajaxListado', [UserController::class, 'ajaxListado'])->name('usuario.ajaxListado');
            Route::post('/guardarUsuario', [UserController::class, 'guardarUsuario'])->name('usuario.guardarUsuario');
            Route::post('/eliminarUsuario', [UserController::class, 'eliminarUsuario'])->name('usuario.eliminarUsuario');
            Route::post('/reset-password', [UserController::class, 'resetPassword'])->name('usuario.resetPassword');
            Route::post('/buscarPuntoVentas', [UserController::class, 'buscarPuntoVentas'])->name('usuario.buscarPuntoVentas');
            Route::post('/otorgarNitVenta', [UserController::class, 'otorgarNitVenta'])->name('usuario.otorgarNitVenta');
            Route::post('/guardarAsignacionNit', [UserController::class, 'guardarAsignacionNit'])->name('usuario.guardarAsignacionNit');
        });
        // NIT
        Route::prefix('/nit')->group(function () {
            Route::get('/listado', [NitController::class, 'listado'])->name('nit.listado');
            Route::post('/ajaxListado', [NitController::class, 'ajaxListado'])->name('nit.ajaxListado');
            Route::post('/guardarNit', [NitController::class, 'guardarNit'])->name('nit.guardarNit');
            Route::post('/eliminarNit', [NitController::class, 'eliminarNit'])->name('nit.eliminarNit');
            Route::get('/listadoSucursales/{id}', [NitController::class, 'listadoSucursales'])->name('nit.listadoSucursales');
            Route::post('/ajaxListadoSucursales', [NitController::class, 'ajaxListadoSucursales'])->name('nit.ajaxListadoSucursales');
            Route::post('/guardarSucursal', [NitController::class, 'guardarSucursal'])->name('nit.guardarSucursal');
            Route::post('/eliminarSucursal', [NitController::class, 'eliminarSucursal'])->name('nit.eliminarSucursal');
            Route::post('/ajaxListadoProductoServicio', [NitController::class, 'ajaxListadoProductoServicio'])->name('nit.ajaxListadoProductoServicio');
            Route::post('/ajaxListadoActividadEconomica', [NitController::class, 'ajaxListadoActividadEconomica'])->name('nit.ajaxListadoActividadEconomica');
        });
        // SUCURSALES
        Route::prefix('/sucursal')->group(function () {
            Route::get('/listado', [SucursalController::class, 'listado'])->name('sucursal.listado');
            Route::post('/ajaxListado', [SucursalController::class, 'ajaxListado'])->name('sucursal.ajaxListado');
            Route::post('/guardarSucursal', [SucursalController::class, 'guardarSucursal'])->name('sucursal.guardarSucursal');
            Route::post('/eliminarSucursal', [SucursalController::class, 'eliminarSucursal'])->name('sucursal.eliminarSucursal');

            Route::post('/ajaxListadoPuntoVenta', [SucursalController::class, 'ajaxListadoPuntoVenta'])->name('sucursal.ajaxListadoPuntoVenta');
            Route::post('/crearCuis', [SucursalController::class, 'crearCuis'])->name('sucursal.crearCuis');
            Route::post('/ajaxListadoActiviadesEconomicas', [SucursalController::class, 'ajaxListadoActiviadesEconomicas'])->name('sucursal.ajaxListadoActiviadesEconomicas');
            Route::post('/sincronizarActividades', [SucursalController::class, 'sincronizarActividades'])->name('sucursal.sincronizarActividades');
            Route::post('/ajaxListadoSiatProductosServicios', [SucursalController::class, 'ajaxListadoSiatProductosServicios'])->name('sucursal.ajaxListadoSiatProductosServicios');
            Route::post('/sincronizarSiatProductoServicios', [SucursalController::class, 'sincronizarSiatProductoServicios'])->name('sucursal.sincronizarSiatProductoServicios');
            Route::post('/sincronizarPuntosVentas', [SucursalController::class, 'sincronizarPuntosVentas'])->name('sucursal.sincronizarPuntosVentas');
            Route::post('/guardaPuntoVenta', [SucursalController::class, 'guardaPuntoVenta'])->name('sucursal.guardaPuntoVenta');
            Route::post('/sacarSucursales', [SucursalController::class, 'sacarSucursales'])->name('sucursal.sacarSucursales');
            Route::post('/sacarPuntoVentas', [SucursalController::class, 'sacarPuntoVentas'])->name('sucursal.sacarPuntoVentas');
        });
        // PUNTO VENTA
        Route::prefix('/puntoVenta')->group(function () {
            Route::get('/listado', [PuntoVentaController::class, 'listado'])->name('puntoVenta.listado');
            Route::post('/ajaxListado', [PuntoVentaController::class, 'ajaxListado'])->name('puntoVenta.ajaxListado');
            Route::post('/guardarPuntoVenta', [PuntoVentaController::class, 'guardarPuntoVenta'])->name('puntoVenta.guardarPuntoVenta');
            Route::post('/eliminarPuntoVenta', [PuntoVentaController::class, 'eliminarPuntoVenta'])->name('puntoVenta.eliminarPuntoVenta');
        });
        // CATEGORIA
        Route::prefix('/categoria')->group(function () {
            Route::get('/listado', [CategoriaController::class, 'listado'])->name('categoria.listado');
            Route::post('/ajaxListado', [CategoriaController::class, 'ajaxListado'])->name('categoria.ajaxListado');
            Route::post('/guardarCategoria', [CategoriaController::class, 'guardarCategoria'])->name('categoria.guardarCategoria');
            Route::post('/eliminarCategoria', [CategoriaController::class, 'eliminarCategoria'])->name('categoria.eliminarCategoria');
        });
        // SUB CATEGORIA
        Route::prefix('/subCategoria')->group(function () {
            Route::get('/listado', [SubCategoriaController::class, 'listado'])->name('subCategoria.listado');
            Route::post('/ajaxListado', [SubCategoriaController::class, 'ajaxListado'])->name('subCategoria.ajaxListado');
            Route::post('/guardarSubCategoria', [SubCategoriaController::class, 'guardarSubCategoria'])->name('subCategoria.guardarSubCategoria');
            Route::post('/eliminarSubCategoria', [SubCategoriaController::class, 'eliminarSubCategoria'])->name('subCategoria.eliminarSubCategoria');
        });
        // URL API SERVICIO
        Route::prefix('/urlApiServicio')->group(function () {
            Route::get('/listado', [UrlApiServicioController::class, 'listado'])->name('urlApiServicio.listado');
            Route::post('/ajaxListado', [UrlApiServicioController::class, 'ajaxListado'])->name('urlApiServicio.ajaxListado');
            Route::post('/guardarUrlApiServicio', [UrlApiServicioController::class, 'guardarUrlApiServicio'])->name('urlApiServicio.guardarUrlApiServicio');
            Route::post('/eliminarUrlApiServicio', [UrlApiServicioController::class, 'eliminarUrlApiServicio'])->name('urlApiServicio.eliminarUrlApiServicio');
        });
        // TRANSFERENCIAS
        Route::prefix('/transferencia')->group(function () {
            Route::get('/listado', [TransferenciaController::class, 'listado'])->name('transferencia.listado');
            Route::post('/ajaxListado', [TransferenciaController::class, 'ajaxListado'])->name('transferencia.ajaxListado');
            Route::post('/guardarTransferencia', [TransferenciaController::class, 'guardarTransferencia'])->name('transferencia.guardarTransferencia');
            Route::post('/ajaxBuscaProducto', [TransferenciaController::class, 'ajaxBuscaProducto'])->name('transferencia.ajaxBuscaProducto');
            Route::post('/ajaxObtenerProducto', [TransferenciaController::class, 'ajaxObtenerProducto'])->name('transferencia.ajaxObtenerProducto');
            Route::post('/guardarRecepcion', [TransferenciaController::class, 'guardarRecepcion'])->name('transferencia.guardarRecepcion');
            Route::get('/imprimir/{id}', [TransferenciaController::class, 'imprimir'])->name('transferencia.imprimir');

            Route::post('/descargarFormatoTransferenciaExcel', [TransferenciaController::class, 'descargarFormatoTransferenciaExcel'])->name('transferencia.descargarFormatoTransferenciaExcel');
            Route::post('/importarTransferenciaExcel', [TransferenciaController::class, 'importarTransferenciaExcel'])->name('transferencia.importarTransferenciaExcel');
        });
        // SINCRONIZACION
        Route::prefix('/sincronizacion')->group(function () {
            Route::get('/listado', [SiatSincronizacionController::class, 'listado'])->name('sincronizacion.listado');
            Route::post('/ajaxListadoTipoDocumentoSector', [SiatSincronizacionController::class, 'ajaxListadoTipoDocumentoSector']);
            Route::post('/sincronizarTipoDocumentoSector', [SiatSincronizacionController::class, 'sincronizarTipoDocumentoSector']);
            Route::post('/ajaxListadoTipoPuntoVenta', [SiatSincronizacionController::class, 'ajaxListadoTipoPuntoVenta']);
            Route::post('/sincronizarParametricaTipoPuntoVenta', [SiatSincronizacionController::class, 'sincronizarParametricaTipoPuntoVenta']);
            Route::post('/ajaxListadoUnidadMedida', [SiatSincronizacionController::class, 'ajaxListadoUnidadMedida']);
            Route::post('/sincronizarUnidadMedida', [SiatSincronizacionController::class, 'sincronizarUnidadMedida']);
            Route::post('/ajaxListadoTipoDocumentoIdentidad', [SiatSincronizacionController::class, 'ajaxListadoTipoDocumentoIdentidad']);
            Route::post('/sincronizarTipoDocumentoIdentidad', [SiatSincronizacionController::class, 'sincronizarTipoDocumentoIdentidad']);
            Route::post('/ajaxListadoMetodoPago', [SiatSincronizacionController::class, 'ajaxListadoMetodoPago']);
            Route::post('/sincronizarMetodoPago', [SiatSincronizacionController::class, 'sincronizarMetodoPago']);
            Route::post('/ajaxListadoTipoMoneda', [SiatSincronizacionController::class, 'ajaxListadoTipoMoneda']);
            Route::post('/sincronizarTipoMoneda', [SiatSincronizacionController::class, 'sincronizarTipoMoneda']);
            Route::post('/ajaxListadoMotivoAnulacion', [SiatSincronizacionController::class, 'ajaxListadoMotivoAnulacion']);
            Route::post('/sincronizarMotivoAnulacion', [SiatSincronizacionController::class, 'sincronizarMotivoAnulacion']);
            Route::post('/ajaxListadoEventoSignificativo', [SiatSincronizacionController::class, 'ajaxListadoEventoSignificativo']);
            Route::post('/sincronizarEventoSignificativo', [SiatSincronizacionController::class, 'sincronizarEventoSignificativo']);
        });
    });

    Route::middleware(['rol:1,3,6'])->group(function () { //ADMIN, TECNICO, COLABORADOR
        // REPORTE
        Route::prefix('/reporte')->group(function () {
            Route::get('/listado', [ReporteController::class, 'listado'])->name('reporte.listado');
            Route::post('/generarInventario', [ReporteController::class, 'generarInventario'])->name('reporte.generarInventario');
            Route::post('/generarKardex', [ReporteController::class, 'generarKardex'])->name('reporte.generarKardex');
            Route::post('/generarExcelProductoSubidoMasivo', [ReporteController::class, 'generarExcelProductoSubidoMasivo'])->name('reporte.generarExcelProductoSubidoMasivo');
            Route::post('/generarCuentaPorCobrar', [ReporteController::class, 'generarCuentaPorCobrar'])->name('reporte.generarCuentaPorCobrar');
        });
    });

    Route::middleware(['rol:1,2,6'])->group(function () { //ADMIN, VENDEDOR, COLABORADOR
        // CLIENTE
        Route::prefix('/cliente')->group(function () {
            Route::get('/listado', [ClienteController::class, 'listado'])->name('cliente.listado');
            Route::post('/ajaxListado', [ClienteController::class, 'ajaxListado'])->name('cliente.ajaxListado');
            Route::post('/guardarCliente', [ClienteController::class, 'guardarCliente'])->name('cliente.guardarCliente');
            Route::post('/eliminarCliente', [ClienteController::class, 'eliminarCliente'])->name('cliente.eliminarCliente');
        });
        // FACTURAS
        Route::prefix('/factura')->group(function () {
            Route::get('/formulario', [FacturaController::class, 'formulario'])->name('factura.formulario');
            Route::get('/listado', [FacturaController::class, 'listado'])->name('factura.listado');
            Route::get('/listadoFactura', [FacturaController::class, 'listadoFactura'])->name('factura.listadoFactura');
            Route::post('/ajaxListadoClientesBusqueda', [FacturaController::class, 'ajaxListadoClientesBusqueda'])->name('factura.ajaxListadoClientesBusqueda');
            Route::post('/emitirRecibo', [FacturaController::class, 'emitirRecibo'])->name('factura.emitirRecibo');
            Route::post('/emitirDocumento', [FacturaController::class, 'emitirDocumento'])->name('factura.emitirDocumento');
            Route::post('/ajaxListadoFacturas', [FacturaController::class, 'ajaxListadoFacturas'])->name('factura.ajaxListadoFacturas');
            Route::post('/ajaxListadoFacturasVenta', [FacturaController::class, 'ajaxListadoFacturasVenta'])->name('factura.ajaxListadoFacturasVenta');
            Route::get('/formularioFacturacion', [FacturaController::class, 'formularioFacturacion'])->name('factura.formularioFacturacion');
            Route::post('/seleccionarNit', [FacturaController::class, 'seleccionarNit'])->name('factura.seleccionarNit');
            Route::post('/verificarNit', [FacturaController::class, 'verificarNit'])->name('factura.verificarNit');
            Route::post('/emitirFacturaCv', [FacturaController::class, 'emitirFacturaCv'])->name('factura.emitirFacturaCv');
            Route::get('/generaPdfFacturaNewCv/{factura_id}', [FacturaController::class, 'generaPdfFacturaNewCv']);
            Route::get('/imprimeRecibo/{factura_id}', [FacturaController::class, 'imprimeRecibo']);
            Route::get('/imprimeReciboSinPrecio/{factura_id}', [FacturaController::class, 'imprimeReciboSinPrecio']);
            Route::post('/anularRecibo', [FacturaController::class, 'anularRecibo'])->name('factura.anularRecibo');
            Route::post('/reportePDF', [FacturaController::class, 'reportePDF'])->name('factura.reportePDF');
            Route::post('/reporteExcel', [FacturaController::class, 'reporteExcel']);
            Route::post('/modalCambioProducto', [FacturaController::class, 'modalCambioProducto']);
            Route::post('/recuperarProductoSerie', [FacturaController::class, 'recuperarProductoSerie']);
            Route::post('/cambiarProductoSerieVenta', [FacturaController::class, 'cambiarProductoSerieVenta']);

        });
        //COTIZACION
        Route::prefix('/cotizacion')->group(function () {
            Route::get('/listado', [CotizacionController::class, 'listado'])->name('cotizacion.listado');
            Route::post('/ajaxListado', [CotizacionController::class, 'ajaxListado'])->name('cotizacion.ajaxListado');
            Route::get('/imprimir/{id}', [CotizacionController::class, 'imprimir'])->name('cotizacion.imprimir');
            Route::get('/vender/{id}', [CotizacionController::class, 'vender'])->name('cotizacion.vender');
        });
        //PAGO
        Route::prefix('/pago')->group(function () {
            Route::post('/guardarTipoIngresoSalida', [PagoController::class, 'guardarTipoIngresoSalida']);
            Route::get('/listado', [PagoController::class, 'listado'])->name('pago.listado');
            Route::post('/ajaxListado', [PagoController::class, 'ajaxListado'])->name('pago.ajaxListado');
            Route::get('/listadoDeuda', [PagoController::class, 'listadoDeuda'])->name('pago.listadoDeuda');
            Route::post('/ajaxListadoDeuda', [PagoController::class, 'ajaxListadoDeuda'])->name('pago.ajaxListadoDeuda');
            Route::post('/ajaxFormPagoDeuda', [PagoController::class, 'ajaxFormPagoDeuda'])->name('pago.ajaxFormPagoDeuda');
            Route::post('/guardarPagoDeuda', [PagoController::class, 'guardarPagoDeuda'])->name('pago.guardarPagoDeuda');
            Route::post('/guardaEdicionPago', [PagoController::class, 'guardaEdicionPago'])->name('pago.guardaEdicionPago');
            Route::post('/eliminarPago', [PagoController::class, 'eliminarPago'])->name('pago.eliminarPago');
            Route::post('/generaExcelPago', [PagoController::class, 'generaExcelPago'])->name('pago.generaExcelPago');
            Route::post('/generaPdfPago', [PagoController::class, 'generaPdfPago'])->name('pago.generaPdfPago');
        });

        // CAJA
        Route::prefix('/caja')->group(function () {
            Route::get('/listado', [CajaController::class, 'listado'])->name('caja.listado');
            Route::post('/ajaxListado', [CajaController::class, 'ajaxListado']);
            Route::post('/guardarAperturaCaja', [CajaController::class, 'guardarAperturaCaja']);
            Route::post('/guardarCerrarCaja', [CajaController::class, 'guardarCerrarCaja']);
            Route::post('/generaExcelCaja', [CajaController::class, 'generaExcelCaja']);
            Route::post('/generaPdfCaja', [CajaController::class, 'generaPdfCaja']);
            Route::post('/formularioEdicionCaja', [CajaController::class, 'formularioEdicionCaja']);
        });
    });
    Route::middleware(['rol:1,2,3,6'])->group(function () { //ADMIN, TECNICO, COLABORADOR, VENDEDOR
        // PRODUCTO
        Route::prefix('/producto')->group(function () {
            Route::get('/listado', [ProductoController::class, 'listado'])->name('producto.listado');
            Route::post('/ajaxListado', [ProductoController::class, 'ajaxListado'])->name('producto.ajaxListado');
            Route::get('/listadoSerie', [ProductoController::class, 'listadoSerie'])->name('producto.listadoSerie');
            Route::post('/ajaxListadoSerie', [ProductoController::class, 'ajaxListadoSerie'])->name('producto.ajaxListadoSerie');
            Route::post('/guardarProducto', [ProductoController::class, 'guardarProducto'])->name('producto.guardarProducto');
            Route::post('/eliminarProducto', [ProductoController::class, 'eliminarProducto'])->name('producto.eliminarProducto');
            Route::post('/darBajaProducto', [ProductoController::class, 'darBajaProducto'])->name('producto.darBajaProducto');

            Route::post('/guardarStockSucursal', [ProductoController::class, 'guardarStockSucursal'])->name('producto.guardarStockSucursal');
            Route::post('/ajaxStockSucursal', [ProductoController::class, 'ajaxStockSucursal'])->name('producto.ajaxStockSucursal');
            Route::post('/ajaxFormTransferencia', [ProductoController::class, 'ajaxFormTransferencia'])->name('producto.ajaxFormTransferencia');
            Route::post('/guardarTransferenciaSucursal', [ProductoController::class, 'guardarTransferenciaSucursal'])->name('producto.guardarTransferenciaSucursal');
            Route::post('/guardarSalidaSucursal', [ProductoController::class, 'guardarSalidaSucursal'])->name('producto.guardarSalidaSucursal');

            Route::post('/descargarFormatoImportarExcel', [ProductoController::class, 'descargarFormatoImportarExcel'])->name('producto.descargarFormatoImportarExcel');
            Route::post('/importarServiciosProductosExcel', [ProductoController::class, 'importarServiciosProductosExcel'])->name('producto.importarServiciosProductosExcel');
            Route::post('/descargarFormatoImportarSerieExcel', [ProductoController::class, 'descargarFormatoImportarSerieExcel'])->name('producto.descargarFormatoImportarSerieExcel');
            Route::post('/importarServiciosProductosSerieExcel', [ProductoController::class, 'importarServiciosProductosSerieExcel'])->name('producto.importarServiciosProductosSerieExcel');

            Route::post('/ajaxListadoAccesorios', [ProductoController::class, 'ajaxListadoAccesorios'])->name('producto.ajaxListadoAccesorios');

            Route::get('/busqueda', [ProductoController::class, 'busqueda'])->name('producto.busqueda');
            Route::post('/ajaxListadoBusqueda', [ProductoController::class, 'ajaxListadoBusqueda'])->name('producto.ajaxListadoBusqueda');
            Route::post('/verSeriesBusqueda', [ProductoController::class, 'verSeriesBusqueda'])->name('producto.verSeriesBusqueda');
            Route::post('/datosProductoLote', [ProductoController::class, 'datosProductoLote'])->name('producto.datosProductoLote');
            Route::post('/guardarProductoLote', [ProductoController::class, 'guardarProductoLote'])->name('producto.guardarProductoLote');
            Route::post('/descargarExcelProductoSerie', [ProductoController::class, 'descargarExcelProductoSerie'])->name('producto.descargarExcelProductoSerie');
        });
        // PRODUCTO IMPORTACION
        Route::prefix('/productoImportacion')->group(function () {
            Route::get('/listado/{nit_id}', [ProductoImportacionController::class, 'listado'])->name('productoImportacion.listado');
            Route::post('/ajaxListado', [ProductoImportacionController::class, 'ajaxListado'])->name('productoImportacion.ajaxListado');
            Route::post('/guardarProducto', [ProductoImportacionController::class, 'guardarProducto'])->name('productoImportacion.guardarProducto');
            Route::post('/eliminarProducto', [ProductoImportacionController::class, 'eliminarProducto'])->name('productoImportacion.eliminarProducto');

            Route::post('/guardarStockSucursal', [ProductoImportacionController::class, 'guardarStockSucursal'])->name('productoImportacion.guardarStockSucursal');
            Route::post('/ajaxStockSucursal', [ProductoImportacionController::class, 'ajaxStockSucursal'])->name('productoImportacion.ajaxStockSucursal');
            Route::post('/ajaxFormTransferencia', [ProductoImportacionController::class, 'ajaxFormTransferencia'])->name('productoImportacion.ajaxFormTransferencia');
            Route::post('/guardarTransferenciaSucursal', [ProductoImportacionController::class, 'guardarTransferenciaSucursal'])->name('productoImportacion.guardarTransferenciaSucursal');
            Route::post('/guardarSalidaSucursal', [ProductoImportacionController::class, 'guardarSalidaSucursal'])->name('productoImportacion.guardarSalidaSucursal');
            Route::post('/sacarActividadesEconomicasProductoServicio', [ProductoImportacionController::class, 'sacarActividadesEconomicasProductoServicio'])->name('productoImportacion.sacarActividadesEconomicasProductoServicio');
        });
    });
    Route::middleware(['rol:1,2,3,6'])->group(function () { //ADMIN, VENDEDOR, TECNICO, COLABORADOR
        // GARANTIA
        Route::prefix('/garantia')->group(function () {
            Route::get('/listado', [GarantiaController::class, 'listado'])->name('garantia.listado');
            Route::post('/ajaxListado', [GarantiaController::class, 'ajaxListado'])->name('garantia.ajaxListado');
            Route::post('/guardarGarantia', [GarantiaController::class, 'guardarGarantia'])->name('garantia.guardarGarantia');
            Route::post('/eliminarGarantia', [GarantiaController::class, 'eliminarGarantia'])->name('garantia.eliminarGarantia');
            Route::post('/ajaxBuscaProducto', [GarantiaController::class, 'ajaxBuscaProducto'])->name('garantia.ajaxBuscaProducto');
            Route::post('/ajaxObtenerDatosProducto', [GarantiaController::class, 'ajaxObtenerDatosProducto'])->name('garantia.ajaxObtenerDatosProducto');
            Route::get('/reporteIndividual/{id}', [GarantiaController::class, 'reporteIndividual'])->name('garantia.reporteIndividual');
            Route::post('/reporteGeneral', [GarantiaController::class, 'reporteGeneral'])->name('garantia.reporteGeneral');
            Route::get('/detalle/{id}', [GarantiaController::class, 'detalle'])->name('garantia.detalle');
            Route::post('/ajaxDetalle', [GarantiaController::class, 'ajaxDetalle'])->name('garantia.ajaxDetalle');
            Route::post('/cambiaEstado', [GarantiaController::class, 'cambiaEstado'])->name('garantia.cambiaEstado');
            Route::post('/guardarSolicitud', [GarantiaController::class, 'guardarSolicitud'])->name('garantia.guardarSolicitud');
            Route::post('/eliminarSolicitud', [GarantiaController::class, 'eliminarSolicitud'])->name('garantia.eliminarSolicitud');
            Route::post('/ajaxBuscaProductoSolicitud', [GarantiaController::class, 'ajaxBuscaProductoSolicitud'])->name('garantia.ajaxBuscaProductoSolicitud');
            Route::post('/ajaxObtenerProductoSolicitud', [GarantiaController::class, 'ajaxObtenerProductoSolicitud'])->name('garantia.ajaxObtenerProductoSolicitud');
            Route::post('/cambiaEstadoSolicitud', [GarantiaController::class, 'cambiaEstadoSolicitud'])->name('garantia.cambiaEstadoSolicitud');
            Route::post('/cambiaEstadoSolicitudUtilizado', [GarantiaController::class, 'cambiaEstadoSolicitudUtilizado'])->name('garantia.cambiaEstadoSolicitudUtilizado');
            Route::post('/guardarSoporte', [GarantiaController::class, 'guardarSoporte'])->name('garantia.guardarSoporte');
            Route::post('/guardarInforme', [GarantiaController::class, 'guardarInforme'])->name('garantia.guardarInforme');
        });
    });
});

require __DIR__ . '/auth.php';
