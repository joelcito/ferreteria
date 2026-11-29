<div class="app-sidebar-menu overflow-hidden flex-column-fluid">
    <!--begin::Menu wrapper-->
    <div id="kt_app_sidebar_menu_wrapper" class="app-sidebar-wrapper">
        <!--begin::Scroll wrapper-->
        <div id="kt_app_sidebar_menu_scroll" class="scroll-y my-5 mx-3" data-kt-scroll="true" data-kt-scroll-activate="true"
            data-kt-scroll-height="auto" data-kt-scroll-dependencies="#kt_app_sidebar_logo, #kt_app_sidebar_footer"
            data-kt-scroll-wrappers="#kt_app_sidebar_menu" data-kt-scroll-offset="5px" data-kt-scroll-save-state="true">
            <!--begin::Menu-->
            <div class="menu menu-column menu-rounded menu-sub-indention fw-semibold fs-6" id="#kt_app_sidebar_menu"
                data-kt-menu="true" data-kt-menu-expand="false">
                <!--begin:Menu item-->
                <div class="menu-item pt-5">
                    <!--begin:Menu content-->
                    <div class="menu-content">
                        {{-- <span class="menu-heading fw-bold text-uppercase fs-7">MENUS</span> --}}
                        <span class="fs-7 text-white fw-boldn">MENUS</span>
                    </div>
                    <!--end:Menu content-->
                </div>
                <!--end:Menu item-->
                @rol(1,3,6){{-- ADMIN, TECNICO, COLABORADOR --}}
                    <div data-kt-menu-trigger="click"
                    class="menu-item menu-accordion {{ Request::is('usuario/*', 'rol/*', 'sucursal/*', 'puntoVenta/*', 'categoria/*', 'subCategoria/*', 'producto/listado', 'producto/listadoSerie', 'cliente/*', 'urlApiServicio/*', 'productoImportacion/*', 'transferencia/*', 'nit/*', 'qr/*', 'proveedor/*') ? 'show' : '' }}">
                        <!--begin:Menu link-->
                        <span class="menu-link">
                            <span class="menu-icon">
                                <i class="fa fa-university"></i>
                            </span>
                            <span class="menu-title text-white">ADMINISTRACION</span>
                            <span class="menu-arrow"></span>
                        </span>
                        <!--end:Menu link-->
                        <div class="menu-sub menu-sub-accordion">
                            @rol(1){{-- ADMIN --}}
                                <div class="menu-item">
                                    <a class="menu-link {{ Route::currentRouteName() == 'qr.listado' ? 'active' : '' }}"
                                        href="{{ route('qr.listado') }}">
                                        <span class="menu-bullet">
                                            <span class="bullet bullet-dot"></span>
                                        </span>
                                        <span class="menu-title text-white">Meto Pago / QR - Tar - Efe</span>
                                    </a>
                                </div>
                                <div class="menu-item">
                                    <a class="menu-link {{ Route::currentRouteName() == 'rol.listado' ? 'active' : '' }}"
                                        href="{{ route('rol.listado') }}">
                                        <span class="menu-bullet">
                                            <span class="bullet bullet-dot"></span>
                                        </span>
                                        <span class="menu-title text-white">Roles</span>
                                    </a>
                                </div>
                                <div class="menu-item">
                                    <a class="menu-link {{ Route::currentRouteName() == 'usuario.listado' ? 'active' : '' }}"
                                        href="{{ route('usuario.listado') }}">
                                        <span class="menu-bullet">
                                            <span class="bullet bullet-dot"></span>
                                        </span>
                                        <span class="menu-title text-white">Usuarios</span>
                                    </a>
                                </div>
                                <div class="menu-item">
                                    <a class="menu-link {{ Request::is('nit/*') ? 'active' : '' }}"
                                        href="{{ route('nit.listado') }}">
                                        <span class="menu-bullet">
                                            <span class="bullet bullet-dot"></span>
                                        </span>
                                        <span class="menu-title text-white">Nit's</span>
                                    </a>
                                </div>
                                <div class="menu-item">
                                    <a class="menu-link {{ Route::currentRouteName() == 'proveedor.listado' ? 'active' : '' }}"
                                        href="{{ route('proveedor.listado') }}">
                                        <span class="menu-bullet">
                                            <span class="bullet bullet-dot"></span>
                                        </span>
                                        <span class="menu-title text-white">Proveedores</span>
                                    </a>
                                </div>
                                <div class="menu-item">
                                    <a class="menu-link {{ Route::currentRouteName() == 'sucursal.listado' ? 'active' : '' }}" href="{{ route('sucursal.listado') }}">
                                        <span class="menu-bullet">
                                            <span class="bullet bullet-dot"></span>
                                        </span>
                                        <span class="menu-title text-white">Sucursales</span>
                                    </a>
                                </div>
                                <div class="menu-item">
                                    <a class="menu-link {{ Route::currentRouteName() == 'cliente.listado' ? 'active' : '' }}"
                                        href="{{ route('cliente.listado') }}">
                                        <span class="menu-bullet">
                                            <span class="bullet bullet-dot"></span>
                                        </span>
                                        <span class="menu-title text-white">Clientes</span>
                                    </a>
                                </div>
                                <div class="menu-item">
                                    <a class="menu-link {{ Route::currentRouteName() == 'categoria.listado' ? 'active' : '' }}"
                                        href="{{ route('categoria.listado') }}">
                                        <span class="menu-bullet">
                                            <span class="bullet bullet-dot"></span>
                                        </span>
                                        <span class="menu-title text-white">Categorias</span>
                                    </a>
                                </div>
                                <div class="menu-item">
                                    <a class="menu-link {{ Route::currentRouteName() == 'subCategoria.listado' ? 'active' : '' }}"
                                        href="{{ route('subCategoria.listado') }}">
                                        <span class="menu-bullet">
                                            <span class="bullet bullet-dot"></span>
                                        </span>
                                        <span class="menu-title text-white">Sub Categorias</span>
                                    </a>
                                </div>
                                <div class="menu-item">
                                    <a class="menu-link {{ Route::currentRouteName() == 'urlApiServicio.listado' ? 'active' : '' }}"
                                        href="{{ route('urlApiServicio.listado') }}">
                                        <span class="menu-bullet">
                                            <span class="bullet bullet-dot"></span>
                                        </span>
                                        <span class="menu-title text-white">Url Api Servicios</span>
                                    </a>
                                </div>
                            @endrol
                            <div class="menu-item">
                                <a class="menu-link {{ Route::currentRouteName() == 'transferencia.listado' ? 'active' : '' }}"
                                    href="{{ route('transferencia.listado') }}">
                                    <span class="menu-bullet">
                                        <span class="bullet bullet-dot"></span>
                                    </span>
                                    <span class="menu-title text-white">Traspasos</span>
                                </a>
                            </div>
                            <div class="menu-item">
                                <a class="menu-link {{ Route::currentRouteName() == 'producto.listado' ? 'active' : '' }}"
                                    href="{{ route('producto.listado') }}">
                                    <span class="menu-bullet">
                                        <span class="bullet bullet-dot"></span>
                                    </span>
                                    <span class="menu-title text-white">Productos Sin Serie</span>
                                </a>
                            </div>
                            <div class="menu-item">
                                <a class="menu-link {{ Route::currentRouteName() == 'producto.listadoSerie' ? 'active' : '' }}"
                                    href="{{ route('producto.listadoSerie') }}">
                                    <span class="menu-bullet">
                                        <span class="bullet bullet-dot"></span>
                                    </span>
                                    <span class="menu-title text-white">Productos Con Serie</span>
                                </a>
                            </div>
                            <div class="menu-item">
                                <a class="menu-link {{ Route::currentRouteName() == 'productoImportacion.listado' ? 'active' : '' }}"
                                    href="{{ route('productoImportacion.listado', ['nit_id' => 0]) }}">
                                    <span class="menu-bullet">
                                        <span class="bullet bullet-dot"></span>
                                    </span>
                                    <span class="menu-title text-white">Productos Importados</span>
                                </a>
                            </div>
                            <div class="menu-item">
                                <a class="menu-link {{ Route::currentRouteName() == 'pago.listadoDeuda' ? 'active' : '' }}"
                                    href="{{ route('pago.listadoDeuda') }}">
                                    <span class="menu-bullet">
                                        <span class="bullet bullet-dot"></span>
                                    </span>
                                    <span class="menu-title text-white">Cuentas por Cobrar</span>
                                </a>
                            </div>
                        </div>
                    </div>
                @endrol
                @rol(1){{-- ADMIN --}}
                    <div data-kt-menu-trigger="click"
                        class="menu-item menu-accordion {{ Request::is('sincronizacion/*', 'eventoSignificativo/*') ? 'show' : '' }}">
                        <!--begin:Menu link-->
                        <span class="menu-link">
                            <span class="menu-icon">
                                <i class="fa fa-university"></i>
                            </span>
                            <span class="menu-title text-white">SIAT</span>
                            <span class="menu-arrow"></span>
                        </span>
                        <!--end:Menu link-->
                        <div class="menu-sub menu-sub-accordion">
                            <div class="menu-item">
                                <a class="menu-link {{ Route::currentRouteName() == 'sincronizacion.listado' ? 'active' : '' }}"
                                    href="{{ route('sincronizacion.listado') }}">
                                    <span class="menu-bullet">
                                        <span class="bullet bullet-dot"></span>
                                    </span>
                                    <span class="menu-title text-white">Sincronizacion de Catalogos</span>
                                </a>
                            </div>
                        </div>
                    </div>
                @endrol
                @rol(1,2,6){{-- ADMIN, VENDEDOR, COLABORADOR --}}
                    <div data-kt-menu-trigger="click"
                        class="menu-item menu-accordion {{ Request::is('factura/formularioFacturacion', 'factura/listadoFactura') ? 'show' : '' }}">
                        <!--begin:Menu link-->
                        <span class="menu-link">
                            <span class="menu-icon">
                                <i class="fa fa-university"></i>
                            </span>
                            <span class="menu-title text-white">FACTURACION</span>
                            <span class="menu-arrow"></span>
                        </span>
                        <!--end:Menu link-->

                        <div class="menu-sub menu-sub-accordion">
                            <div class="menu-item">
                                <a class="menu-link {{ Route::currentRouteName() == 'factura.formularioFacturacion' ? 'active' : '' }}"
                                    href="{{ route('factura.formularioFacturacion') }}">
                                    <span class="menu-bullet">
                                        <span class="bullet bullet-dot"></span>
                                    </span>
                                    <span class="menu-title text-white">Formulario Facturacion</span>
                                </a>
                            </div>
                        </div>

                        <div class="menu-sub menu-sub-accordion">
                            <div class="menu-item">
                                <a class="menu-link {{ Route::currentRouteName() == 'factura.listadoFactura' ? 'active' : '' }}"
                                    href="{{ route('factura.listadoFactura') }}">
                                    <span class="menu-bullet">
                                        <span class="bullet bullet-dot"></span>
                                    </span>
                                    <span class="menu-title text-white">Listado Factura</span>
                                </a>
                            </div>
                        </div>

                        <div class="menu-sub menu-sub-accordion">
                            <div class="menu-item">
                                <a class="menu-link {{ Route::currentRouteName() == 'factura.listadoFactura' ? 'active' : '' }}"
                                    href="{{ route('factura.listadoFactura') }}">
                                    <span class="menu-bullet">
                                        <span class="bullet bullet-dot"></span>
                                    </span>
                                    <span class="menu-title text-white">Sucursales</span>
                                </a>
                            </div>
                        </div>
                        <!--end:Menu link-->
                        {{-- <div class="menu-sub menu-sub-accordion">
                            <div class="menu-item">
                                <a class="menu-link {{ Route::currentRouteName() == 'caja.listado' ? 'active' : '' }}"
                                    href="{{ route('caja.listado') }}">
                                    <span class="menu-bullet">
                                        <span class="bullet bullet-dot"></span>
                                    </span>
                                    <span class="menu-title text-white">Cajas de dia</span>
                                </a>
                            </div>
                        </div> --}}
                    </div>
                    <div data-kt-menu-trigger="click"
                        class="menu-item menu-accordion {{ Request::is('factura/formulario', 'factura/listado', 'producto/busqueda', 'cotizacion/*') ? 'show' : '' }}">
                        <!--begin:Menu link-->
                        <span class="menu-link">
                            <span class="menu-icon">
                                <i class="fa fa-university"></i>
                            </span>
                            <span class="menu-title text-white">VENTAS</span>
                            <span class="menu-arrow"></span>
                        </span>
                        <!--end:Menu link-->
                        <div class="menu-sub menu-sub-accordion">
                            <div class="menu-item">
                                <a class="menu-link {{ Route::currentRouteName() == 'factura.formulario' ? 'active' : '' }}"
                                    href="{{ route('factura.formulario') }}">
                                    <span class="menu-bullet">
                                        <span class="bullet bullet-dot"></span>
                                    </span>
                                    <span class="menu-title text-white">Formulario Venta</span>
                                </a>
                            </div>

                            <div class="menu-item">
                                <a class="menu-link {{ Route::currentRouteName() == 'factura.listado' ? 'active' : '' }}"
                                    href="{{ route('factura.listado') }}">
                                    <span class="menu-bullet">
                                        <span class="bullet bullet-dot"></span>
                                    </span>
                                    <span class="menu-title text-white">Listado Ventas</span>
                                </a>
                            </div>
                            <div class="menu-item">
                                <a class="menu-link {{ Route::currentRouteName() == 'cotizacion.listado' ? 'active' : '' }}"
                                    href="{{ route('cotizacion.listado') }}">
                                    <span class="menu-bullet">
                                        <span class="bullet bullet-dot"></span>
                                    </span>
                                    <span class="menu-title text-white">Listado Cotizaciones</span>
                                </a>
                            </div>
                            <div class="menu-item">
                                <a class="menu-link {{ Route::currentRouteName() == 'producto.busqueda' ? 'active' : '' }}"
                                    href="{{ route('producto.busqueda') }}">
                                    <span class="menu-bullet">
                                        <span class="bullet bullet-dot"></span>
                                    </span>
                                    <span class="menu-title text-white">Busqueda Prod.</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    @rol(1 ,2,6) {{-- SOLO ADMIN, VENDEDOR, COLABORADOR --}}
                        <div data-kt-menu-trigger="click"
                            class="menu-item menu-accordion {{ Request::is('pago/*', 'caja/*') ? 'show' : '' }}">
                            <!--begin:Menu link-->
                            <span class="menu-link">
                                <span class="menu-icon">
                                    <i class="fa fa-university"></i>
                                </span>
                                <span class="menu-title text-white">PAGOS</span>
                                <span class="menu-arrow"></span>
                            </span>
                            <!--end:Menu link-->
                            <div class="menu-sub menu-sub-accordion">

                                <div class="menu-item">
                                    <a class="menu-link {{ Route::currentRouteName() == 'caja.listado' ? 'active' : '' }}"
                                        href="{{ route('caja.listado') }}">
                                        <span class="menu-bullet">
                                            <span class="bullet bullet-dot"></span>
                                        </span>
                                        <span class="menu-title text-white">Cajas de dia</span>
                                    </a>
                                </div>

                                <div class="menu-item">
                                    <a class="menu-link {{ Route::currentRouteName() == 'pago.listado' ? 'active' : '' }}"
                                        href="{{ route('pago.listado') }}">
                                        <span class="menu-bullet">
                                            <span class="bullet bullet-dot"></span>
                                        </span>
                                        <span class="menu-title text-white">Listado Pagos</span>
                                    </a>
                                </div>

                                <div class="menu-item">
                                    <a class="menu-link {{ Route::currentRouteName() == 'pago.listadoDeuda' ? 'active' : '' }}"
                                        href="{{ route('pago.listadoDeuda') }}">
                                        <span class="menu-bullet">
                                            <span class="bullet bullet-dot"></span>
                                        </span>
                                        <span class="menu-title text-white">Cuentas por Cobrar</span>
                                    </a>
                                </div>

                            </div>
                        </div>
                    @endrol
                @endrol
                @rol(1,2,3,6){{-- ADMIN, VENDEDOR, TECNICO, COLABORADOR --}}
                    <div class="menu-item">
                        <a class="menu-link {{ Request::is('garantia/*') ? 'active' : '' }}"
                            href="{{ route('garantia.listado') }}">
                            <span class="menu-icon">
                                <i class="fa fa-book"></i>
                            </span>
                            <span class="menu-title text-white">Garantias y Soporte Tecnico</span>
                        </a>
                    </div>
                @endrol
                @rol(1,3){{-- ADMIN, TECNICO --}}
                    <div class="menu-item">
                        <a class="menu-link {{ Route::currentRouteName() == 'producto.busqueda' ? 'active' : '' }}"
                            href="{{ route('producto.busqueda') }}">
                            <span class="menu-icon">
                                <i class="fa fa-book"></i>
                            </span>
                            <span class="menu-title text-white">BUSQUEDA PROD.</span>
                        </a>
                    </div>
                @endrol
                @rol(1,3,6){{-- ADMIN, TECNICO --}}
                    <div class="menu-item">
                        <a class="menu-link {{ Route::currentRouteName() == 'reporte.listado' ? 'active' : '' }}"
                            href="{{ route('reporte.listado') }}">
                            <span class="menu-icon">
                                <i class="fa fa-book"></i>
                            </span>
                            <span class="menu-title text-white">REPORTES</span>
                        </a>
                    </div>
                @endrol

                <!--end:Menu item-->
            </div>
            <!--end::Menu-->
        </div>
        <!--end::Scroll wrapper-->
    </div>
    <!--end::Menu wrapper-->
</div>
