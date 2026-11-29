-- Añade únicamente respuestas específicas de la solicitud que no se guardan en el perfil.
-- tipo_vivienda_id ya representa el tipo de vivienda y solicitud_archivo ya relaciona adjuntos.
-- Las respuestas quedan anulables para conservar sin cambios las solicitudes antiguas.
-- La autorización para mascotas se valida como obligatoria en los envíos nuevos.
-- Los dos aspectos de alergias o bebés se guardan por separado para no perder el sentido.
-- La vivienda segura almacena la respuesta Sí/No y su descripción independiente.
-- No se modifica ni se elimina ningún dato existente en usuario o solicitud_adopcion.
ALTER TABLE solicitud_adopcion
    ADD COLUMN convivientes TEXT NULL,
    ADD COLUMN redes_sociales VARCHAR(500) NULL,
    ADD COLUMN hay_alergias_o_bebes TINYINT(1) NULL,
    ADD COLUMN convivencia_confirmada TINYINT(1) NULL,
    ADD COLUMN tenencia_vivienda VARCHAR(20) NULL,
    ADD COLUMN autorizacion_mascotas TINYINT(1) NULL,
    ADD COLUMN acuerdo_familiar TINYINT(1) NULL,
    ADD COLUMN hay_ninos TINYINT(1) NULL,
    ADD COLUMN edades_ninos VARCHAR(120) NULL,
    ADD COLUMN espacios_adecuados TINYINT(1) NULL,
    ADD COLUMN descripcion_espacio_seguro TEXT NULL;

-- Conserva el nombre que el solicitante ve en el navegador sin usarlo como ruta física.
-- La ruta del archivo sigue siendo aleatoria y privada dentro de uploads/solicitudes.
-- Este dato permite que el detalle muestre el nombre y formato de cada documento.
-- Las solicitudes antiguas permanecen válidas porque la columna acepta NULL.
ALTER TABLE solicitud_archivo
    ADD COLUMN nombre_original VARCHAR(255) NULL AFTER tipo_archivo;

-- Un favorito es solo de mascota; la clave compuesta impide duplicados por usuario.
-- Las claves foráneas impiden asociar un favorito a una cuenta o mascota inexistente.
-- El índice invertido facilita listar quién marcó una mascota sin buscar cada fila.
-- Al borrar una cuenta o una mascota, MySQL elimina únicamente sus favoritos asociados.
-- No se mezcla esta relación con los futuros likes de reportes ni con archivos de adopción.
CREATE TABLE IF NOT EXISTS mascota_favorito (
    documento_usuario VARCHAR(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
    mascota_id INT(11) NOT NULL,
    fecha_me_gusta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (documento_usuario, mascota_id),
    KEY idx_mascota_favorito_mascota (mascota_id, documento_usuario),
    CONSTRAINT fk_mascota_favorito_usuario
        FOREIGN KEY (documento_usuario) REFERENCES usuario (documento_usuario) ON DELETE CASCADE,
    CONSTRAINT fk_mascota_favorito_mascota
        FOREIGN KEY (mascota_id) REFERENCES mascota (mascota_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
