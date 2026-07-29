CREATE DATABASE IF NOT EXISTS centre_sante
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE centre_sante;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','medecin','receptionniste','caissier') NOT NULL,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS patients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero_dossier VARCHAR(20) NOT NULL UNIQUE,
    nom VARCHAR(100) NOT NULL,
    postnom VARCHAR(100),
    prenom VARCHAR(100),
    sexe ENUM('Masculin','Feminin') NOT NULL,
    date_naissance DATE NOT NULL,
    telephone VARCHAR(20),
    adresse TEXT,
    groupe_sanguin VARCHAR(5),
    allergies TEXT,
    photo VARCHAR(255),
    personne_contact VARCHAR(100),
    telephone_contact VARCHAR(20),
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS medecins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    specialite VARCHAR(100),
    telephone VARCHAR(20),
    email VARCHAR(100),
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS consultations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    medecin_id INT NOT NULL,
    date_consultation DATETIME DEFAULT CURRENT_TIMESTAMP,
    poids DECIMAL(5,2),
    taille DECIMAL(5,2),
    temperature DECIMAL(4,2),
    tension VARCHAR(20),
    symptomes TEXT,
    diagnostic TEXT,
    observation TEXT,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (medecin_id) REFERENCES medecins(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS medicaments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    description TEXT
);

CREATE TABLE IF NOT EXISTS prescriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    consultation_id INT NOT NULL,
    date_prescription DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (consultation_id) REFERENCES consultations(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS prescription_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    prescription_id INT NOT NULL,
    medicament_id INT NOT NULL,
    dosage VARCHAR(100),
    frequence VARCHAR(100),
    duree VARCHAR(100),
    FOREIGN KEY (prescription_id) REFERENCES prescriptions(id) ON DELETE CASCADE,
    FOREIGN KEY (medicament_id) REFERENCES medicaments(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prix DECIMAL(10,2) NOT NULL
);

CREATE TABLE IF NOT EXISTS paiements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    consultation_id INT NULL,
    montant DECIMAL(10,2) NOT NULL,
    mode_paiement ENUM('Espèces','Mobile Money','Carte Bancaire') NOT NULL,
    date_paiement DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (consultation_id) REFERENCES consultations(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS rendez_vous (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    medecin_id INT NOT NULL,
    date_rdv DATE NOT NULL,
    heure TIME NOT NULL,
    statut ENUM('En attente','Confirmé','Annulé','Terminé') DEFAULT 'En attente',
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (medecin_id) REFERENCES medecins(id) ON DELETE CASCADE
);

INSERT INTO users (nom, prenom, username, password, role)
VALUES ('Administrateur', 'Système', 'admin', '$2y$10$5Y6k3lJ9j1vG3R5mY9nR0eF0qlnA7fO4deKQ2Y2YCB7gfmM4sP2bC', 'admin');

INSERT INTO medicaments (nom, description) VALUES
('Paracétamol 500mg', 'Antalgique, antipyrétique'),
('Amoxicilline 500mg', 'Antibiotique'),
('Ibuprofène 400mg', 'Anti-inflammatoire'),
('Oméprazole 20mg', 'Inhibiteur de la pompe à protons'),
('Doliprane 1000mg', 'Antalgique');

INSERT INTO services (nom, prix) VALUES
('Consultation générale', 15.00),
('Consultation spécialiste', 25.00),
('Injection', 5.00),
('Pansement', 8.00);
