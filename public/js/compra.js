document.addEventListener('DOMContentLoaded', function () {
    //BUSCADOR
    const buscarProducto = document.getElementById('buscarProducto');
    const sugerenciasProductos = document.getElementById('sugerenciasProductos');
    const modeloSeleccionado = document.getElementById('modeloSeleccionado');

    //PROVEEDORES
    const proveedorInput = document.getElementById('proveedor');
    let catalogosCompra = JSON.parse(document.getElementById('datosCatalogosCompra').textContent);
    const rucProveedor = document.getElementById('rucProveedor');
    const telefonoProveedor = document.getElementById('telefonoProveedor');

    //PRECIOS DE LA COMPRA
    const cantidadInput = document.getElementById('cantidad');
    const precioInput = document.getElementById('precioCompra');
    const totalCompra = document.getElementById('totalCompra');

    //TODOS LOS BOTONES
    const botonAgregar = document.querySelector('.boton-agregar-producto');
    const botonCancelar = document.querySelector('.boton-cancelar-compra');

    // estras pe
    const listaProductos = document.getElementById('listaProductosCompra');

    const productosInput = document.getElementById('productosCompra');
    const formCompra = document.getElementById('formCompra');
    
    let productosCompra = [];
    let proveedorElegido = proveedorInput.value;
    const productoElegido = document.getElementById('productoElegidoCompra');


    botonCancelar.style.display = 'none';   


    const panelPago = document.getElementById('panelPagoCompra');
    const yapeVerificado = document.getElementById('yapeVerificadoCompra');
    const botonGuardarPago = document.getElementById('guardarPagoCompra');
    const errorPago = document.getElementById('errorPagoCompra');
    const abonoAnuarios = document.getElementById('abonoAnuarios');
    const motivoSinAbono = document.getElementById('motivoSinAbono');
    let guardarCompra = false;
    let importePago = 0;
    let abonoInvalido = false;

    function actualizarImportesPago() {
        let cuadros = 0;
        let anuarios = 0;
        const catalogo = catalogosCompra[proveedorInput.value];
        productosCompra.forEach(function (producto) {
            const importe = Math.round(producto.subtotal * 100);
            if (catalogo?.productos[producto.codigoCatalogo]?.tipo === 'anuario') anuarios += importe;
            else cuadros += importe;
        });

        document.getElementById('importeCuadrosCompra').textContent = 'S/ ' + (cuadros / 100).toFixed(2);
        document.getElementById('importeAnuariosCompra').textContent = 'S/ ' + (anuarios / 100).toFixed(2);
        document.getElementById('bloqueAbonoAnuarios').hidden = anuarios === 0;
        abonoAnuarios.disabled = anuarios === 0;
        abonoAnuarios.max = (anuarios / 100).toFixed(2);
        const abono = anuarios ? Math.round(Number(abonoAnuarios.value) * 100) : 0;
        abonoInvalido = anuarios > 0 && !abonoAnuarios.validity.valid;
        const maximo = 'S/ ' + (anuarios / 100).toFixed(2);
        const avisoAbono = document.getElementById('errorAbonoCompra');
        document.getElementById('limiteAbonoCompra').textContent = 'Máximo ' + maximo + '. Si no abonas, indica el motivo.';
        avisoAbono.hidden = !abonoInvalido;
        avisoAbono.textContent = abonoInvalido ? (abonoAnuarios.validity.rangeOverflow
            ? 'El abono no puede superar ' + maximo + '.'
            : 'Ingresa un importe válido desde S/ 0.00, con hasta dos decimales.') : '';
        abonoAnuarios.setAttribute('aria-invalid', String(abonoInvalido));
        const sinAbono = anuarios > 0 && !abonoInvalido && abono === 0;
        document.getElementById('bloqueMotivoSinAbono').hidden = !sinAbono;
        motivoSinAbono.disabled = !sinAbono;
        motivoSinAbono.required = sinAbono;
        importePago = abonoInvalido ? 0 : cuadros + abono;
        document.getElementById('importePagoAhora').textContent = abonoInvalido ? '—' : 'S/ ' + (importePago / 100).toFixed(2);
        document.getElementById('filaSaldoAnuarios').hidden = anuarios === 0 || abonoInvalido;
        document.getElementById('saldoAnuariosCompra').textContent = 'S/ ' + ((anuarios - abono) / 100).toFixed(2);
        actualizarBotonPago();
    }

    function actualizarBotonPago() {
        const esYape = panelPago.querySelector('[name="medioPagoPrueba"]:checked').value === 'yape';
        const pagaConYape = esYape && importePago > 0;
        const tieneWhatsApp = Boolean(catalogosCompra[proveedorInput.value]?.whatsapp);
        document.getElementById('pagoCompraYape').hidden = !pagaConYape;
        const codigoSeguridad = document.getElementById('codigoSeguridadYape');
        codigoSeguridad.disabled = !pagaConYape;
        codigoSeguridad.required = pagaConYape;
        document.getElementById('avisoWhatsAppProveedor').hidden = !pagaConYape || tieneWhatsApp;
        botonGuardarPago.hidden = pagaConYape && !yapeVerificado.checked;
        botonGuardarPago.disabled = abonoInvalido;
        botonGuardarPago.textContent = pagaConYape && tieneWhatsApp ? 'Abrir mensaje' : 'Guardar compra';
    }

    yapeVerificado.addEventListener('change', actualizarBotonPago);
    abonoAnuarios.addEventListener('input', function () {
        yapeVerificado.checked = false;
        actualizarImportesPago();
    });

    const numeroYape = document.getElementById('numeroYapeProveedor');
    const estadoCopiarYape = document.getElementById('estadoCopiarYape');

    document.getElementById('copiarNumeroYape').addEventListener('click', async function () {
        try {
            if (navigator.clipboard) {
                await navigator.clipboard.writeText(numeroYape.value);
            } else {
                numeroYape.focus();
                numeroYape.select();
                numeroYape.setSelectionRange(0, numeroYape.value.length);
                if (!document.execCommand('copy')) throw new Error();
            }
            estadoCopiarYape.textContent = 'Número copiado. Pégalo en Yape.';
        } catch {
            numeroYape.focus();
            numeroYape.select();
            estadoCopiarYape.textContent = 'Mantén pulsado el número para copiarlo.';
        }
    });

    formCompra.addEventListener('submit', function (evento) {
        if (guardarCompra) {
            prepararProductos();
            return;
        }

        evento.preventDefault();
        if (!proveedorInput.value || productosCompra.length === 0) {
            mostrarAviso('Selecciona un proveedor y agrega al menos un producto.');
            return;
        }
        const fichas = catalogosCompra[proveedorInput.value]?.productos;
        if (!fichas || productosCompra.some(producto => !fichas[producto.codigoCatalogo])) {
            mostrarAviso('El proveedor o sus productos cambiaron. Revisa la lista antes de pagar.');
            return;
        }

        document.getElementById('totalPagoCompra').textContent = totalCompra.textContent;
        yapeVerificado.checked = false;
        errorPago.hidden = true;
        abonoAnuarios.value = '';
        motivoSinAbono.value = '';
        actualizarImportesPago();
        document.getElementById('qrYapeProveedor').hidden = proveedorInput.value !== 'PRV-TEST';
        estadoCopiarYape.textContent = '';
        panelPago.showModal();
    });

    panelPago.querySelectorAll('[name="medioPagoPrueba"]').forEach(function (opcion) {
        opcion.addEventListener('change', function () {
            const esYape = opcion.value === 'yape';
            document.getElementById('pagoCompraTransferencia').hidden = esYape;
            actualizarBotonPago();
        });
    });

    document.getElementById('volverPagoCompra').addEventListener('click', function () {
        panelPago.close();
    });

    botonGuardarPago.addEventListener('click', async function () {
        const medio = panelPago.querySelector('[name="medioPagoPrueba"]:checked').value;
        if (abonoInvalido || !formCompra.reportValidity()) return;
        if (medio === 'yape' && importePago > 0 && !yapeVerificado.checked) return;
        if (medio !== 'yape' || importePago === 0 || !catalogosCompra[proveedorInput.value]?.whatsapp) {
            guardarCompra = true;
            formCompra.requestSubmit();
            guardarCompra = false;
            return;
        }

        const ventanaWhatsApp = window.open('about:blank', '_blank');
        if (ventanaWhatsApp) ventanaWhatsApp.opener = null;
        botonGuardarPago.disabled = true;
        errorPago.hidden = true;
        prepararProductos();

        try {
            const respuesta = await fetch(formCompra.action, { method: 'POST', body: new FormData(formCompra) });
            const destino = new URL(respuesta.url);
            if (!respuesta.ok || destino.searchParams.get('registro') !== 'exito') {
                throw new Error(destino.searchParams.get('error') || 'No se pudo confirmar el registro de la compra.');
            }

            const html = await respuesta.text().catch(function () { return ''; });
            const pagina = new DOMParser().parseFromString(html, 'text/html');
            const urlMensaje = pagina.querySelector('.enlace-whatsapp-compra[href]')?.href;
            const confirmacion = document.getElementById('confirmacionCompra');
            const enlace = confirmacion.querySelector('.enlace-whatsapp-compra');
            enlace.hidden = !urlMensaje;
            if (urlMensaje) enlace.href = urlMensaje;

            window.history.replaceState(null, '', destino.href);
            panelPago.close();
            botonCancelar.click();
            confirmacion.hidden = false;
            confirmacion.focus();
            botonGuardarPago.disabled = false;

            if (ventanaWhatsApp && !ventanaWhatsApp.closed) {
                if (urlMensaje) ventanaWhatsApp.location.replace(urlMensaje);
                else ventanaWhatsApp.close();
            }
        } catch (error) {
            if (ventanaWhatsApp && !ventanaWhatsApp.closed) ventanaWhatsApp.close();
            errorPago.textContent = error.message;
            errorPago.hidden = false;
            botonGuardarPago.disabled = false;
        }
    });


    function mostrarDatosProveedor() {
        const opcion = proveedorInput.selectedOptions[0];
        rucProveedor.value = opcion?.dataset.ruc || '';
        telefonoProveedor.value = opcion?.dataset.telefono || '';
    }

    proveedorInput.addEventListener('change', function () {
        if (productosCompra.length > 0) {
            this.value = proveedorElegido;
            mostrarAviso('Quita los productos de la compra antes de cambiar de proveedor.');
            return;
        }
        proveedorElegido = this.value;
        mostrarDatosProveedor();
        buscarProducto.value = '';
        modeloSeleccionado.value = '';
        productoElegido.textContent = '';
        mostrarCatalogo();
    });

    botonAgregar.addEventListener('click', function () {
        const codigoCatalogo = modeloSeleccionado.value;
        const idProveedor = proveedorInput.value;
        const cantidad = Number(cantidadInput.value);
        const precioCompra = Number(precioInput.value);

        if (!catalogosCompra[idProveedor]?.productos[codigoCatalogo]) {
            mostrarAviso('Selecciona un producto de su catálogo.');
            return;
        }
        if (idProveedor === '') {
            mostrarAviso('Seleccione un proveedor.');
            return;
        }

        if (!Number.isInteger(cantidad) || cantidad <= 0) {
            mostrarAviso('Ingrese una cantidad válida.');
            return;
        }

        if (!precioInput.value || !Number.isFinite(precioCompra) || precioCompra <= 0 || !precioInput.checkValidity()) {
            mostrarAviso('Ingrese un precio de compra válido.');
            return;
        }

        const subtotal = cantidad * precioCompra;
            productosCompra.push({
                codigoCatalogo: codigoCatalogo,
                nombre: productoElegido.textContent,
                cantidad: cantidad,
                precioCompra: precioCompra,
                subtotal: subtotal
            });
            mostrarProductos();

            buscarProducto.value = '';
            modeloSeleccionado.value = '';
            productoElegido.textContent = '';
            cantidadInput.value = '';
            precioInput.value = '';
            mostrarCatalogo();
        });


    botonCancelar.addEventListener('click', function () {

        productosCompra = [];

        listaProductos.innerHTML = '';

        totalCompra.textContent =
            'S/ 0.00';


        buscarProducto.value = '';
        modeloSeleccionado.value = '';
        cantidadInput.value = '';
        precioInput.value = '';
        proveedorInput.value = '';
        proveedorElegido = '';
        productoElegido.textContent = '';
        rucProveedor.value = '';
        telefonoProveedor.value = '';

        document.getElementById('observacion').value = '';
        actualizarBotonCancelar();
        mostrarCatalogo();
        });

    function mostrarCatalogo() {
        const catalogo = catalogosCompra[proveedorInput.value];
        const productos = Object.entries(catalogo?.productos || {});
        const texto = buscarProducto.value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim();
        const estado = document.getElementById('estadoCatalogoCompra');

        sugerenciasProductos.replaceChildren();
        buscarProducto.disabled = productos.length === 0;
        sugerenciasProductos.hidden = true;
        if (!proveedorInput.value) {
            estado.textContent = 'Selecciona un proveedor para ver su catálogo.';
            return;
        }
        if (!productos.length) {
            estado.textContent = 'Este proveedor todavía no tiene productos en su catálogo.';
            return;
        }

        const coincidencias = productos.filter(function ([codigo, ficha]) {
            const descripcion = (ficha.nombre + ' ' + ficha.serie + ' ' + ficha.nivel + ' ' + codigo)
                .toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
            return descripcion.includes(texto);
        });
        estado.textContent = coincidencias.length ? coincidencias.length + ' productos disponibles' : 'No encontramos productos con esa búsqueda.';
        sugerenciasProductos.hidden = coincidencias.length === 0;

        coincidencias.forEach(function ([codigo, ficha]) {
            const boton = document.createElement('button');
            boton.type = 'button';
            boton.className = 'ficha-catalogo-compra';
            const imagen = document.createElement('img');
            imagen.src = ficha.imagen;
            imagen.alt = '';
            imagen.loading = 'lazy';
            const nombre = document.createElement('strong');
            nombre.textContent = ficha.nombre;
            const descripcion = document.createElement('span');
            descripcion.textContent = ficha.serie + (ficha.pagina ? ' · Pág. ' + ficha.pagina : '');
            boton.append(imagen, nombre, descripcion);
            boton.setAttribute('aria-pressed', String(modeloSeleccionado.value === codigo));
            boton.addEventListener('click', function () {
                modeloSeleccionado.value = codigo;
                productoElegido.textContent = ficha.nombre + ' · ' + descripcion.textContent;
                sugerenciasProductos.querySelectorAll('button').forEach(function (fichaBoton) {
                    fichaBoton.setAttribute('aria-pressed', String(fichaBoton === boton));
                });
                cantidadInput.value = '1';
                precioInput.value = ficha.precioCompra ?? '';
                cantidadInput.focus();
            });
            sugerenciasProductos.append(boton);
        });
    }

    buscarProducto.addEventListener('input', mostrarCatalogo);
    buscarProducto.addEventListener('keydown', function (evento) {
        if (evento.key === 'Enter') evento.preventDefault();
    });
    mostrarCatalogo();

    // Actualizar proveedores y fichas sin borrar el carrito ni el pago en curso.
    seguirCatalogo(async function () {
        if (panelPago.open || guardarCompra) return false;
        const vista = await leerVistaCatalogo();
        const lista = vista.getElementById('proveedor');
        const datos = vista.getElementById('datosCatalogosCompra');
        if (!lista || !datos || panelPago.open || guardarCompra) return false;

        const id = proveedorInput.value;
        const anterior = JSON.stringify(catalogosCompra[id]);
        catalogosCompra = JSON.parse(datos.textContent);
        if (proveedorInput.innerHTML !== lista.innerHTML) {
            const opcionAnterior = proveedorInput.selectedOptions[0];
            const disponible = Array.from(lista.options).some(opcion => opcion.value === id);
            proveedorInput.innerHTML = lista.innerHTML;
            if (!disponible && productosCompra.length && opcionAnterior) proveedorInput.add(opcionAnterior);
            proveedorInput.value = disponible || productosCompra.length ? id : '';
            proveedorElegido = proveedorInput.value;
            mostrarDatosProveedor();
        }
        if (anterior !== JSON.stringify(catalogosCompra[proveedorInput.value])) {
            if (!catalogosCompra[proveedorInput.value]?.productos[modeloSeleccionado.value]) {
                modeloSeleccionado.value = '';
                productoElegido.textContent = '';
            }
            mostrarCatalogo();
        }
        return true;
    });

    function prepararProductos(){
        productosInput.value = JSON.stringify(productosCompra);
    }

    function actualizarBotonCancelar() {

        if (productosCompra.length > 0) {
            botonCancelar.style.display = 'block';
        } else {
            botonCancelar.style.display = 'none';
        }

    }
    
    function mostrarProductos() {

        listaProductos.innerHTML = '';

         productosCompra.forEach(function (producto, indice) {

            const fila = document.createElement('tr');

            fila.innerHTML = `
                <td></td>
                <td>${producto.cantidad}</td>
                <td>S/ ${producto.precioCompra.toFixed(2)}</td>
                 <td>S/ ${producto.subtotal.toFixed(2)}</td>
                 <td>
                    <button type="button" class="boton-eliminar-producto btn btn-sm accion-ishume btn-outline-danger"
                    data-indice="${indice}">
                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i> Quitar
                    </button>
                </td>
            `;

            fila.cells[0].textContent = producto.nombre;
            listaProductos.appendChild(fila);

        });

        calcularTotal();
        actualizarBotonCancelar();

        const botonesEliminar =document.querySelectorAll('.boton-eliminar-producto');

        botonesEliminar.forEach(function (boton) {

            boton.addEventListener('click', function () {

                const indice = parseInt(this.dataset.indice);
                productosCompra.splice(indice, 1);
                mostrarProductos();
            });
        });

        
    }

    function calcularTotal() {
        let total = 0;

        productosCompra.forEach(function (producto) {

            total += producto.subtotal;

        });

        totalCompra.textContent = 'S/ ' + total.toFixed(2);
    }
    
    
});
