
<div class="modal-baja" id="modalBaja">

    <div class="contenido-baja subpanel-ishume">

        <div class="cabecera-baja cabecera-subpanel">

            <h2>Dar de baja producto</h2>

            <button type="button"
                    id="cerrarModalBaja" aria-label="Cerrar" title="Cerrar"
                    class="cerrar-baja btn btn-sm accion-ishume btn-neutro-ishume accion-icono">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>

        </div>

        <form method="POST"
              action="index.php?opcion=baja"
              id="formBajaInventario">

            <input type="hidden"
                   name="idModelo"
                   id="idModeloBaja">

            <div class="informacion-baja">

                <p>
                    <strong>Modelo:</strong>
                    <span id="nombreModeloBaja"></span>
                </p>

                <p>
                    <strong>Stock actual:</strong>
                    <span id="stockActualBaja"></span>
                </p>

            </div>

            <div class="campo-baja">

                <label for="cantidadBaja">
                    Cantidad a retirar
                </label>

                <input class="form-control" type="number"
                       name="Cantidad"
                       id="cantidadBaja"
                       min="1"
                       step="1">

                <span class="mensaje-error"
                      id="errorCantidadBaja"></span>

            </div>

            <div class="campo-baja">

                <label for="motivoBaja">
                    Motivo de la baja
                </label>

                <textarea class="form-control" name="Motivo"
                          id="motivoBaja"
                          maxlength="500"
                          placeholder="Especifique el motivo de la baja..."></textarea>

                <span class="mensaje-error"
                      id="errorMotivoBaja"></span>

            </div>

            <div class="acciones-baja pie-subpanel">

                <button type="submit"
                        class="boton-confirmar-baja btn btn-sm accion-ishume btn-outline-danger">
                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i> Dar de baja
                </button>

            </div>

        </form>

    </div>

</div>
