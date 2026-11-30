// Configuración global de AJAX
window.jQuery?.ajaxSetup({
    error: function(jqXHR, textStatus, errorThrown) {
        if (jqXHR.status === 419) {

            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: "Su sesion a terminado vuelva a ingresar!",
                showConfirmButton: true,
                confirmButtonText: 'OK',
                timerProgressBar: true,
                allowOutsideClick: false, // No cerrar al hacer clic fuera
                allowEscapeKey: false,    // No cerrar con la tecla "Esc"
                preConfirm: () => {
                    location.reload();
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    console.log('Acción realizada después de hacer clic en OK');
                }
            });

            // alert('Tu sesión ha expirado. Por favor, vuelve a cargar la página.');
            // Opcional: Recargar la página
        } else {
            // Manejar otros errores
            console.error('Error:', textStatus, errorThrown);
        }
    }
});


(() => {
    const solicitudes = new Set();
    const envios = new Map();
    const controles = new WeakMap();
    const activos = new Set();
    let accionActual;

    function operacion(url, metodo) {
        if (!/^(POST|PUT|PATCH|DELETE)$/i.test(metodo)) return null;
        const destino = new URL(url || location.href, location.href);
        if (destino.origin !== location.origin) return null;

        const accion = destino.pathname.split('/').filter(Boolean).pop() || '';
        if (metodo.toUpperCase() === 'POST' && accion !== 'formularioEdicionCaja'
            && /^(ajax|buscar|sacar|verificar|datos|descargar|genera|reporte|formulario)/i.test(accion)) {
            return null;
        }

        return metodo.toUpperCase() + ' ' + destino.pathname.replace(/\/+$/, '');
    }

    function identificador() {
        return Array.from(crypto.getRandomValues(new Uint8Array(16)),
            byte => byte.toString(16).padStart(2, '0')).join('');
    }

    function bloquear(control, deshabilitado = control?.disabled) {
        if (!control) return () => {};
        const estado = controles.get(control) || {
            referencias: 0,
            deshabilitado,
            ariaDisabled: control.getAttribute('aria-disabled'),
            ariaBusy: control.getAttribute('aria-busy')
        };
        estado.referencias++;
        controles.set(control, estado);
        activos.add(control);
        control.setAttribute('aria-disabled', 'true');
        control.setAttribute('aria-busy', 'true');
        if ('disabled' in control) control.disabled = true;

        return () => {
            estado.referencias--;
            if (estado.referencias === 0) restaurar(control);
        };
    }

    function restaurar(control) {
        const estado = controles.get(control);
        if (!estado) return;
        controles.delete(control);
        activos.delete(control);
        if ('disabled' in control) control.disabled = estado.deshabilitado;
        for (const [atributo, valor] of [['aria-disabled', estado.ariaDisabled], ['aria-busy', estado.ariaBusy]]) {
            if (valor === null) control.removeAttribute(atributo);
            else control.setAttribute(atributo, valor);
        }
    }

    document.addEventListener('click', evento => {
        const control = evento.target.closest?.('button, input[type="submit"], input[type="button"], a.btn, [role="button"]');
        if (!control) return;
        if (controles.has(control) || control.form && envios.has(control.form)) {
            evento.preventDefault();
            evento.stopImmediatePropagation();
            return;
        }

        accionActual = control;
        setTimeout(() => {
            if (accionActual === control) accionActual = null;
        }, 0);
    }, true);

    document.addEventListener('submit', evento => {
        const formulario = evento.target;
        const control = evento.submitter;
        const destino = control?.getAttribute('formtarget') || formulario.target;
        const metodo = control?.getAttribute('formmethod') || formulario.method;
        const url = control?.getAttribute('formaction') || formulario.action;
        const clave = operacion(url, metodo);
        if (!clave || destino && destino !== '_self') return;
        if (envios.has(formulario) || solicitudes.has(clave)) {
            evento.preventDefault();
            evento.stopImmediatePropagation();
            return;
        }

        let token = formulario.querySelector('input[name="_operacion_id"]');
        if (!token) {
            token = document.createElement('input');
            token.type = 'hidden';
            token.name = '_operacion_id';
            formulario.append(token);
        }
        token.value = identificador();

        // La validación del navegador ya terminó. Esperamos a los manejadores AJAX
        // y dejamos que el navegador incluya el nombre y valor del botón pulsado.
        envios.set(formulario, clave);
        setTimeout(() => {
            if (evento.defaultPrevented) {
                envios.delete(formulario);
                return;
            }
            solicitudes.add(clave);
            bloquear(control);
        }, 0);
    }, true);

    window.jQuery?.ajaxPrefilter((opciones, originales, peticion) => {
        const clave = operacion(opciones.url, opciones.type || 'GET');
        if (!clave) return;
        if (solicitudes.has(clave)) {
            peticion.abort('operacion-en-curso');
            return;
        }

        solicitudes.add(clave);
        peticion.setRequestHeader('X-Operacion-Id', identificador());
        const control = accionActual;
        const liberar = bloquear(control, false);
        peticion.always(() => {
            setTimeout(() => {
                solicitudes.delete(clave);
                liberar();
            }, 0);
        });
    });

    window.addEventListener('pageshow', evento => {
        if (!evento.persisted) return;
        envios.clear();
        solicitudes.clear();
        activos.forEach(restaurar);
    });
})();
