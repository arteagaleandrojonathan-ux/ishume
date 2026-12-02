-- Una placa por consultar se guarda sin respuesta. La confirmación sí exige elegir un obsequio.
ALTER TABLE ObsequiosContrato
    DROP CONSTRAINT IF EXISTS chk_obsequios_grupo,
    DROP CONSTRAINT IF EXISTS chk_obsequios_grupo_desde_21,
    DROP CONSTRAINT IF EXISTS chk_obsequios_eleccion_confirmada,
    ADD CONSTRAINT chk_obsequios_eleccion_confirmada
        CHECK (Estado <> 'CONFIRMADO' OR CantidadAlumnos < 20 OR ObsequioGrupo IS NOT NULL);
