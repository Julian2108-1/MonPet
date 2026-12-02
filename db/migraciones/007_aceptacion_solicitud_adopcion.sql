-- Registra el consentimiento de términos y privacidad que ya valida el formulario.
-- La base activa MonPet contiene estos campos; los respaldos del repositorio no.
-- Cada columna se agrega únicamente cuando falta, sin modificar solicitudes previas.
-- Esta migración queda preparada para una instalación que use los respaldos incluidos.
-- No ejecutar hasta confirmar el esquema y ventana de mantenimiento del despliegue.

SET @monpet_tabla_solicitud_existe = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'solicitud_adopcion'
);

SET @monpet_acepta_terminos_existe = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'solicitud_adopcion' AND COLUMN_NAME = 'acepta_terminos'
);
SET @monpet_sql_acepta_terminos = IF(
    @monpet_tabla_solicitud_existe = 1 AND @monpet_acepta_terminos_existe = 0,
    'ALTER TABLE solicitud_adopcion ADD COLUMN acepta_terminos TINYINT(1) NOT NULL DEFAULT 0',
    'SELECT 1'
);
PREPARE monpet_stmt_acepta_terminos FROM @monpet_sql_acepta_terminos;
EXECUTE monpet_stmt_acepta_terminos;
DEALLOCATE PREPARE monpet_stmt_acepta_terminos;

SET @monpet_acepta_privacidad_existe = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'solicitud_adopcion' AND COLUMN_NAME = 'acepta_privacidad'
);
SET @monpet_sql_acepta_privacidad = IF(
    @monpet_tabla_solicitud_existe = 1 AND @monpet_acepta_privacidad_existe = 0,
    'ALTER TABLE solicitud_adopcion ADD COLUMN acepta_privacidad TINYINT(1) NOT NULL DEFAULT 0',
    'SELECT 1'
);
PREPARE monpet_stmt_acepta_privacidad FROM @monpet_sql_acepta_privacidad;
EXECUTE monpet_stmt_acepta_privacidad;
DEALLOCATE PREPARE monpet_stmt_acepta_privacidad;

SET @monpet_fecha_aceptacion_existe = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'solicitud_adopcion' AND COLUMN_NAME = 'fecha_aceptacion'
);
SET @monpet_sql_fecha_aceptacion = IF(
    @monpet_tabla_solicitud_existe = 1 AND @monpet_fecha_aceptacion_existe = 0,
    'ALTER TABLE solicitud_adopcion ADD COLUMN fecha_aceptacion DATETIME NULL',
    'SELECT 1'
);
PREPARE monpet_stmt_fecha_aceptacion FROM @monpet_sql_fecha_aceptacion;
EXECUTE monpet_stmt_fecha_aceptacion;
DEALLOCATE PREPARE monpet_stmt_fecha_aceptacion;
