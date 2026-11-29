<?php

namespace App\Http\Controllers;

use App\Models\Cufd;
use App\Models\Cuis;
use App\Models\PuntoVenta;
use App\Models\Sucursal;
use App\Models\UrlApiServicio;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use SoapFault;

class SiatController extends Controller
{

    protected $timeout = 1;

    // *************************** GENERACION DE DATOS Y CODIGOS **************************
    public function cuis($header,$url1,$codigoAmbiente,$codigoModalidad,$codigoPuntoVenta,$codigoSistema,$codigoSucursal,$nit){
        $wsdl               = $url1;
        $parametros         =  array(
            'SolicitudCuis' => array(
                'codigoAmbiente'    => $codigoAmbiente,
                'codigoModalidad'   => $codigoModalidad,
                'codigoPuntoVenta'  => $codigoPuntoVenta,
                'codigoSistema'     => $codigoSistema,
                'codigoSucursal'    => $codigoSucursal,
                'nit'               => $nit
            )
        );

        $aoptions = array(
            'http' => array(
                'header'  => $header,
                'timeout' => $this->timeout
            ),
        );

        $context = stream_context_create($aoptions);

        try {
            $client = new \SoapClient($wsdl,[
                'stream_context' => $context,
                'cache_wsdl'     => WSDL_CACHE_NONE,
                'compression'    => SOAP_COMPRESSION_ACCEPT | SOAP_COMPRESSION_GZIP | SOAP_COMPRESSION_DEFLATE
            ]);

            $resultado = $client->cuis($parametros);

            $data['estado'] = 'success';
            $data['resultado'] = $resultado;
        } catch (SoapFault $fault) {
            $resultado         = false;
            $data['estado']    = 'error';
            $data['resultado'] = $resultado;
            $data['msg']       = $fault;

        }
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    public function sincronizarActividades($header,$url2,$codigoAmbiente,$codigoPuntoVenta,$codigoSistema,$codigoSucursal,$scuis,$nit){

        $wsdl               = $url2;
        $codigoAmbiente     = $codigoAmbiente;
        $codigoPuntoVenta   = $codigoPuntoVenta;
        $codigoSistema      = $codigoSistema;
        $codigoSucursal     = $codigoSucursal;
        $cuis               = $scuis;
        $nit                = $nit;

        $parametros         =  array(
            'SolicitudSincronizacion' => array(
                'codigoAmbiente'    => $codigoAmbiente,
                'codigoPuntoVenta'  => $codigoPuntoVenta,
                'codigoSistema'     => $codigoSistema,
                'codigoSucursal'    => $codigoSucursal,
                'cuis'              => $cuis,
                'nit'               => $nit
            )
        );

        $aoptions = array(
            'http' => array(
                'header' => $header,
                'timeout' => $this->timeout
            ),
        );

        $context = stream_context_create($aoptions);

        try {
            $client = new \SoapClient($wsdl,[
                'stream_context' => $context,
                'cache_wsdl' => WSDL_CACHE_NONE,
                'compression' => SOAP_COMPRESSION_ACCEPT | SOAP_COMPRESSION_GZIP | SOAP_COMPRESSION_DEFLATE
            ]);

            $resultado = $client->sincronizarActividades($parametros);

            $data['estado'] = 'success';
            $data['resultado'] = $resultado;
        } catch (SoapFault $fault) {
            $resultado = false;
            $data['estado']    = 'error';
            $data['resultado'] = $resultado;
            $data['mensaje']   = $fault->getMessage();
        }

        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    public function sincronizarListaProductosServicios($header,$url2,$codigoAmbiente,$codigoPuntoVenta,$codigoSistema,$codigoSucursal,$scuis,$nit){
        $wsdl               = $url2;
        $codigoAmbiente     = $codigoAmbiente;
        $codigoPuntoVenta   = $codigoPuntoVenta;
        $codigoSistema      = $codigoSistema;
        $codigoSucursal     = $codigoSucursal;
        $cuis               = $scuis;
        $nit                = $nit;

        $parametros         =  array(
            'SolicitudSincronizacion' => array(
                'codigoAmbiente'    => $codigoAmbiente,
                'codigoPuntoVenta'  => $codigoPuntoVenta,
                'codigoSistema'     => $codigoSistema,
                'codigoSucursal'    => $codigoSucursal,
                'cuis'              => $cuis,
                'nit'               => $nit
            )
        );

        $aoptions = array(
            'http' => array(
                'header' => $header,
                'timeout' => $this->timeout
            ),
        );

        $context = stream_context_create($aoptions);

        try {
            $client = new \SoapClient($wsdl,[
                'stream_context' => $context,
                'cache_wsdl' => WSDL_CACHE_NONE,
                'compression' => SOAP_COMPRESSION_ACCEPT | SOAP_COMPRESSION_GZIP | SOAP_COMPRESSION_DEFLATE
            ]);

            $resultado = $client->sincronizarListaProductosServicios($parametros);

            $data['estado'] = 'success';
            $data['resultado'] = $resultado;
        } catch (SoapFault $fault) {
            $resultado         = false;
            $data['estado']    = 'error';
            $data['resultado'] = $resultado;
            $data['msg']       = $fault;
        }

        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    public function consultaPuntoVenta($header,$url4, $codigoAmbiente, $codigoSistema, $codigoSucursal, $scuis, $nit){
        $wsdl               = $url4;
        $codigoAmbiente     = $codigoAmbiente;
        $codigoSistema      = $codigoSistema;
        $codigoSucursal     = $codigoSucursal;
        $cuis               = $scuis;
        $nit                = $nit;

        $parametros         =  array(
            'SolicitudConsultaPuntoVenta' => array(
                'codigoAmbiente'    => $codigoAmbiente,
                'codigoSistema'     => $codigoSistema,
                'codigoSucursal'    => $codigoSucursal,
                'cuis'              => $cuis,
                'nit'               => $nit
            )
        );

        $aoptions = array(
            'http' => array(
                'header' => $header,
                'timeout' => $this->timeout
            ),
        );

        $context = stream_context_create($aoptions);

        try {
            $client = new \SoapClient($wsdl,[
                'stream_context' => $context,
                'cache_wsdl' => WSDL_CACHE_NONE,
                'compression' => SOAP_COMPRESSION_ACCEPT | SOAP_COMPRESSION_GZIP | SOAP_COMPRESSION_DEFLATE
            ]);

            $resultado = $client->consultaPuntoVenta($parametros);

            $data['estado'] = 'success';
            $data['resultado'] = $resultado;
        } catch (SoapFault $fault) {
            $resultado         = false;
            $data['estado']    = 'error';
            $data['resultado'] = $resultado;
            $data['msg']       = $fault;
        }
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    public function registroPuntoVenta($descripcionPuntoVenta, $nombrePuntoVenta, $header, $url4, $codigoAmbiente, $codigoModalidad, $codigoSistema, $codigoSucursal, $codigoTipoPuntoVenta, $scuis, $nit ){
        $wsdl                   = $url4;
        $codigoAmbiente         = $codigoAmbiente;
        $codigoModalidad        = $codigoModalidad;
        $codigoSistema          = $codigoSistema;
        $codigoSucursal         = $codigoSucursal;
        $codigoTipoPuntoVenta   = $codigoTipoPuntoVenta;                        //PUNTO VENTA VENTANILLA DE COBRANZA
        $cuis                   = $scuis;
        $descripcion            = $descripcionPuntoVenta;
        $nit                    = $nit;
        $nombrePuntoVenta       = $nombrePuntoVenta;

        $parametros         =  array(
            'SolicitudRegistroPuntoVenta' => array(
                'codigoAmbiente'        => $codigoAmbiente,
                'codigoModalidad'       => $codigoModalidad,
                'codigoSistema'         => $codigoSistema,
                'codigoSucursal'        => $codigoSucursal,
                'codigoTipoPuntoVenta'  => $codigoTipoPuntoVenta,
                'cuis'                  => $cuis,
                'descripcion'           => $descripcion,
                'nit'                   => $nit,
                'nombrePuntoVenta'      => $nombrePuntoVenta
            )
        );

        $aoptions = array(
            'http' => array(
                'header' => $header,
                'timeout' => $this->timeout
            ),
        );

        $context = stream_context_create($aoptions);

        try {
            $client = new \SoapClient($wsdl,[
                'stream_context' => $context,
                'cache_wsdl' => WSDL_CACHE_NONE,
                'compression' => SOAP_COMPRESSION_ACCEPT | SOAP_COMPRESSION_GZIP | SOAP_COMPRESSION_DEFLATE
            ]);

            $resultado = $client->registroPuntoVenta($parametros);

            $data['estado'] = 'success';
            $data['resultado'] = $resultado;
        } catch (SoapFault $fault) {
            $resultado = false;
            $data['estado'] = 'error';
            $data['resultado'] = $resultado;
        }
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    // ********************* SINCRONIZACION DE CATALOGOS *********************
    public function sincronizarParametricaTipoDocumentoSector($header, $url2, $codigoAmbiente, $codigoPuntoVenta ,$codigoSistema ,$codigoSucursal ,$scuis ,$nit ){
        $wsdl                   = $url2;
        $codigoAmbiente         = $codigoAmbiente;
        $codigoPuntoVenta       = $codigoPuntoVenta;
        $codigoSistema          = $codigoSistema;
        $codigoSucursal         = $codigoSucursal;
        $cuis                   = $scuis;
        $nit                    = $nit;

        $parametros         =  array(
            'SolicitudSincronizacion' => array(
                'codigoAmbiente'    => $codigoAmbiente,
                'codigoPuntoVenta'  => $codigoPuntoVenta,
                'codigoSistema'     => $codigoSistema,
                'codigoSucursal'    => $codigoSucursal,
                'cuis'              => $cuis,
                'nit'               => $nit
            )
        );

        $aoptions = array(
            'http' => array(
                'header' => $header,
                'timeout' => $this->timeout
            ),
        );

        $context = stream_context_create($aoptions);

        try {
            $client = new \SoapClient($wsdl,[
                'stream_context' => $context,
                'cache_wsdl' => WSDL_CACHE_NONE,
                'compression' => SOAP_COMPRESSION_ACCEPT | SOAP_COMPRESSION_GZIP | SOAP_COMPRESSION_DEFLATE
            ]);

            $resultado = $client->sincronizarParametricaTipoDocumentoSector($parametros);

            $data['estado'] = 'success';
            $data['resultado'] = $resultado;
        } catch (SoapFault $fault) {
            $resultado         = false;
            $data['estado']    = 'error';
            $data['resultado'] = $resultado;
            $data['msg']       = $fault;
        }
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    public function sincronizarParametricaTipoPuntoVenta($header, $url2, $codigoAmbiente, $codigoPuntoVenta, $codigoSistema, $codigoSucursal, $scuis, $nit){

        $wsdl                   = $url2;
        $codigoAmbiente         = $codigoAmbiente;
        $codigoPuntoVenta       = $codigoPuntoVenta;
        $codigoSistema          = $codigoSistema;
        $codigoSucursal         = $codigoSucursal;
        $cuis                   = $scuis;
        $nit                    = $nit;

        $parametros         =  array(
            'SolicitudSincronizacion' => array(
                'codigoAmbiente'    => $codigoAmbiente,
                'codigoPuntoVenta'  => $codigoPuntoVenta,
                'codigoSistema'     => $codigoSistema,
                'codigoSucursal'    => $codigoSucursal,
                'cuis'              => $cuis,
                'nit'               => $nit
            )
        );

        $aoptions = array(
            'http' => array(
                'header' => $header,
                'timeout' => $this->timeout
            ),
        );

        $context = stream_context_create($aoptions);

        try {
            $client = new \SoapClient($wsdl,[
                'stream_context' => $context,
                'cache_wsdl' => WSDL_CACHE_NONE,
                'compression' => SOAP_COMPRESSION_ACCEPT | SOAP_COMPRESSION_GZIP | SOAP_COMPRESSION_DEFLATE
            ]);

            $resultado = $client->sincronizarParametricaTipoPuntoVenta($parametros);

            $data['estado'] = 'success';
            $data['resultado'] = $resultado;
        } catch (SoapFault $fault) {
            $resultado = false;
            $data['estado'] = 'error';
            $data['resultado'] = $resultado;
        }
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    public function sincronizarParametricaUnidadMedida( $header, $url2, $codigoAmbiente, $codigoPuntoVenta, $codigoSistema, $codigoSucursal, $scuis, $nit){
        $wsdl                   = $url2;
        $codigoAmbiente         = $codigoAmbiente;
        $codigoPuntoVenta       = $codigoPuntoVenta;
        $codigoSistema          = $codigoSistema;
        $codigoSucursal         = $codigoSucursal;
        $cuis                   = $scuis;
        $nit                    = $nit;

        $parametros         =  array(
            'SolicitudSincronizacion' => array(
                'codigoAmbiente'    => $codigoAmbiente,
                'codigoPuntoVenta'  => $codigoPuntoVenta,
                'codigoSistema'     => $codigoSistema,
                'codigoSucursal'    => $codigoSucursal,
                'cuis'              => $cuis,
                'nit'               => $nit
            )
        );

        $aoptions = array(
            'http' => array(
                'header' => $header,
                'timeout' => $this->timeout
            ),
        );

        $context = stream_context_create($aoptions);

        try {
            $client = new \SoapClient($wsdl,[
                'stream_context' => $context,
                'cache_wsdl' => WSDL_CACHE_NONE,
                'compression' => SOAP_COMPRESSION_ACCEPT | SOAP_COMPRESSION_GZIP | SOAP_COMPRESSION_DEFLATE
            ]);

            $resultado = $client->sincronizarParametricaUnidadMedida($parametros);

            $data['estado'] = 'success';
            $data['resultado'] = $resultado;
        } catch (SoapFault $fault) {
            $resultado = false;
            $data['estado'] = 'error';
            $data['resultado'] = $resultado;
        }
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    public function sincronizarParametricaTipoDocumentoIdentidad($header,$url2,$codigoAmbiente,$codigoPuntoVenta,$codigoSistema,$codigoSucursal,$scuis,$nit){
        $wsdl                   = $url2;
        $codigoAmbiente         = $codigoAmbiente;
        $codigoPuntoVenta       = $codigoPuntoVenta;
        $codigoSistema          = $codigoSistema;
        $codigoSucursal         = $codigoSucursal;
        $cuis                   = $scuis;
        $nit                    = $nit;

        $parametros         =  array(
            'SolicitudSincronizacion' => array(
                'codigoAmbiente'    => $codigoAmbiente,
                'codigoPuntoVenta'  => $codigoPuntoVenta,
                'codigoSistema'     => $codigoSistema,
                'codigoSucursal'    => $codigoSucursal,
                'cuis'              => $cuis,
                'nit'               => $nit
            )
        );

        $aoptions = array(
            'http' => array(
                'header' => $header,
                'timeout' => $this->timeout
            ),
        );

        $context = stream_context_create($aoptions);

        try {
            $client = new \SoapClient($wsdl,[
                'stream_context' => $context,
                'cache_wsdl' => WSDL_CACHE_NONE,
                'compression' => SOAP_COMPRESSION_ACCEPT | SOAP_COMPRESSION_GZIP | SOAP_COMPRESSION_DEFLATE
            ]);

            $resultado = $client->sincronizarParametricaTipoDocumentoIdentidad($parametros);

            $data['estado'] = 'success';
            $data['resultado'] = $resultado;
        } catch (SoapFault $fault) {
            $resultado = false;
            $data['estado'] = 'error';
            $data['resultado'] = $resultado;
        }
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    public function sincronizarParametricaTipoMetodoPago($header,$url2,$codigoAmbiente,$codigoPuntoVenta,$codigoSistema,$codigoSucursal,$scuis,$nit){
        $wsdl                   = $url2;
        $codigoAmbiente         = $codigoAmbiente;
        $codigoPuntoVenta       = $codigoPuntoVenta;
        $codigoSistema          = $codigoSistema;
        $codigoSucursal         = $codigoSucursal;
        $cuis                   = $scuis;
        $nit                    = $nit;

        $parametros         =  array(
            'SolicitudSincronizacion' => array(
                'codigoAmbiente'    => $codigoAmbiente,
                'codigoPuntoVenta'  => $codigoPuntoVenta,
                'codigoSistema'     => $codigoSistema,
                'codigoSucursal'    => $codigoSucursal,
                'cuis'              => $cuis,
                'nit'               => $nit
            )
        );

        $aoptions = array(
            'http' => array(
                'header' => $header,
                'timeout' => $this->timeout
            ),
        );

        $context = stream_context_create($aoptions);

        try {
            $client = new \SoapClient($wsdl,[
                'stream_context' => $context,
                'cache_wsdl' => WSDL_CACHE_NONE,
                'compression' => SOAP_COMPRESSION_ACCEPT | SOAP_COMPRESSION_GZIP | SOAP_COMPRESSION_DEFLATE
            ]);

            $resultado = $client->sincronizarParametricaTipoMetodoPago($parametros);

            $data['estado'] = 'success';
            $data['resultado'] = $resultado;
        } catch (SoapFault $fault) {
            $resultado = false;
            $data['estado'] = 'error';
            $data['resultado'] = $resultado;
        }
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    public function sincronizarParametricaTipoMoneda($header,$url2,$codigoAmbiente,$codigoPuntoVenta,$codigoSistema,$codigoSucursal,$scuis,$nit){
        $wsdl                   = $url2;
        $codigoAmbiente         = $codigoAmbiente;
        $codigoPuntoVenta       = $codigoPuntoVenta;
        $codigoSistema          = $codigoSistema;
        $codigoSucursal         = $codigoSucursal;
        $cuis                   = $scuis;
        $nit                    = $nit;

        $parametros         =  array(
            'SolicitudSincronizacion' => array(
                'codigoAmbiente'    => $codigoAmbiente,
                'codigoPuntoVenta'  => $codigoPuntoVenta,
                'codigoSistema'     => $codigoSistema,
                'codigoSucursal'    => $codigoSucursal,
                'cuis'              => $cuis,
                'nit'               => $nit
            )
        );

        $aoptions = array(
            'http' => array(
                'header' => $header,
                'timeout' => $this->timeout
            ),
        );

        $context = stream_context_create($aoptions);

        try {
            $client = new \SoapClient($wsdl,[
                'stream_context' => $context,
                'cache_wsdl' => WSDL_CACHE_NONE,
                'compression' => SOAP_COMPRESSION_ACCEPT | SOAP_COMPRESSION_GZIP | SOAP_COMPRESSION_DEFLATE
            ]);

            $resultado = $client->sincronizarParametricaTipoMoneda($parametros);

            $data['estado'] = 'success';
            $data['resultado'] = $resultado;
        } catch (SoapFault $fault) {
            $resultado = false;
            $data['estado'] = 'error';
            $data['resultado'] = $resultado;
        }
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    public function sincronizarParametricaMotivoAnulacion(
        $header,
        $url2,
        $codigoAmbiente,
        $codigoPuntoVenta,
        $codigoSistema,
        $codigoSucursal,
        $scuis,
        $nit
    ){
        $wsdl                   = $url2;
        $codigoAmbiente         = $codigoAmbiente;
        $codigoPuntoVenta       = $codigoPuntoVenta;
        $codigoSistema          = $codigoSistema;
        $codigoSucursal         = $codigoSucursal;
        $cuis                   = $scuis;
        $nit                    = $nit;

        $parametros         =  array(
            'SolicitudSincronizacion' => array(
                'codigoAmbiente'    => $codigoAmbiente,
                'codigoPuntoVenta'  => $codigoPuntoVenta,
                'codigoSistema'     => $codigoSistema,
                'codigoSucursal'    => $codigoSucursal,
                'cuis'              => $cuis,
                'nit'               => $nit
            )
        );

        $aoptions = array(
            'http' => array(
                'header' => $header,
                'timeout' => $this->timeout
            ),
        );

        $context = stream_context_create($aoptions);

        try {
            $client = new \SoapClient($wsdl,[
                'stream_context' => $context,
                'cache_wsdl' => WSDL_CACHE_NONE,
                'compression' => SOAP_COMPRESSION_ACCEPT | SOAP_COMPRESSION_GZIP | SOAP_COMPRESSION_DEFLATE
            ]);

            $resultado = $client->sincronizarParametricaMotivoAnulacion($parametros);

            $data['estado'] = 'success';
            $data['resultado'] = $resultado;
        } catch (SoapFault $fault) {
            $resultado = false;
            $data['estado'] = 'error';
            $data['resultado'] = $resultado;
        }
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    public function sincronizarParametricaEventosSignificativos(
        $header,
        $url2,
        $codigoAmbiente,
        $codigoPuntoVenta,
        $codigoSistema,
        $codigoSucursal,
        $scuis,
        $nit
    ){
        $wsdl                   = $url2;
        $codigoAmbiente         = $codigoAmbiente;
        $codigoPuntoVenta       = $codigoPuntoVenta;
        $codigoSistema          = $codigoSistema;
        $codigoSucursal         = $codigoSucursal;
        $cuis                   = $scuis;
        $nit                    = $nit;

        $parametros         =  array(
            'SolicitudSincronizacion' => array(
                'codigoAmbiente'    => $codigoAmbiente,
                'codigoPuntoVenta'  => $codigoPuntoVenta,
                'codigoSistema'     => $codigoSistema,
                'codigoSucursal'    => $codigoSucursal,
                'cuis'              => $cuis,
                'nit'               => $nit
            )
        );

        $aoptions = array(
            'http' => array(
                'header' => $header,
                'timeout' => $this->timeout
            ),
        );

        $context = stream_context_create($aoptions);

        try {
            $client = new \SoapClient($wsdl,[
                'stream_context' => $context,
                'cache_wsdl' => WSDL_CACHE_NONE,
                'compression' => SOAP_COMPRESSION_ACCEPT | SOAP_COMPRESSION_GZIP | SOAP_COMPRESSION_DEFLATE
            ]);

            $resultado = $client->sincronizarParametricaEventosSignificativos($parametros);

            $data['estado'] = 'success';
            $data['resultado'] = $resultado;
        } catch (SoapFault $fault) {
            $resultado = false;
            $data['estado'] = 'error';
            $data['resultado'] = $resultado;
        }
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

     // ********************* CONECCIONES *********************
    public function verificarComunicacion($url1,$header){
        $wsdl = $url1;
        $aoptions = array(
            'http' => array(
                'header' => $header,
                'timeout' => $this->timeout
            ),
        );

        $context = stream_context_create($aoptions);
        $data    = array();

        try {
            $client = new \SoapClient($wsdl,[
                'stream_context' => $context,
                'cache_wsdl'     => WSDL_CACHE_NONE,
                'compression'    => SOAP_COMPRESSION_ACCEPT | SOAP_COMPRESSION_GZIP | SOAP_COMPRESSION_DEFLATE
            ]);
            $resultado         = $client->verificarComunicacion();
            $data['estado']    = 'success';
            $data['resultado'] = $resultado;
        } catch (SoapFault $fault) {
            $resultado         = false;
            $data['estado']    = 'error';
            $data['resultado'] = $resultado;
            $data['msg']       = $fault->getMessage();
        }

        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    public function verificarConeccion($sucursal_id, $cuis_id, $punto_venta_id, $codigoAmbiente, $codigoModalidad , $apiToken, $codigoSistema, $nit){

        // $this->inicializarVariables();
        $cufdDelDia = Cufd::where('sucursal_id', $sucursal_id)
                            ->where('cuis_id', $cuis_id)
                            ->where('punto_venta_id', $punto_venta_id)
                            ->where('codigo_ambiente', $codigoAmbiente)
                            ->latest()
                            ->first();

        // dd(
        //     $cufdDelDia,$sucursal_id, $cuis_id, $punto_venta_id, $codigoAmbiente
        // );

        $cufdRescatadoUtilizar = null;

        $sucursal    = Sucursal::find($sucursal_id);
        $cuis        = Cuis::find($cuis_id);
        $punto_venta = PuntoVenta::find($punto_venta_id);

        $urlApiServicioSiat = new UrlApiServicio();
        $UrlSincronizacion  = $urlApiServicioSiat->getUrlCodigos($codigoAmbiente, $codigoModalidad);

        if($UrlSincronizacion == null){
            dd([
                'ambiente'  => $codigoAmbiente,
                'modalidad' => $codigoModalidad,
                'resultado' => $urlApiServicioSiat->getUrlCodigos($codigoAmbiente, $codigoModalidad),
            ]);
        }

        $header           = $apiToken;
        $url1             = $UrlSincronizacion->url_servicio;
        $codigoAmbiente   = $codigoAmbiente;
        $codigoModalidad  = $codigoModalidad;
        $codigoPuntoVenta = $punto_venta->codigo;
        $codigoSistema    = $codigoSistema;
        $codigoSucursal   = $sucursal->codigo_sucursal;
        $scuis            = $cuis->codigo;
        $nit              = $nit;

        if($cufdDelDia){
            $fechaVigencia = $cufdDelDia->fecha_vigencia;
            if($fechaVigencia < date('Y-m-d H:i')){

                $cufd = json_decode($this->cufd(
                    $header,
                    $url1,
                    $codigoAmbiente,
                    $codigoModalidad,
                    $codigoPuntoVenta,
                    $codigoSistema,
                    $codigoSucursal,
                    $scuis,
                    $nit
                ));

                if($cufd->estado == "success"){
                    if($cufd->resultado->RespuestaCufd->transaccion){
                        $cufdNew                     = new Cufd();
                        $cufdNew->usuario_creador_id = Auth::user()->id;
                        $cufdNew->sucursal_id        = $sucursal_id;
                        $cufdNew->cuis_id            = $cuis_id;
                        $cufdNew->punto_venta_id     = $punto_venta_id;
                        $cufdNew->codigo_ambiente    = $codigoAmbiente;
                        $cufdNew->codigo             = $cufd->resultado->RespuestaCufd->codigo;
                        $cufdNew->codigo_control     = $cufd->resultado->RespuestaCufd->codigoControl;
                        $cufdNew->direccion          = $cufd->resultado->RespuestaCufd->direccion;
                        $cufdNew->fecha_vigencia     = Carbon::parse($cufd->resultado->RespuestaCufd->fechaVigencia)->format('Y-m-d H:i:s');
                        $cufdNew->save();
                        $cufdRescatadoUtilizar =  $cufdNew;
                    }else{
                        $cufdRescatadoUtilizar = null;
                    }
                }else{
                    $cufdRescatadoUtilizar = null;
                }
            }else{
                $cufdRescatadoUtilizar = $cufdDelDia;
            }
        }else{
            $cufd = json_decode($this->cufd(
                $header,
                $url1,
                $codigoAmbiente,
                $codigoModalidad,
                $codigoPuntoVenta,
                $codigoSistema,
                $codigoSucursal,
                $scuis,
                $nit
            ));

            if($cufd->estado == "success"){
                if($cufd->resultado->RespuestaCufd->transaccion){

                    $cufdNew                     = new Cufd();
                    $cufdNew->usuario_creador_id = Auth::user()->id;
                    $cufdNew->sucursal_id        = $sucursal_id;
                    $cufdNew->cuis_id            = $cuis_id;
                    $cufdNew->punto_venta_id     = $punto_venta_id;
                    $cufdNew->codigo_ambiente    = $codigoAmbiente;
                    $cufdNew->codigo             = $cufd->resultado->RespuestaCufd->codigo;
                    $cufdNew->codigo_control     = $cufd->resultado->RespuestaCufd->codigoControl;
                    $cufdNew->direccion          = $cufd->resultado->RespuestaCufd->direccion;
                    $cufdNew->fecha_vigencia     = Carbon::parse($cufd->resultado->RespuestaCufd->fechaVigencia)->format('Y-m-d H:i:s');
                    $cufdNew->save();

                    $cufdRescatadoUtilizar =  $cufdNew;

                }else{
                    $cufdRescatadoUtilizar = null;
                }
            }else{
                $cufdRescatadoUtilizar = null;
            }
        }
        return $cufdRescatadoUtilizar;
    }

    public function cufd(
        $header,
        $url1,
        $codigoAmbiente,
        $codigoModalidad,
        $codigoPuntoVenta,
        $codigoSistema,
        $codigoSucursal,
        $scuis,
        $nit
    ){

        $comunicacion =  json_decode($this->verificarComunicacion($url1,$header));

        if($comunicacion->estado == "success"){
            if($comunicacion->resultado->RespuestaComunicacion->transaccion){
                $wsdl               = $url1;
                $codigoAmbiente     = $codigoAmbiente;
                $codigoModalidad    = $codigoModalidad;
                $codigoPuntoVenta   = $codigoPuntoVenta;
                $codigoSistema      = $codigoSistema;
                $codigoSucursal     = $codigoSucursal;
                $cuis               = $scuis;
                $nit                = $nit;
                $parametros         =  array(
                    'SolicitudCufd' => array(
                        'codigoAmbiente'    => $codigoAmbiente,
                        'codigoModalidad'   => $codigoModalidad,
                        'codigoPuntoVenta'  => $codigoPuntoVenta,
                        'codigoSistema'     => $codigoSistema,
                        'codigoSucursal'    => $codigoSucursal,
                        'cuis'              => $cuis,
                        'nit'               => $nit
                    )
                );
                $aoptions = array(
                    'http' => array(
                        'header' => $header,
                        'timeout' => $this->timeout
                    ),
                );
                $context = stream_context_create($aoptions);
                try {
                    $client = new \SoapClient($wsdl,[
                        'stream_context' => $context,
                        'cache_wsdl'     => WSDL_CACHE_NONE,
                        'compression'    => SOAP_COMPRESSION_ACCEPT | SOAP_COMPRESSION_GZIP | SOAP_COMPRESSION_DEFLATE
                    ]);

                    $resultado         = $client->cufd($parametros);
                    $data['estado']    = 'success';
                    $data['resultado'] = $resultado;
                } catch (SoapFault $fault) {
                    $resultado           = false;
                    $data['estado']      = 'error';
                    $data['resultado']   = $resultado;
                    $data['error']       = $fault;
                    $data['msgS']        = $fault->getMessage();
                }   catch (Exception $e) {
                    // Captura cualquier otra excepción y maneja el error
                    $data['msgE']        = $e->getMessage();
                }

                // dd($data);

                return json_encode($data, JSON_UNESCAPED_UNICODE);

            }else{
                $data['estado']     = 'error';
                $data['resultado']  = $comunicacion->resultado;
            }
        }else{
            $data['estado']    = 'error';
            $data['resultado'] = $comunicacion;
        }
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    public function verificarNit($url1,$header,$codigoAmbiente,$codigoPuntoVenta,$codigoSistema,$codigoSucursal,$scuis,$nit,$nitVeri){
        $wsdl                   = $url1;
        $codigoAmbiente         = $codigoAmbiente;
        $codigoModalidad        = $codigoPuntoVenta;
        $codigoSistema          = $codigoSistema;
        $codigoSucursal         = $codigoSucursal;
        $cuis                   = $scuis;
        $nit                    = $nit;
        $nitParaVerificacion    = $nitVeri;

        $parametros         =  array(
            'SolicitudVerificarNit' => array(
                'codigoAmbiente'        => $codigoAmbiente,
                'codigoModalidad'       => $codigoModalidad,
                'codigoSistema'         => $codigoSistema,
                'codigoSucursal'        => $codigoSucursal,
                'cuis'                  => $cuis,
                'nit'                   => $nit,
                'nitParaVerificacion'   => $nitParaVerificacion
            )
        );

        $aoptions = array(
            'http' => array(
                'header' => $header,
                'timeout' => $this->timeout
            ),
        );

        $context = stream_context_create($aoptions);

        try {
            $client = new \SoapClient($wsdl,[
                'stream_context'    => $context,
                'cache_wsdl'        => WSDL_CACHE_NONE,
                'compression'       => SOAP_COMPRESSION_ACCEPT | SOAP_COMPRESSION_GZIP | SOAP_COMPRESSION_DEFLATE
            ]);

            $resultado = $client->verificarNit($parametros);

            $data['estado'] = 'success';
            $data['resultado'] = $resultado;
        } catch (SoapFault $fault) {
            $resultado         = false;
            $data['estado']    = 'error';
            $data['resultado'] = $resultado;
            $data['mensaje']   = $fault->getMessage();
        }
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    public function recepcionFactura(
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


        $arch, $fecEnv, $hasArch
        ){

            // dd(
            //     $header,
            //     $url3,
            //     $codigoAmbiente,
            //     $codigoDocumentoSector,
            //     $codigoModalidad,
            //     $codigoPuntoVenta,
            //     $codigoSistema,
            //     $codigoSucursal,
            //     $scufd,
            //     $scuis,
            //     $nit,


            //     $arch, $fecEnv, $hasArch
            // );
        // ESO VERIFICAR !!!!!!!!!!!!! OJOOOO !!!!!!!!!!! PIOJO!!!!!!!!!
        // $this->verificarConeccion();
        // ESO VERIFICAR !!!!!!!!!!!!! OJOOOO !!!!!!!!!!! PIOJO!!!!!!!!!
        $wsdl                   = $url3;
        $codigoAmbiente         = $codigoAmbiente;
        $codigoDocumentoSector  = $codigoDocumentoSector;     //NUEVO SECTOR EDUCATIIVO
        $codigoEmision          = 1;                                //NUEVO LINENA
        $codigoModalidad        = $codigoModalidad;
        $codigoPuntoVenta       = $codigoPuntoVenta;
        $codigoSistema          = $codigoSistema;
        $codigoSucursal         = $codigoSucursal;
        $cufd                   = $scufd; //NUEVO
        $cuis                   = $scuis;
        $nit                    = $nit;
        $tipoFacturaDocumento   = $tipoFacturaDocumento;                        //NUEVO FACTURA CON DERECHO A CREDITO FISCAL
        $archivo                = $arch;
        $fechaEnvio             = $fecEnv;
        $hashArchivo            = $hasArch;

        $parametros         =  array(
            'SolicitudServicioRecepcionFactura' => array(
                'codigoAmbiente'            => $codigoAmbiente,
                'codigoDocumentoSector'     => $codigoDocumentoSector,
                'codigoEmision'             => $codigoEmision,
                'codigoModalidad'           => $codigoModalidad,
                'codigoPuntoVenta'          => $codigoPuntoVenta,
                'codigoSistema'             => $codigoSistema,
                'codigoSucursal'            => $codigoSucursal,
                'cufd'                      => $cufd,
                'cuis'                      => $cuis,
                'nit'                       => $nit,
                'tipoFacturaDocumento'      => $tipoFacturaDocumento,
                'archivo'                   => $archivo,
                'fechaEnvio'                => $fechaEnvio,
                'hashArchivo'               => $hashArchivo
            )
        );

        $aoptions = array(
            'http' => array(
                'header' => $header,
                'timeout' => $this->timeout
            ),
        );

        $context = stream_context_create($aoptions);

        try {
            $client = new \SoapClient($wsdl,[
                'stream_context' => $context,
                'cache_wsdl' => WSDL_CACHE_NONE,
                'compression' => SOAP_COMPRESSION_ACCEPT | SOAP_COMPRESSION_GZIP | SOAP_COMPRESSION_DEFLATE
            ]);

            $resultado = $client->recepcionFactura($parametros);

            $data['estado'] = 'success';
            $data['resultado'] = $resultado;
        } catch (SoapFault $fault) {
            $resultado = false;
            $data['estado'] = 'error';
            $data['resultado'] = $resultado;
            $data['msg'] = $fault->getMessage();
        }
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}
