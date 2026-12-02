-- Etapa 2 · Historial de cambios: quién cambió qué, cuándo, y el valor anterior y el nuevo.
-- Lo usan los usuarios desde ahora y los precios desde la etapa 3.

CREATE TABLE historial (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id     INT UNSIGNED NULL,
  usuario_nombre VARCHAR(100) NOT NULL COMMENT 'copia del nombre: el registro sobrevive si se borra el usuario',
  entidad        VARCHAR(40)  NOT NULL COMMENT 'usuario, producto, parametro…',
  entidad_id     INT UNSIGNED NULL,
  entidad_nombre VARCHAR(190) NULL,
  accion         VARCHAR(40)  NOT NULL COMMENT 'alta, edicion, baja, precio…',
  campo          VARCHAR(60)  NULL,
  valor_anterior TEXT NULL,
  valor_nuevo    TEXT NULL,
  creado_en      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_historial_entidad (entidad, entidad_id),
  KEY idx_historial_fecha (creado_en),
  KEY idx_historial_usuario (usuario_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
