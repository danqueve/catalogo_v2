-- Resultado de cada revisión automática de costos contra DPtuc (bin/revisar_dptuc.php, por cron).
-- El panel muestra la última: cuántos productos tienen el costo distinto y si la revisión falló.
CREATE TABLE dptuc_revisiones (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ejecutada_en     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ok               TINYINT(1) NOT NULL DEFAULT 1,
  error            VARCHAR(500) NULL,
  distintos        INT UNSIGNED NOT NULL DEFAULT 0,
  sin_coincidencia INT UNSIGNED NOT NULL DEFAULT 0,
  comparados       INT UNSIGNED NOT NULL DEFAULT 0,
  tolerancia       DECIMAL(6,3) NULL COMMENT '% tomado como igual',
  dptuc_generado   VARCHAR(40) NULL COMMENT 'fecha de los datos según DPtuc',
  dptuc_sync_ok    VARCHAR(40) NULL COMMENT 'última sincronización correcta de DPtuc con Odoo',
  dptuc_sync_estado VARCHAR(255) NULL COMMENT 'estado de la última sincronización de DPtuc',
  detalle          MEDIUMTEXT NULL COMMENT 'JSON con los productos de costo distinto',
  PRIMARY KEY (id),
  KEY idx_ejecutada (ejecutada_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
