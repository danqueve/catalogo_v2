-- Etapa 2 · Usuarios del panel y control de intentos de login.

CREATE TABLE usuarios (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre         VARCHAR(100) NOT NULL,
  usuario        VARCHAR(50)  NOT NULL,
  email          VARCHAR(150) NULL,
  password_hash  VARCHAR(255) NOT NULL,
  rol            ENUM('admin','cargador') NOT NULL DEFAULT 'cargador',
  activo         TINYINT(1)   NOT NULL DEFAULT 1,
  ultimo_acceso  DATETIME     NULL,
  creado_en      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_usuarios_usuario (usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE login_intentos (
  clave           VARCHAR(190) NOT NULL COMMENT 'usuario|ip',
  intentos        TINYINT UNSIGNED NOT NULL DEFAULT 0,
  ultimo_intento  DATETIME NOT NULL,
  bloqueado_hasta DATETIME NULL,
  PRIMARY KEY (clave)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
