CREATE TABLE IF NOT EXISTS ld_usuarios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario VARCHAR(60) NOT NULL UNIQUE,
  clave VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS ld_sesiones (
  token CHAR(64) PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  csrf CHAR(64) NOT NULL,
  vence INT UNSIGNED NOT NULL,
  KEY (vence),
  FOREIGN KEY (usuario_id) REFERENCES ld_usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS ld_intentos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip VARCHAR(45) NOT NULL,
  momento INT UNSIGNED NOT NULL,
  KEY (ip, momento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS ld_ajustes (
  clave VARCHAR(40) PRIMARY KEY,
  valor VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS ld_ambitos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(60) NOT NULL UNIQUE,
  activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS ld_cuentas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(60) NOT NULL UNIQUE,
  tipo ENUM('banco','billetera','efectivo','tarjeta','otra') NOT NULL DEFAULT 'banco',
  color CHAR(7) NULL,
  moneda ENUM('BOB','USD') NOT NULL,
  saldo_inicial DECIMAL(14,2) NOT NULL DEFAULT 0,
  activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS ld_categorias (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(60) NOT NULL,
  tipo ENUM('gasto','ingreso') NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY (tipo, nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS ld_deudas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sentido ENUM('cobrar','pagar') NOT NULL,
  persona VARCHAR(100) NOT NULL,
  concepto VARCHAR(200) NOT NULL DEFAULT '',
  monto DECIMAL(14,2) NOT NULL CHECK (monto > 0),
  moneda ENUM('BOB','USD') NOT NULL,
  prestamo TINYINT(1) NOT NULL DEFAULT 0,
  ambito_id INT UNSIGNED NOT NULL,
  fecha DATE NOT NULL,
  vence DATE NULL,
  ficha CHAR(32) NOT NULL UNIQUE,
  FOREIGN KEY (ambito_id) REFERENCES ld_ambitos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS ld_fijos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  tipo ENUM('gasto','ingreso') NOT NULL,
  monto DECIMAL(14,2) NOT NULL CHECK (monto > 0),
  cuenta_id INT UNSIGNED NOT NULL,
  categoria_id INT UNSIGNED NOT NULL,
  ambito_id INT UNSIGNED NOT NULL,
  cada_meses TINYINT UNSIGNED NOT NULL DEFAULT 1,
  dia TINYINT UNSIGNED NOT NULL,
  proxima DATE NOT NULL,
  FOREIGN KEY (cuenta_id) REFERENCES ld_cuentas(id),
  FOREIGN KEY (categoria_id) REFERENCES ld_categorias(id),
  FOREIGN KEY (ambito_id) REFERENCES ld_ambitos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS ld_presupuestos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  categoria_id INT UNSIGNED NOT NULL,
  ambito_id INT UNSIGNED NOT NULL DEFAULT 0,
  limite DECIMAL(14,2) NOT NULL CHECK (limite > 0),
  UNIQUE KEY (categoria_id, ambito_id),
  FOREIGN KEY (categoria_id) REFERENCES ld_categorias(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS ld_movimientos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  fecha DATE NOT NULL,
  tipo ENUM('gasto','ingreso','traspaso') NOT NULL,
  monto DECIMAL(14,2) NOT NULL CHECK (monto > 0),
  tc DECIMAL(10,4) NOT NULL DEFAULT 1,
  monto_bob DECIMAL(14,2) NOT NULL DEFAULT 0,
  contabiliza TINYINT(1) NOT NULL DEFAULT 1,
  cuenta_id INT UNSIGNED NOT NULL,
  destino_id INT UNSIGNED NULL,
  monto_destino DECIMAL(14,2) NULL,
  categoria_id INT UNSIGNED NULL,
  ambito_id INT UNSIGNED NULL,
  detalle VARCHAR(200) NOT NULL DEFAULT '',
  deuda_id INT UNSIGNED NULL,
  monto_deuda DECIMAL(14,2) NULL,
  ficha CHAR(32) NOT NULL UNIQUE,
  KEY (fecha),
  FOREIGN KEY (cuenta_id) REFERENCES ld_cuentas(id),
  FOREIGN KEY (destino_id) REFERENCES ld_cuentas(id),
  FOREIGN KEY (categoria_id) REFERENCES ld_categorias(id),
  FOREIGN KEY (ambito_id) REFERENCES ld_ambitos(id),
  FOREIGN KEY (deuda_id) REFERENCES ld_deudas(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
