-- Migración manual: ejecutar una sola vez en la base de datos almacen.
-- Conserva usuarios y hashes actuales; a los existentes les asigna rol administrador.
ALTER TABLE usuarios
    ADD COLUMN rol ENUM('administrador','almacenista','consulta') NOT NULL DEFAULT 'administrador' AFTER password,
    ADD COLUMN estado ENUM('activo','inactivo') NOT NULL DEFAULT 'activo' AFTER rol,
    ADD COLUMN fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER estado;

-- La columna password existente almacena los hashes generados por password_hash().
-- No se crea otra tabla ni se modifica el hash existente.
