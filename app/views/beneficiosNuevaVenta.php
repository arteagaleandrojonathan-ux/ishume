<dialog id="panelBeneficiosAlumnos" class="dialogo-pagos subpanel-ishume" aria-labelledby="tituloBeneficiosAlumnos">
    <div class="distribucion-pagos">
        <header class="cabecera-subpanel">
            <h2 id="tituloBeneficiosAlumnos" class="m-0">Beneficios por alumno</h2>
        </header>
        <div class="cuerpo-pagos">
            <p class="small text-body-secondary mb-2">Asigna los productos de la venta y elige un beneficio por alumno.</p>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <?php if ($beneficios['promo']): ?>
                    <span class="badge text-bg-light">Combo · Cuadro a S/ <?= number_format($beneficios['promo']['precio'] / 100, 2) ?> + anuario</span>
                <?php endif; ?>
                <?php if ($beneficios['provincia']): ?>
                    <span class="badge text-bg-light"><?= htmlspecialchars($beneficios['provincia']['nombre']) ?> · S/ <?= number_format($beneficios['provincia']['valor'] / 100, 2) ?> por alumno</span>
                <?php endif; ?>
            </div>
            <div id="alumnosNuevaVenta" class="d-grid gap-2"></div>
            <p id="estadoBeneficiosAlumnos" class="small mt-2 mb-0" role="status" hidden></p>
            <div id="recuperarAlumnoVenta" class="mt-3" hidden>
                <label for="agregarBeneficioAlumno" class="form-label">Agregar alumno</label>
                <select id="agregarBeneficioAlumno" class="form-select form-select-sm"></select>
            </div>
        </div>
        <footer class="pie-subpanel">
            <button type="button" id="cerrarBeneficiosAlumnos" class="btn btn-sm accion-ishume btn-ishume">Aplicar y volver</button>
        </footer>
    </div>
</dialog>

<template id="plantillaBeneficioAlumno">
    <div class="fila-beneficio-alumno border rounded p-2">
        <div class="campo-nombre-alumno"><span class="d-block small text-body-secondary">Alumno</span><strong data-alumno-nombre></strong></div>
        <div data-producto-alumno="cuadro"><span class="d-block small text-body-secondary">Cuadro</span></div>
        <div data-producto-alumno="anuario"><span class="d-block small text-body-secondary">Anuario</span></div>
        <label>
            Beneficio
            <select class="form-select form-select-sm" data-alumno-campo="beneficio">
                <option value="ninguno">Sin beneficio</option>
                <?php if ($beneficios['provincia']): ?>
                    <option value="provincia">Descuento de <?= htmlspecialchars($beneficios['provincia']['nombre']) ?></option>
                <?php endif; ?>
                <?php if ($beneficios['promo']): ?>
                    <option value="combo" disabled>Combo cuadro + anuario</option>
                <?php endif; ?>
            </select>
        </label>
        <div class="d-flex align-items-center justify-content-between gap-2">
            <strong class="text-nowrap" data-total-alumno>—</strong>
            <button type="button" class="btn btn-sm btn-outline-danger" data-quitar-alumno aria-label="Quitar alumno" title="Quitar alumno">
                <span aria-hidden="true">×</span>
            </button>
        </div>
    </div>
</template>
