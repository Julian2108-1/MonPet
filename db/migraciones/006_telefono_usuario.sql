-- Agrega telefono solo si la tabla usuario de la base activa todavía no lo contiene.
-- El respaldo del proyecto no define esta columna, aunque el perfil y adopción ya la usan.
-- El tipo y longitud coinciden con los campos telefónicos existentes en otras tablas MonPet.
-- El valor permite NULL para conservar cuentas previas sin modificar sus datos actuales.
-- La consulta de INFORMATION_SCHEMA evita intentar agregar la columna por segunda vez.
-- La migración no cambia nombres, documentos, direcciones ni ningún registro existente.
-- Ejecutar una vez en la base seleccionada; esta operación es compatible con despliegues repetidos.

SET @monpet_usuario_existe = (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.TABLES
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'usuario'
);

SET @monpet_telefono_existe = (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'usuario'
      AND COLUMN_NAME = 'telefono'
);

SET @monpet_sql_telefono = IF(
    @monpet_usuario_existe = 1 AND @monpet_telefono_existe = 0,
    'ALTER TABLE usuario ADD COLUMN telefono VARCHAR(20) NULL AFTER apellidos',
    'SELECT 1'
);

PREPARE monpet_stmt_telefono FROM @monpet_sql_telefono;
EXECUTE monpet_stmt_telefono;
DEALLOCATE PREPARE monpet_stmt_telefono;
