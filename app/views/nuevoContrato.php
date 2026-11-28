<?php
$esEvento = $esEvento ?? false;
$esInstitucionPedido = ($pedidoContrato['TipoSolicitud'] ?? '') === 'INSTITUCION';
?>
    <section class="contenedor-contrato">
    <nav class="selector-tipo-contrato" aria-label="Tipo de contrato">
        <a href="index.php?opcion=nuevoContrato" <?= $esEvento ? '' : 'aria-current="page"' ?>>Colegio</a>
        <a href="index.php?opcion=nuevoContratoEvento" <?= $esEvento ? 'aria-current="page"' : '' ?>>Evento</a>
    </nav>
    <form id="formularioContrato">
        <!-- ESPACIO RESERVADO PARA EL BANNER OFICIAL DE ISHUME -->
        <div class="banner-contrato">
                <img src="img/banner_ishume.png" alt="Banner de ISHUME" width="1923" height="456">
                <input type="hidden" id="token" name="token" value="<?= htmlspecialchars($tokenContrato) ?>">
                <input type="hidden" name="TipoContrato" value="<?= $esEvento ? 'evento' : 'colegio' ?>">
                <?php if ($pedidoContrato): ?>
                    <input type="hidden" name="idSolicitud" value="<?= (int)$idSolicitud ?>">
                <?php endif; ?>
        </div>

        <?php if ($pedidoContrato): ?>
            <section class="seccion-contrato">
                <p>Completa el contrato del pedido COT-<?= str_pad((string)$idSolicitud, 5, '0', STR_PAD_LEFT) ?>.</p>
                <a href="index.php?opcion=productosPorComprar&amp;solicitud=<?= (int)$idSolicitud ?>">Ver solicitud</a>
            </section>
        <?php endif; ?>

        <!--  DATOS DEL CLIENTE-->
        <section class="seccion-contrato">
            <h2>Datos del cliente</h2>

            <div class="fila">

                <div class="campo">
                    <label for="Nombre">Nombre</label>
                    <div class="input-con-estado">                        
                        <input type="text" class="estadoDatos" id="Nombre" name="Nombre" maxlength="50" value="<?= htmlspecialchars($nombrePedido[0] ?? '') ?>" required>
                        <p id="EstadoGeneral" class="checks" ></p>
                    </div>
                </div>

                <div class="campo">
                    <label for="Apellidos">Apellidos</label>
                    <div class="input-con-estado">        
                        <input type="text" class="estadoDatos" id="Apellidos" name="Apellidos" maxlength="50" value="<?= htmlspecialchars($nombrePedido[1] ?? '') ?>" required>
                        <p id="EstadoGeneral" class="checks" ></p>
                    </div>
                </div>

            </div>

            <div class="fila">

                <?php if (!$esEvento): ?>
                <div class="campo">
                    <label for="Testigo">Testigo</label>
                    <div class="input-con-estado">                        
                        <input type="text" class="estadoDatos" id="Testigo" name="Testigo" maxlength="100">
                        <p id="EstadoGeneral" class="checks" ></p>
                    </div>
                </div>
                <?php endif; ?>

                <div class="campo">
                    <label for="TipoDOI">Tipo de DOI</label>

                    <select id="TipoDOI" name="TipoDOI">
                        <option value=""> Seleccione un tipo </option>
                        <option value="DNI"> DNI </option>
                        <option value="RUC"> RUC </option>
                        <option value="CE"> Carné de Extranjería </option>
                    </select>
                </div>

            </div>

            <div class="fila">
                <div class="campo">
                    <label for="NumDOI">Número de DOI</label>
                    <div class="input-con-estado">                        
                        <input type="text" class="estadoDatos" id="NumDOI" name="NumDOI">
                        <p id="EstadoGeneral" class="checks" ></p>
                    </div>
                </div>

                <div class="campo">
                    <label for="Telefono">Teléfono</label>
                    <div class="input-con-estado">                        
                        <input type="tel" class="estadoDatos" id="Telefono" name="Telefono" inputmode="numeric" maxlength="9"
                            value="<?= htmlspecialchars($pedidoContrato['Telefono'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <p id="EstadoGeneral" class="checks" ></p>
                    </div>
                </div>

                <div class="campo">
                    <label for="Correo">Email</label>
                    <div class="input-con-estado">                        
                        <input type="email" class="estadoDatos" id="Correo" name="Correo" maxlength="100">
                        <p id="EstadoGeneral" class="checks" ></p>
                    </div>
                </div>

                <div class="campo">
                    <label for="Direccion-cliente">Direccion</label>
                    <div class="input-con-estado">                        
                        <input type="text" class="estadoDatos" id="Direccion-cliente" name ="DireccionCliente" maxLength="200">
                        <p id="EstadoGeneral" class="checks" ></p>
                    </div>
                </div>

            </div>
        </section>


        <!-- ==============================
             DATOS DEL COLEGIO
        =============================== -->
        <?php if (!$esEvento): ?>
        <section class="seccion-contrato">
            <h2><?= $esInstitucionPedido ? 'Datos del instituto' : 'Datos del colegio' ?></h2>

            <div class="fila fila-colegio">
                <div class="campo">
                    <label for="buscarColegio"><?= $esInstitucionPedido ? 'Instituto' : 'Colegio o institución' ?></label>
                    <input type="text" id="buscarColegio" name="buscarColegio"
                        data-tipo-entidad="<?= $esInstitucionPedido ? 'INSTITUCION' : ($pedidoContrato ? 'COLEGIO' : '') ?>"
                        placeholder="Escribe el nombre de la institución" autocomplete="off" value="<?= htmlspecialchars($pedidoContrato['Colegio'] ?? '') ?>">
                    <div id="resultadosColegios" class="resultados-colegios"></div>
                    <input type="hidden" id="idColegio" name="idColegio" value="<?= htmlspecialchars($pedidoContrato['idColegio'] ?? '') ?>">
                    <p id="estadoColegio" class="estado-colegio">
                        <?php if ($pedidoContrato && !$pedidoContrato['idColegio']): ?>
                            <?= $esInstitucionPedido ? 'Busca o agrega el instituto para vincularlo al contrato.' : 'Busca o agrega este colegio para vincularlo al contrato.' ?>
                        <?php endif; ?>
                    </p>
                </div>
                <?php if (!$esInstitucionPedido): ?>
                <div class="campo">
                    <label for="GradoSeccion">Grado y sección</label>
                    <input type="text" id="GradoSeccion" name="GradoSeccion" maxlength="80" placeholder="Ej. 1.º A, 6.º B o Superior" value="<?= htmlspecialchars($pedidoContrato['GradoSeccion'] ?? '') ?>">
                </div>
                <?php endif; ?>
            </div>

        </section>


        <?php endif; ?>

        <!-- ==============================
             DATOS DEL CONTRATO
        =============================== -->
        <section class="seccion-contrato-detalle">
            <h2>Detalles del contrato </h2>

            <div class="campo">
                <label for="Evento">Evento</label>
                <div class="input-con-estado">
                    <input type="text" class="estadoDatos" id="Evento" name="Evento" maxlength="150" <?= $esEvento ? 'placeholder="Ej. Boda, quinceañera o cumpleaños"' : '' ?> required>
                    <p id="EstadoGeneral" class="checks" ></p>
                </div>
            </div>

            <div class="campo">
                <label for="Servicio"> Servicio </label>
                <div class="input-con-estado">
                    <input type="text" class="estadoDatos" id="Servicio" name="Servicio" maxlength="150" required>
                    <p id="EstadoGeneral" class="checks" ></p>
                </div>
            </div>

            <div class="fila">

                <div class="campo">
                    <label for="FechaEvento"> Fecha del evento </label>
                    <div class="input-con-estado">
                        <input type="date" class="estadoDatos" id="FechaEvento" name="FechaEvento" required>
                        <p id="EstadoGeneral" class="checks" ></p>
                    </div>
                </div>
            </div>

            <div class="campo">
                <label for="Direccion"> Dirección </label>
                <div class="input-con-estado">
                    <input type="text" class="estadoDatos" id="Direccion" name="Direccion" maxlength="200" required>
                    <p id="EstadoGeneral" class="checks" ></p>
                </div>
            </div>

            <div class="fila">
                <div class="campo">
                    <label for="idProvincia"> Provincia</label>

                    <div class="select-con-estado">
                        <select id="idProvincia" name="idProvincia" class="provincia-select">

                            <option value=""> Seleccione una provincia </option>

                            <?php foreach($Provincias as $provincia): ?>
                                <option value="<?= htmlspecialchars($provincia['idProvincia']) ?>">
                                    <?= htmlspecialchars($provincia['NomProvincia']) ?>
                                </option>
                            <?php endforeach; ?>
                             
                        </select>
                        <p id="estadoprovincia" class="estado"></p>
                     </div>

                </div>


                <div class="campo">

                    <label for="idDistrito"> Distrito</label>

                    <div class="select-con-estado">
                        <select id="idDistrito" name="idDistrito">
                            <option value=""> Seleccione un distrito </option>
                        </select>
                        <p id="estadodistrito" class="estado"></p>
                    </div>

                </div>
                       
            </div>
                            
        </section>


        <?php if ($esEvento): ?>
            <section class="seccion-contrato-detalle">
                <div class="campo">
                    <label for="MontoEvento">Precio del evento (S/)</label>
                    <input type="number" id="MontoEvento" name="MontoEvento" min="0.01" max="99999999.99" step="0.01" required>
                </div>
            </section>
        <?php endif; ?>

        <section class="seccion-contrato-detalle">
            <div class="campo campo-condiciones">
                <label for="Condiciones">Condiciones del contrato (opcional)</label>
                <textarea id="Condiciones" name="Condiciones" rows="4" placeholder="Escribe los acuerdos o condiciones del servicio"></textarea>
            </div>
        </section>

        <!-- ==============================
             ACCIONES
        =============================== -->
        <div class="acciones-contrato">
            <button type="submit" id="btnRegistrarContrato" class="boton-principal btn btn-sm accion-ishume btn-ishume">
                Registrar contrato
            </button>
        
            <a href="index.php?opcion=contratos" class="btn btn-sm accion-ishume btn-neutro-ishume accion-volver">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <span>Volver</span>
            </a>
        </div>                        
    </form>                   
    </section>
                           <!--MODAL PARA CONFIRMAR SI QUIERES AVANZAR CON LAS VENTAS O NO  -->
        <?php if (!$esEvento): ?>
        <div id="modalContinuarVenta" class="modal-continuar-venta">
            <div class="contenido-modal-venta subpanel-ishume">
                <header class="cabecera-subpanel mb-3">
                    <h2 class="mb-0">Contrato registrado</h2>
                </header>
                <p>¿Quieres registrar la venta ahora?</p>
                <div class="acciones-modal-venta pie-subpanel">
                    <a href="#" id="btnContinuarVenta" class="btn btn-sm accion-ishume btn-ishume">
                        Continuar con la venta
                    </a>
                    <button type="button" id="btnMasTarde" class="btn btn-sm accion-ishume btn-neutro-ishume">
                        Más tarde
                    </button>

                </div>                   
            </div>

        </div>                                         

    <!-- ==============================
         MODAL NUEVO COLEGIO
    =============================== -->

    <div id="modalColegio" class="modal-colegio">

        <div class="contenido-colegio subpanel-ishume">

            <header class="cabecera-subpanel mb-3">
                <h2 class="mb-0"><?= $esInstitucionPedido ? 'Nuevo instituto' : 'Nuevo colegio' ?></h2>
            </header>
            <div class="campo">
                <label for="NombreColegio"><?= $esInstitucionPedido ? 'Nombre del instituto' : 'Nombre del colegio' ?></label>
                <input type="text" class="form-control" id="NombreColegio" name="NombreColegio" maxlength="150">
            </div>

            <p id="errorColegioNuevo" class="error-modal"></p>                   
            
            <div class="acciones-colegio pie-subpanel">
                <button type="button" id="btnCancelarColegio" class="boton-cancelar btn btn-sm accion-ishume btn-neutro-ishume">
                    Cancelar
                </button>
                <button type="button" id="btnRegistrarColegio" class="boton-principal btn btn-sm accion-ishume btn-ishume">
                    <?= $esInstitucionPedido ? 'Registrar instituto' : 'Registrar colegio' ?>
                </button>
            </div>

        </div>

    </div>
    

    

    <?php endif; ?>
    <script src="js/contratos.js"></script>
