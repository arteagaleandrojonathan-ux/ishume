<?php if (!$lista): ?>
    <p class="text-body-secondary mb-0">No hay contratos para mostrar.</p>
<?php else: ?>
    <div class="table-responsive lista-obsequios-desplazable" tabindex="0" role="region"
        aria-label="<?= $pestana === 'resumen' ? 'Tabla de obsequios por contrato' : 'Tabla de obsequios por aula' ?>">
        <table class="table table-sm align-middle mb-0 tabla-listado-obsequios">
            <thead class="table-light">
                <tr>
                    <th scope="col"><?= $pestana === 'resumen' ? 'Colegio, institución o evento' : 'Colegio' ?></th>
                    <th scope="col">Aula</th>
                    <th scope="col">WhatsApp del coordinador</th>
                    <th scope="col" class="text-end">Alumnos</th>
                    <th scope="col" class="text-end">Cuadro foto firma</th>
                    <th scope="col" class="text-end">Placa</th>
                    <th scope="col">Estado</th>
                    <?php if ($mostrarGestion): ?>
                        <th scope="col"><span class="visually-hidden">Acción</span></th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($lista as $contrato): ?>
                    <?php [$tono, $etiqueta] = $etiquetasEstado[$marcarNoCumple ? 'no-cumple' : $contrato['bandeja']]; ?>
                    <tr id="obsequio-<?= $esc($contrato['id']) ?>"
                        <?= $seleccionado && $seleccionado['id'] === $contrato['id'] ? 'class="fila-obsequio-activa"' : '' ?>>
                        <th scope="row" class="fw-semibold text-break"><?= $esc($contrato['colegio']) ?></th>
                        <td>
                            <span class="d-block"><?= $esc($contrato['grado'] ?: '—') ?></span>
                            <a class="link-secondary small" href="index.php?opcion=verContrato&amp;idContrato=<?= urlencode($contrato['id']) ?>">Contrato</a>
                        </td>
                        <td class="text-nowrap">
                            <?php if ($contrato['whatsapp']): ?>
                                <a class="link-success link-underline-opacity-50" href="https://wa.me/<?= $esc($contrato['whatsapp']) ?>"
                                    target="_blank" rel="noopener noreferrer">
                                    <i class="fa-brands fa-whatsapp" aria-hidden="true"></i> <?= $esc($contrato['telefono']) ?>
                                </a>
                            <?php else: ?>
                                <?= $esc($contrato['telefono'] ?: '—') ?>
                            <?php endif; ?>
                        </td>
                        <td class="text-end"><?= $contrato['alumnos'] ?? '—' ?></td>
                        <td class="text-end"><?= $contrato['cuadrosFotoFirma'] ?: '—' ?></td>
                        <td class="text-end"><?= $contrato['bandeja'] === 'revisar' ? 'Por consultar' : ($contrato['placas'] ?: '—') ?></td>
                        <td><span class="badge rounded-pill text-bg-<?= $esc($tono) ?>"><?= $esc($etiqueta) ?></span></td>
                        <?php if ($mostrarGestion): ?>
                            <td class="text-end">
                                <a class="btn btn-sm accion-ishume btn-neutro-ishume" aria-haspopup="dialog" aria-label="Gestionar <?= $esc($contrato['id']) ?>"
                                    href="<?= $esc($url) ?>&amp;estado=<?= $esc($pestana) ?>&amp;idContrato=<?= urlencode($contrato['id']) ?>">Gestionar</a>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <?php if (!$marcarNoCumple): ?>
                <tfoot class="table-light">
                    <tr class="fw-semibold">
                        <th scope="row" colspan="4">Total en esta vista</th>
                        <td class="text-end"><?= array_sum(array_column($lista, 'cuadrosFotoFirma')) ?></td>
                        <td class="text-end"><?= array_sum(array_column($lista, 'placas')) ?></td>
                        <td<?= $mostrarGestion ? ' colspan="2"' : '' ?>></td>
                    </tr>
                </tfoot>
            <?php endif; ?>
        </table>
    </div>
<?php endif; ?>
