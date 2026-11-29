-- Esta migración prepara la tabla reporte para los campos que guarda crear_reporte.php.
-- Se recupera del respaldo de MonPet después de comparar sus columnas con el formulario.
-- Presupone una base que ya contiene usuario y la tabla reporte con reporte_id.
-- El esquema db_respaldo/monpet_respaldo_db.sql incluye esa tabla base y sus relaciones.
-- Las columnas nuevas se agregan como NULL cuando deben admitir reportes antiguos.
-- Los valores de fecha y actualización mantienen fechas automáticas para nuevos registros.
-- La tabla reporte_foto permite guardar varias evidencias asociadas a un solo reporte.
-- La clave foránea elimina esas evidencias cuando se elimina el reporte correspondiente.
-- Ejecutar una sola vez sobre una base compatible; ALTER TABLE no es idempotente aquí.
-- No altera, elimina ni reemplaza los reportes que ya existan en la base de datos.

ALTER TABLE reporte
    ADD COLUMN titulo VARCHAR(150) NULL,
    ADD COLUMN especie VARCHAR(50) NULL,
    ADD COLUMN raza VARCHAR(100) NULL,
    ADD COLUMN color VARCHAR(50) NULL,
    ADD COLUMN fecha_reporte DATE NULL,
    ADD COLUMN estado_animal VARCHAR(50) NULL,
    ADD COLUMN publicar_contacto TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ADD COLUMN fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

CREATE TABLE IF NOT EXISTS reporte_foto (
    reporte_foto_id INT(11) NOT NULL AUTO_INCREMENT,
    reporte_id INT(11) NOT NULL,
    ruta_foto VARCHAR(255) NOT NULL,
    tipo_archivo VARCHAR(100) NOT NULL,
    fecha_carga DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (reporte_foto_id),
    KEY fk_reporte_foto_reporte (reporte_id),
    CONSTRAINT fk_reporte_foto_reporte
        FOREIGN KEY (reporte_id) REFERENCES reporte (reporte_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
