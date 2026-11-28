-- Permitir que las aulas de 20 alumnos se guarden sin una elección de placa o cuadro.
-- Las elecciones previas se conservan. La bandeja aplica los límites vigentes.
ALTER TABLE ObsequiosContrato
    DROP CONSTRAINT IF EXISTS chk_obsequios_grupo,
    DROP CONSTRAINT IF EXISTS chk_obsequios_grupo_desde_21,
    ADD CONSTRAINT chk_obsequios_grupo_desde_21 CHECK (CantidadAlumnos < 21 OR ObsequioGrupo IS NOT NULL);
