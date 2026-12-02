-- Financiaciones que un producto NO muestra (por ejemplo, cuotas demasiado largas para un artículo barato).
-- El plan sigue existiendo en los parámetros; solo se oculta en ese producto (sitio, lista pública y WhatsApp).
CREATE TABLE producto_planes_ocultos (
  producto_id INT UNSIGNED NOT NULL,
  tipo        ENUM('semanal','mensual','tarjeta') NOT NULL,
  plan        SMALLINT UNSIGNED NOT NULL COMMENT 'semanas, meses o cuotas',
  PRIMARY KEY (producto_id, tipo, plan),
  CONSTRAINT fk_ocultos_producto FOREIGN KEY (producto_id) REFERENCES productos (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
