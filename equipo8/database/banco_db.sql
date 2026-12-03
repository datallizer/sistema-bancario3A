-- creo la base de datos
CREATE DATABASE IF NOT EXISTS ByteBank
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

-- selecciono la base de datos
USE ByteBank;

-- creo la tabla users para guardar clientes y administradores
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    role ENUM('client', 'admin') NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- creo la tabla accounts para guardar las cuentas bancarias
CREATE TABLE accounts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    account_number VARCHAR(20) NOT NULL UNIQUE,
    balance DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    -- evito que el saldo sea negativo
    CHECK (balance >= 0),

    -- relaciono cada cuenta con su usuario
    FOREIGN KEY (user_id) REFERENCES users(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- creo la tabla deposits para guardar los depositos realizados
CREATE TABLE deposits (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    account_id INT UNSIGNED NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    -- evito que se registren depositos con montos negativos o en cero
    CHECK (amount > 0),

    -- relaciono el deposito con la cuenta correspondiente
    FOREIGN KEY (account_id) REFERENCES accounts(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- creo la tabla transfers para guardar las transferencias entre cuentas
CREATE TABLE transfers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sender_account_id INT UNSIGNED NOT NULL,
    receiver_account_id INT UNSIGNED NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    -- evito transferencias con montos negativos o en cero
    CHECK (amount > 0),

    -- evito transferencias entre una misma cuenta
    CHECK (sender_account_id <> receiver_account_id),

    -- relaciono la cuenta de origen
    FOREIGN KEY (sender_account_id) REFERENCES accounts(id)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    -- relaciono la cuenta de destino
    FOREIGN KEY (receiver_account_id) REFERENCES accounts(id)
        ON UPDATE RESTRICT
        ON DELETE RESTRICT,

    -- creo indices para buscar transferencias por cuenta
    INDEX idx_transfers_sender (sender_account_id),
    INDEX idx_transfers_receiver (receiver_account_id)
) ENGINE=InnoDB;

-- registro dos usuarios clientes de prueba con contrasena 12345678
INSERT INTO users (username, password, phone, role) VALUES
('ana.lopez', '$2y$12$aRCXjMu741rtw4NdqvluduXKNupVlGy6w7BSOstdoiWlqLSrLAoxW', '5512345678', 'client'),
('carlos.ruiz', '$2y$12$aRCXjMu741rtw4NdqvluduXKNupVlGy6w7BSOstdoiWlqLSrLAoxW', '5587654321', 'client');

-- registro dos cuentas bancarias de prueba
INSERT INTO accounts (user_id, account_number, balance) VALUES
(1, '400110000001', 850.00),
(2, '400110000002', 650.00);

-- registro dos depositos iniciales
INSERT INTO deposits (account_id, amount) VALUES
(1, 1000.00),
(2, 500.00);

-- registro dos transferencias entre la cuenta origen y la cuenta destino
INSERT INTO transfers (sender_account_id, receiver_account_id, amount) VALUES
(1, 2, 300.00),
(2, 1, 150.00);

-- consulto las transferencias relacionando cuenta origen y cuenta destino con inner join
SELECT
    t.id AS transferencia_id,
    u_orig.username AS usuario_origen,
    a_orig.account_number AS cuenta_origen,
    u_dest.username AS usuario_destino,
    a_dest.account_number AS cuenta_destino,
    t.amount AS monto,
    t.created_at AS fecha
FROM transfers t
INNER JOIN accounts a_orig ON t.sender_account_id = a_orig.id
INNER JOIN users u_orig ON a_orig.user_id = u_orig.id
INNER JOIN accounts a_dest ON t.receiver_account_id = a_dest.id
INNER JOIN users u_dest ON a_dest.user_id = u_dest.id;