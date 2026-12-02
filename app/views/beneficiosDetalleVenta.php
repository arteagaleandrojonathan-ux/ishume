<section class="seccion-productos-venta" id="beneficiosRegistrados" aria-labelledby="tituloBeneficiosRegistrados">
    <div class="titulo-productos-venta">
        <h2 id="tituloBeneficiosRegistrados">Beneficios por alumno</h2>
    </div>

    <?php if ($avisoBeneficios): ?>
        <p class="alert alert-<?= escaparDetalle($avisoBeneficios[0]) ?> mx-3 my-2" role="status"><?= escaparDetalle($avisoBeneficios[1]) ?></p>
    <?php endif; ?>
    <?php if ($ventaVigente && !$permiteCambiarBeneficios && !$venta['BeneficiosVencidosEn']): ?>
        <p class="text-body-secondary small mx-3 my-2">Terminó el plazo para elegir beneficios.</p>
    <?php endif; ?>

    <?php if ($alumnosBeneficios): ?>
        <?php
        $provinciaBeneficio = $beneficiosDisponibles['provincia'] ?? null;
        $etiquetasBeneficio = ['ninguno' => 'Sin beneficio', 'provincia' => 'Descuento provincial', 'combo' => 'Combo cuadro + anuario'];
        if ($provinciaBeneficio) {
            $etiquetasBeneficio['provincia'] = 'Descuento de ' . $provinciaBeneficio['nombre'] . ' · S/ ' . number_format($provinciaBeneficio['valor'] / 100, 2);
        }
        ?>
        <form method="post" action="<?= escaparDetalle($urlBeneficios) ?>">
            <input type="hidden" name="token" value="<?= escaparDetalle($tokenBeneficios) ?>">
            <input type="hidden" name="revision" value="<?= hash('sha256', serialize($alumnosBeneficios)) ?>">
            <div class="tabla-detalle-scroll">
                <table class="tabla-detalle-venta">
                    <thead><tr><th scope="col">Alumno</th><th scope="col">Cuadro</th><th scope="col">Anuario</th><th scope="col">Beneficio</th><th scope="col">Total</th></tr></thead>
                    <tbody>
                        <?php foreach ($alumnosBeneficios as $idAlumno => $alumno): ?>
                            <?php
                            $productosAlumno = $alumno['productos'];
                            $opciones = ['ninguno' => true, 'provincia' => !empty($beneficiosDisponibles['provincia']),
                                'combo' => !empty($beneficiosDisponibles['promo']) && isset($productosAlumno['cuadro'], $productosAlumno['anuario'])];
                            ?>
                            <tr>
                                <td class="fw-semibold"><?= escaparDetalle($alumno['nombre']) ?></td>
                                <?php foreach (['cuadro', 'anuario'] as $tipo): ?>
                                    <td>
                                        <?php if (isset($productosAlumno[$tipo])): ?>
                                            <?= escaparDetalle($productosAlumno[$tipo]['NombreMaterial']) ?>
                                        <?php else: ?>
                                            <span class="text-body-secondary">No tiene</span>
                                            <?php if ($puedeAgregarProducto): ?>
                                                <a class="btn btn-sm accion-ishume btn-neutro-ishume ms-1"
                                                    aria-label="Agregar <?= $tipo ?> a <?= escaparDetalle($alumno['nombre']) ?>"
                                                    href="index.php?opcion=agregarAlumnoVenta&amp;idVenta=<?= urlencode($idVenta) ?>&amp;alumno=<?= $idAlumno ?>&amp;tipo=<?= $tipo ?>">+</a>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                                <td>
                                    <?php if ($editaBeneficios): ?>
                                        <select class="form-select form-select-sm" name="beneficios[<?= $idAlumno ?>]"
                                            aria-label="Beneficio de <?= escaparDetalle($alumno['nombre']) ?>">
                                            <?php foreach ($opciones as $opcion => $disponible): ?>
                                                <?php if ($disponible || $alumno['beneficio'] === $opcion): ?>
                                                    <option value="<?= $opcion ?>" <?= $alumno['beneficio'] === $opcion ? 'selected' : '' ?>><?= escaparDetalle($etiquetasBeneficio[$opcion]) ?></option>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php else: ?>
                                        <?= escaparDetalle($etiquetasBeneficio[$alumno['beneficio']]) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="text-nowrap">S/ <?= number_format($alumno['total'] / 100, 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($editaBeneficios): ?>
                <div class="d-flex justify-content-end p-3">
                    <button type="submit" class="btn btn-sm accion-ishume btn-ishume">Guardar beneficios</button>
                </div>
            <?php endif; ?>
        </form>
    <?php endif; ?>
</section>
