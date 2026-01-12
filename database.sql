-- Database Creation Script for Hotel Management System (Mini Version)
-- 
-- Instructions:
-- 1. Create a new database named 'hotel_base_donnees' in your MySQL server (phpMyAdmin, Workbench, etc.).
-- 2. Import this file into the created database.
-- 3. The default admin account is:
--    Email: admin@hotel.com
--    Password: password

CREATE DATABASE IF NOT EXISTS hotel_base_donnees;
USE hotel_base_donnees;

-- 1. Table: Type of Rooms
CREATE TABLE IF NOT EXISTS type_chambre (
    ID_TYPE_CHAMBRE INT AUTO_INCREMENT PRIMARY KEY,
    TYPE VARCHAR(50) NOT NULL,
    DESCRIPTION TEXT,
    TARIF_BASE DECIMAL(10, 2) DEFAULT 0.00 -- Optional base price
);

-- 2. Table: Clients (Users and Admins)
CREATE TABLE IF NOT EXISTS client (
    ID_CLIENT INT AUTO_INCREMENT PRIMARY KEY,
    NOM VARCHAR(50) NOT NULL,
    PRENOM VARCHAR(50) NOT NULL,
    EMAIL VARCHAR(100) NOT NULL UNIQUE,
    TELEPHONE VARCHAR(20),
    password VARCHAR(255) NOT NULL,
    role INT DEFAULT 1, -- 0: Admin, 1: Client
    DATE_INSCRIPTION TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Table: Rooms
CREATE TABLE IF NOT EXISTS chambre (
    ID_CHAMBRE INT AUTO_INCREMENT PRIMARY KEY,
    ID_TYPE_CHAMBRE INT,
    NUMERO_CHAMBRE INT NOT NULL UNIQUE,
    TARIF DECIMAL(10, 2) NOT NULL,
    STATUT_CHAMBRE VARCHAR(20) DEFAULT 'Libre', -- 'Libre', 'Occupée', 'Maintenance'
    FOREIGN KEY (ID_TYPE_CHAMBRE) REFERENCES type_chambre(ID_TYPE_CHAMBRE) ON DELETE SET NULL
);

-- 4. Table: Reservations
CREATE TABLE IF NOT EXISTS reservation (
    ID_RESERVATION INT AUTO_INCREMENT PRIMARY KEY,
    ID_CLIENT INT,
    ID_CHAMBRE INT,
    DATE_RESERVATION TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    DATE_ARRIVEE DATE NOT NULL,
    DATE_DEPART DATE NOT NULL,
    STATUT_RESERVATION VARCHAR(20) DEFAULT 'En attente', -- 'En attente', 'Confirmée', 'Annulée'
    FOREIGN KEY (ID_CLIENT) REFERENCES client(ID_CLIENT) ON DELETE CASCADE,
    FOREIGN KEY (ID_CHAMBRE) REFERENCES chambre(ID_CHAMBRE) ON DELETE CASCADE
);

-- 5. Table: Payments
CREATE TABLE IF NOT EXISTS paiement (
    ID_PAIEMENT INT AUTO_INCREMENT PRIMARY KEY,
    ID_RESERVATION INT,
    MONTANT DECIMAL(10, 2) NOT NULL,
    DATE_PAIEMENT TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    METHODE VARCHAR(50), -- 'Carte Bancaire', 'Espèces', 'PayPal'
    FOREIGN KEY (ID_RESERVATION) REFERENCES reservation(ID_RESERVATION) ON DELETE CASCADE
);

-- 6. Table: Associations (Optional link table found in legacy code)
CREATE TABLE IF NOT EXISTS associer (
    ID_ASSOCIER INT AUTO_INCREMENT PRIMARY KEY,
    ID_RESERVATION INT,
    FOREIGN KEY (ID_RESERVATION) REFERENCES reservation(ID_RESERVATION) ON DELETE CASCADE
);

-- ---------------------------------------------------------
-- Default Data Insertion
-- ---------------------------------------------------------

-- Insert Default Admin
-- Email: admin@hotel.com
-- Password: password (Hash: $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi)
INSERT INTO client (NOM, PRENOM, EMAIL, TELEPHONE, password, role) VALUES 
('System', 'Admin', 'admin@hotel.com', '0000000000', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 0);

-- Insert Room Types
INSERT INTO type_chambre (TYPE, DESCRIPTION, TARIF_BASE) VALUES 
('Simple', 'Chambre standard pour une personne', 50.00),
('Double', 'Chambre spacieuse pour deux personnes', 80.00),
('Suite', 'Suite de luxe avec vue panoramique', 150.00);

-- Insert Rooms
INSERT INTO chambre (ID_TYPE_CHAMBRE, NUMERO_CHAMBRE, TARIF, STATUT_CHAMBRE) VALUES 
(1, 101, 55.00, 'Libre'),
(1, 102, 55.00, 'Libre'),
(2, 201, 85.00, 'Libre'),
(2, 202, 85.00, 'Occupée'),
(3, 301, 160.00, 'Libre');
