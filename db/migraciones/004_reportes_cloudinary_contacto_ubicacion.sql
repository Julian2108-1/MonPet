-- Ejecutar una sola vez despues de 003_reportes_comunidad.sql.
-- La base activa ya tiene reporte y reporte_foto, relacionadas por reporte_id.
-- Las nuevas columnas aceptan NULL para conservar los reportes que ya existen.
-- contacto_* guarda los datos usados para coordinar este reporte y no cambia el perfil.
-- publicar_contacto ya existe; su valor predeterminado mantiene la privacidad.
-- ubicacion conserva solo el resumen publico de departamento, municipio y barrio.
-- direccion_privada y coordenadas guardan el punto exacto sin publicarlo en ubicacion.
-- foto y ruta_foto guardan URL de Cloudinary; no se almacenan binarios en MySQL.
-- public_id permite eliminar en Cloudinary una foto si el guardado de MySQL falla.
-- La migracion modifica longitud sin borrar las rutas locales guardadas anteriormente.

ALTER TABLE reporte
    ADD COLUMN departamento VARCHAR(80) NULL,
    ADD COLUMN municipio VARCHAR(100) NULL,
    ADD COLUMN barrio VARCHAR(100) NULL,
    ADD COLUMN direccion_privada VARCHAR(255) NULL,
    ADD COLUMN latitud DECIMAL(10,7) NULL,
    ADD COLUMN longitud DECIMAL(10,7) NULL,
    ADD COLUMN nombre_contacto VARCHAR(100) NULL,
    ADD COLUMN telefono_contacto VARCHAR(20) NULL,
    ADD COLUMN correo_contacto VARCHAR(100) NULL,
    ADD COLUMN medio_contacto VARCHAR(20) NULL,
    MODIFY COLUMN foto VARCHAR(2048) NULL;

ALTER TABLE reporte_foto
    MODIFY COLUMN ruta_foto VARCHAR(2048) NOT NULL,
    ADD COLUMN public_id VARCHAR(255) NULL;
