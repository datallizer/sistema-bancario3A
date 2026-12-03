CREATE DATABASE IF NOT EXISTS Onyx
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE Onyx;

CREATE TABLE IF NOT EXISTS Users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(15) NOT NULL,
    role VARCHAR(20) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Accounts (
    id_account INT AUTO_INCREMENT PRIMARY KEY,
    account_number VARCHAR(20) NOT NULL UNIQUE,
    balance DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    id_user INT NOT NULL UNIQUE,
    FOREIGN KEY (id_user) REFERENCES Users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Deposits (
    id_deposit INT AUTO_INCREMENT PRIMARY KEY,
    amount DECIMAL(10,2) NOT NULL,
    deposit_date DATETIME NOT NULL,
    id_account INT NOT NULL,
    FOREIGN KEY (id_account) REFERENCES Accounts(id_account) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Transfers (
    id_transfer INT AUTO_INCREMENT PRIMARY KEY,
    amount DECIMAL(10,2) NOT NULL,
    transfer_date DATETIME NOT NULL,
    status VARCHAR(20) NOT NULL,
    id_origin INT NOT NULL,
    id_destination INT NOT NULL,
    FOREIGN KEY (id_origin) REFERENCES Accounts(id_account) ON DELETE CASCADE,
    FOREIGN KEY (id_destination) REFERENCES Accounts(id_account) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Codes (
    id_code INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(10) NOT NULL UNIQUE,
    expiration_date DATETIME NOT NULL,
    id_user INT NOT NULL,
    FOREIGN KEY (id_user) REFERENCES Users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Datos iniciales de prueba (si aún no existen)
INSERT IGNORE INTO Users (id_user, username, password, phone, role) VALUES
(1, 'Charly', 'prueba1', '4491234567', 'cliente'),
(2, 'Ana', 'prueba2', '4497654321', 'cliente'),
(3, 'Joce', 'prueba3', '4499876543', 'cliente'),
(4, 'Admin', 'prueba4', '4491122334', 'administrador');

INSERT IGNORE INTO Accounts (id_account, account_number, balance, id_user) VALUES
(1, '100001', 1500.00, 1),
(2, '100002', 2500.00, 2),
(3, '100003', 0.00, 3);

INSERT IGNORE INTO Deposits (id_deposit, amount, deposit_date, id_account) VALUES
(1, 2000.00, NOW(), 1),
(2, 2000.00, NOW(), 2);

INSERT IGNORE INTO Transfers (id_transfer, amount, transfer_date, status, id_origin, id_destination) VALUES
(1, 500.00, NOW(), 'Exitosa', 1, 2);

INSERT IGNORE INTO Codes (id_code, code, expiration_date, id_user) VALUES
(1, 'ABC123', DATE_ADD(NOW(), INTERVAL 1 DAY), 1);
