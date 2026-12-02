-- Etapa 3 · Categorías, parámetros de financiación y productos con fotos.
--
-- Fórmulas (src: app/Services/Financiacion.php):
--   contado       = ⌈costo × mult_contado⌉                                  (redondeo_contado)
--   cuota semanal = ⌈costo × mult_base × (1 + % del plan) ÷ semanas⌉         (redondeo_cuota)
--   cuota mensual = ⌈costo × mult_base × (1 + % del plan) ÷ meses⌉           (redondeo_cuota_mensual)
--   cuota tarjeta = ⌈contado × (1 + tarjeta_recargo) × coeficiente ÷ cuotas⌉ (redondeo_tarjeta)
-- ⌈ ⌉ = redondeo para arriba al múltiplo indicado.

CREATE TABLE categorias (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  padre_id       INT UNSIGNED NULL COMMENT 'NULL = categoría principal; un solo nivel de subcategoría',
  nombre         VARCHAR(100) NOT NULL,
  slug           VARCHAR(120) NOT NULL,
  orden          SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  activo         TINYINT(1)   NOT NULL DEFAULT 1,
  creado_en      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categorias_slug (slug),
  KEY idx_categorias_padre (padre_id),
  CONSTRAINT fk_categorias_padre FOREIGN KEY (padre_id) REFERENCES categorias (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE fin_parametros (
  clave          VARCHAR(40)   NOT NULL,
  valor          DECIMAL(14,4) NOT NULL,
  actualizado_en DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (clave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO fin_parametros (clave, valor) VALUES
  ('mult_base',              2.0000),
  ('mult_contado',           1.6000),
  ('redondeo_contado',       1000.0000),
  ('redondeo_cuota',         1000.0000),
  ('redondeo_cuota_mensual', 1000.0000),
  ('tarjeta_recargo',        0.1000),
  ('redondeo_tarjeta',       100.0000);

-- Planes en cuotas sobre el costo: semanales y mensuales.
CREATE TABLE fin_planes (
  id            INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  tipo          ENUM('semanal','mensual') NOT NULL,
  cantidad      SMALLINT UNSIGNED NOT NULL COMMENT 'semanas o meses',
  pct_adicional DECIMAL(7,4)      NOT NULL DEFAULT 0,
  activo        TINYINT(1)        NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_fin_planes (tipo, cantidad)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO fin_planes (tipo, cantidad, pct_adicional) VALUES
  ('semanal', 10, 0.20), ('semanal', 14, 0.28), ('semanal', 16, 0.32), ('semanal', 18, 0.36),
  ('semanal', 20, 0.40), ('semanal', 22, 0.40), ('semanal', 24, 0.40),
  ('mensual', 3, 0.25), ('mensual', 6, 0.45), ('mensual', 12, 0.80), ('mensual', 18, 1.10);

-- Tarjeta Visa / Mastercard (Cuotas MiPyME – Payway): coeficiente sobre el precio de lista.
CREATE TABLE fin_tarjeta (
  id          INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  cuotas      TINYINT UNSIGNED NOT NULL,
  coeficiente DECIMAL(8,4)     NOT NULL,
  tasa        DECIMAL(7,4)     NOT NULL DEFAULT 0 COMMENT 'tasa sin IVA: solo para calcular lo que se cobra neto',
  activo      TINYINT(1)       NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_fin_tarjeta (cuotas)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO fin_tarjeta (cuotas, coeficiente, tasa) VALUES (3, 1.0912, 0.0691), (6, 1.1870, 0.1352);

CREATE TABLE productos (
  id               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  categoria_id     INT UNSIGNED  NOT NULL,
  nombre           VARCHAR(160)  NOT NULL,
  slug             VARCHAR(180)  NOT NULL,
  codigo           VARCHAR(60)   NULL,
  descripcion      TEXT          NULL,
  costo            DECIMAL(14,2) NOT NULL,
  contado_manual   DECIMAL(14,2) NULL COMMENT 'NULL = se calcula desde el costo',
  en_stock         TINYINT(1)    NOT NULL DEFAULT 1,
  destacado        TINYINT(1)    NOT NULL DEFAULT 0,
  orden            SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  eliminado_en     DATETIME      NULL COMMENT 'papelera: se puede restaurar',
  creado_por       INT UNSIGNED  NULL,
  actualizado_por  INT UNSIGNED  NULL,
  creado_en        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_productos_slug (slug),
  KEY idx_productos_categoria (categoria_id),
  KEY idx_productos_nombre (nombre),
  CONSTRAINT fk_productos_categoria FOREIGN KEY (categoria_id) REFERENCES categorias (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Hasta 4 fotos por producto; orden 0 = principal (la que va por WhatsApp).
CREATE TABLE producto_fotos (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  producto_id INT UNSIGNED NOT NULL,
  archivo     VARCHAR(80)  NOT NULL COMMENT 'JPG hasta 1600 px',
  miniatura   VARCHAR(80)  NOT NULL COMMENT 'JPG de 480 px para listas',
  ancho       SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  alto        SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  orden       TINYINT UNSIGNED  NOT NULL DEFAULT 0,
  creado_en   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_fotos_producto (producto_id, orden),
  CONSTRAINT fk_fotos_producto FOREIGN KEY (producto_id) REFERENCES productos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cuotas fijadas a mano: no cambian aunque cambie el costo o los parámetros.
CREATE TABLE producto_cuotas_manuales (
  producto_id INT UNSIGNED NOT NULL,
  tipo        ENUM('semanal','mensual','tarjeta') NOT NULL,
  plan        SMALLINT UNSIGNED NOT NULL COMMENT 'semanas, meses o cuotas',
  monto       DECIMAL(14,2) NOT NULL,
  PRIMARY KEY (producto_id, tipo, plan),
  CONSTRAINT fk_cuotas_producto FOREIGN KEY (producto_id) REFERENCES productos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
