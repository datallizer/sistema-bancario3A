CREATE DATABASE Onyx;
USE Onyx;
CREATE TABLE Users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(15) NOT NULL,
    role VARCHAR(20) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE Accounts (
    id_account INT AUTO_INCREMENT PRIMARY KEY,
    account_number VARCHAR(20) NOT NULL UNIQUE,
    balance DECIMAL(10,2) NOT NULL,
    id_user INT NOT NULL UNIQUE,
    FOREIGN KEY (id_user) REFERENCES Users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Deposits (
    id_deposit INT AUTO_INCREMENT PRIMARY KEY,
    amount DECIMAL(10,2) NOT NULL,
    deposit_date DATETIME NOT NULL,
    id_account INT NOT NULL,
    FOREIGN KEY (id_account) REFERENCES Accounts(id_account) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Transfers (
    id_transfer INT AUTO_INCREMENT PRIMARY KEY,
    amount DECIMAL(10,2) NOT NULL,
    transfer_date DATETIME NOT NULL,
    status VARCHAR(20) NOT NULL,
    id_origin INT NOT NULL,
    id_destination INT NOT NULL,
    FOREIGN KEY (id_origin) REFERENCES Accounts(id_account) ON DELETE CASCADE,
    FOREIGN KEY (id_destination) REFERENCES Accounts(id_account) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Codes (
    id_code INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(10) NOT NULL UNIQUE,
    expiration_date DATETIME NOT NULL,
    id_user INT NOT NULL,
    FOREIGN KEY (id_user) REFERENCES Users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO Users (id_user, username, password, phone, role)
VALUES
(1, 'Charly', 'prueba1', '4491234567', 'cliente'),
(2, 'Ana', 'prueba2', '4497654321', 'cliente'),
(3, 'Joce', 'prueba3', '4499876543', 'cliente'),
(4, 'Admin', 'prueba4', '4491122334', 'administrador');

INSERT INTO Accounts (id_account, account_number, balance, id_user)
VALUES
(1, '100001', 1500.00, 1),
(2, '100002', 2500.00, 2),
(3, '100003', 0.00, 3);

INSERT INTO Deposits (id_deposit, amount, deposit_date, id_account)
VALUES
(1, 2000.00, NOW(), 1),
(2, 2000.00, NOW(), 2);

INSERT INTO Transfers (id_transfer, amount, transfer_date, status, id_origin, id_destination)
VALUES
(1, 500.00, NOW(), 'Exitosa', 1, 2);

INSERT INTO Codes (id_code, code, expiration_date, id_user)
VALUES
(1, 'ABC123', NOW(), 1);

SELECT * FROM Users;
SELECT * FROM Accounts;
SELECT * FROM Deposits;
SELECT * FROM Transfers;
SELECT * FROM Codes;

SELECT Users.username, Accounts.account_number, Accounts.balance
FROM Users
INNER JOIN Accounts ON Users.id_user = Accounts.id_user;

SELECT Users.username, Deposits.amount, Deposits.deposit_date
FROM Users
INNER JOIN Accounts ON Users.id_user = Accounts.id_user
INNER JOIN Deposits ON Accounts.id_account = Deposits.id_account;

SELECT Users.username, Transfers.amount, Transfers.transfer_date
FROM Users
INNER JOIN Accounts ON Users.id_user = Accounts.id_user
INNER JOIN Transfers ON Accounts.id_account = Transfers.id_origin;

SELECT Users.username, Transfers.amount, Transfers.transfer_date
FROM Users
INNER JOIN Accounts ON Users.id_user = Accounts.id_user
INNER JOIN Transfers ON Accounts.id_account = Transfers.id_destination;

SELECT
    Transfers.id_transfer AS IDT,
    UO.username AS UO,
    CO.account_number AS CO,
    UD.username AS UD,
    CD.account_number AS CD,
    Transfers.amount AS Monto,
    Transfers.transfer_date AS Fecha,
    Transfers.status AS Estatus
FROM Transfers
INNER JOIN Accounts CO ON Transfers.id_origin = CO.id_account
INNER JOIN Accounts CD ON Transfers.id_destination = CD.id_account
INNER JOIN Users UO ON CO.id_user = UO.id_user
INNER JOIN Users UD ON CD.id_user = UD.id_user;

UPDATE Accounts
SET balance = 3000.00
WHERE id_account = 1;

SELECT * FROM Accounts;

DELETE FROM Users
WHERE id_user = 1;

SELECT * FROM Users;
SELECT * FROM Accounts;
SELECT * FROM Deposits;
SELECT * FROM Transfers;
SELECT * FROM Codes;

DELETE FROM Users;