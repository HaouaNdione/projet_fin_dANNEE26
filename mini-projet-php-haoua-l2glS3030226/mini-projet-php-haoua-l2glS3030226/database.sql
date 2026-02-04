-- Base de données pour le Mini Projet PHP - Gestion des Utilisateurs
-- Créé le: 2026-02-03
-- Auteur: L2GLS3030226

-- Création de la base de données
CREATE DATABASE IF NOT EXISTS gestion_utilisateurs DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE gestion_utilisateurs;

-- Table des utilisateurs
CREATE TABLE IF NOT EXISTS utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    prenom VARCHAR(100) NOT NULL,
    nom VARCHAR(100) NOT NULL,
    login VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'simple_user') NOT NULL DEFAULT 'simple_user',
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    date_modification TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertion d'un utilisateur administrateur par défaut
-- Login: admin / Password: admin123
INSERT INTO utilisateurs (prenom, nom, login, password_hash, role) 
VALUES ('Admin', 'Système', 'admin', '$2y$10$8s9ULMUOZoNZT9pINkl5KO4.cwZxwXLSDTc./6KF1V.JHt0DMByLq', 'admin');

-- Insertion d'utilisateurs de test
INSERT INTO utilisateurs (prenom, nom, login, password_hash, role) 
VALUES 
('Jean', 'Dupont', 'jdupont', '$2y$10$8s9ULMUOZoNZT9pINkl5KO4.cwZxwXLSDTc./6KF1V.JHt0DMByLq', 'simple_user'),
('Marie', 'Martin', 'mmartin', '$2y$10$8s9ULMUOZoNZT9pINkl5KO4.cwZxwXLSDTc./6KF1V.JHt0DMByLq', 'admin'),
('Pierre', 'Durand', 'pdurand', '$2y$10$8s9ULMUOZoNZT9pINkl5KO4.cwZxwXLSDTc./6KF1V.JHt0DMByLq', 'simple_user');

-- Création d'index pour améliorer les performances
CREATE INDEX idx_login ON utilisateurs(login);
CREATE INDEX idx_role ON utilisateurs(role);
