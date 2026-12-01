-- creo la base de datos
CREATE DATABASE sistema_bancario
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

-- selecciono la base de datos
USE sistema_bancario;

-- creo la tabla users para guardar clientes y administradores
CREATE TABLE users (
    id_usuario INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    contrasena VARCHAR(255) NOT NULL,
    telefono VARCHAR(20) NOT NULL,
    rol ENUM('client', 'admin') NOT NULL,
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- creo la tabla accounts para guardar las cuentas bancarias
CREATE TABLE accounts (
    id_cuenta INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT UNSIGNED NOT NULL UNIQUE,
    numero_cuenta VARCHAR(20) NOT NULL UNIQUE,
    saldo DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    -- evito que el saldo sea negativo
    CHECK (saldo >= 0),

    -- relaciono cada cuenta con su usuario
    FOREIGN KEY (id_usuario) REFERENCES users(id_usuario)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- creo la tabla codes para guardar los codigos de registro y deposito
CREATE TABLE codes (
    id_codigo INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(50) NOT NULL UNIQUE,
    tipo ENUM('admin_reg', 'deposit') NOT NULL,
    monto DECIMAL(12,2) NULL,
    usado BOOLEAN NOT NULL DEFAULT FALSE,
    fecha_uso DATETIME NULL,

    -- valido el monto segun el tipo de codigo
    CHECK (
        (tipo = 'admin_reg' AND monto IS NULL)
        OR
        (tipo = 'deposit' AND monto IS NOT NULL AND monto > 0)
    )
) ENGINE=InnoDB;

-- creo la tabla deposits para guardar los depositos realizados
CREATE TABLE deposits (
    id_deposito INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_cuenta INT UNSIGNED NOT NULL,
    id_codigo INT UNSIGNED NOT NULL UNIQUE,
    monto DECIMAL(12,2) NOT NULL,
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    -- evito que se registren depositos con montos negativos o en cero
    CHECK (monto > 0),

    -- relaciono el deposito con la cuenta correspondiente
    FOREIGN KEY (id_cuenta) REFERENCES accounts(id_cuenta)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    -- relaciono el deposito con el codigo utilizado
    FOREIGN KEY (id_codigo) REFERENCES codes(id_codigo)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- creo la tabla transfers para guardar las transferencias entre cuentas
CREATE TABLE transfers (
    id_transferencia INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_cuenta_origen INT UNSIGNED NOT NULL,
    id_cuenta_destino INT UNSIGNED NOT NULL,
    monto DECIMAL(12,2) NOT NULL,
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    -- evito transferencias con montos negativos o en cero
    CHECK (monto > 0),

    -- evito transferencias entre una misma cuenta
    CHECK (id_cuenta_origen <> id_cuenta_destino),

    -- relaciono la cuenta de origen
    FOREIGN KEY (id_cuenta_origen) REFERENCES accounts(id_cuenta)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    -- relaciono la cuenta de destino
    FOREIGN KEY (id_cuenta_destino) REFERENCES accounts(id_cuenta)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    -- creo indices para buscar transferencias por cuenta
    INDEX indice_transferencias_origen (id_cuenta_origen),
    INDEX indice_transferencias_destino (id_cuenta_destino)
) ENGINE=InnoDB;

-- registro los codigos para crear administradores
INSERT INTO codes (codigo, tipo, monto) VALUES
('ADM-2026-MASTER', 'admin_reg', NULL),
('ADM-2026-BACKUP', 'admin_reg', NULL);

-- registro los codigos para realizar depositos
INSERT INTO codes (codigo, tipo, monto) VALUES
('DEP-500-MXN', 'deposit', 500.00),
('DEP-1000-MXN', 'deposit', 1000.00),
('DEP-2500-MXN', 'deposit', 2500.00),
('DEP-5000-MXN', 'deposit', 5000.00);
?>

