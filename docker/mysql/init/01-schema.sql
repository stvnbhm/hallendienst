-- Hallendienst schema (MySQL 8.4+)
-- Database hallendienst is created via MYSQL_DATABASE in docker-compose.

SET NAMES utf8mb4;

CREATE TABLE benutzer (
  name VARCHAR(64) PRIMARY KEY,
  passwort VARCHAR(255) NOT NULL,
  `function` VARCHAR(16) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE registriert (
  uid INT AUTO_INCREMENT PRIMARY KEY,
  datum DATE,
  funktion VARCHAR(32),
  vorname VARCHAR(64),
  name VARCHAR(64),
  gebdat DATE,
  mtgl VARCHAR(16),
  strasse VARCHAR(128),
  plz VARCHAR(16),
  ort VARCHAR(64),
  tel VARCHAR(32),
  email VARCHAR(128),
  qrcode VARCHAR(64)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE mitglieder (
  mtgl VARCHAR(16) PRIMARY KEY,
  name VARCHAR(64),
  vorname VARCHAR(64),
  gebdat DATE,
  alt INT,
  aktiv VARCHAR(16),
  bezahlt VARCHAR(16)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE checkin (
  uid INT AUTO_INCREMENT PRIMARY KEY,
  registeruid INT NOT NULL,
  mtgl VARCHAR(16),
  checkin DATETIME NOT NULL,
  checkout DATETIME NULL,
  info VARCHAR(255) NULL,
  INDEX idx_register_open (registeruid, checkout)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
