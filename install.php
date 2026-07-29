<?php
require_once 'config/database.php';

echo "<h1>Installation de HealthCare Manager</h1>";

try {
    $db = Database::getInstance()->getConnection();
    
    // Vérifier si la table users existe
    $stmt = $db->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: orange;'>⚠️ La base de données est déjà installée.</p>";
        echo "<p>Si vous voulez réinitialiser, supprimez toutes les tables et réexécutez ce script.</p>";
        exit();
    }
    
    echo "<p>📁 Création des tables...</p>";
    
    // Créer un utilisateur admin
    $password = password_hash('admin123', PASSWORD_DEFAULT);
    
    $sqls = [
        "CREATE TABLE users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(100) NOT NULL,
            prenom VARCHAR(100) NOT NULL,
            username VARCHAR(100) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role ENUM('admin','medecin','receptionniste','caissier') NOT NULL,
            date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        
        "INSERT INTO users (nom, prenom, username, password, role) 
         VALUES ('Administrateur', 'Système', 'admin', '$password', 'admin')",
        
        "CREATE TABLE patients (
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
        )",
        
        "CREATE TABLE medecins (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(100) NOT NULL,
            prenom VARCHAR(100) NOT NULL,
            specialite VARCHAR(100),
            telephone VARCHAR(20),
            email VARCHAR(100),
            date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )",
        
        "CREATE TABLE consultations (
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
        )",
        
        "CREATE TABLE medicaments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(150) NOT NULL,
            description TEXT
        )",
        
        "INSERT INTO medicaments (nom, description) VALUES 
            ('Paracétamol 500mg', 'Antalgique, antipyrétique'),
            ('Amoxicilline 500mg', 'Antibiotique'),
            ('Ibuprofène 400mg', 'Anti-inflammatoire'),
            ('Oméprazole 20mg', 'Inhibiteur de la pompe à protons'),
            ('Doliprane 1000mg', 'Antalgique')",
        
        "CREATE TABLE prescriptions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            consultation_id INT NOT NULL,
            date_prescription DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (consultation_id) REFERENCES consultations(id) ON DELETE CASCADE
        )",
        
        "CREATE TABLE prescription_details (
            id INT AUTO_INCREMENT PRIMARY KEY,
            prescription_id INT NOT NULL,
            medicament_id INT NOT NULL,
            dosage VARCHAR(100),
            frequence VARCHAR(100),
            duree VARCHAR(100),
            FOREIGN KEY (prescription_id) REFERENCES prescriptions(id) ON DELETE CASCADE,
            FOREIGN KEY (medicament_id) REFERENCES medicaments(id) ON DELETE CASCADE
        )",
        
        "CREATE TABLE services (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(100) NOT NULL,
            prix DECIMAL(10,2) NOT NULL
        )",
        
        "INSERT INTO services (nom, prix) VALUES 
            ('Consultation générale', 15.00),
            ('Consultation spécialiste', 25.00),
            ('Injection', 5.00),
            ('Pansement', 8.00)  ",
        
        "CREATE TABLE paiements (
            id INT AUTO_INCREMENT PRIMARY KEY,
            patient_id INT NOT NULL,
            consultation_id INT NULL,
            montant DECIMAL(10,2) NOT NULL,
            mode_paiement ENUM('Espèces','Mobile Money','Carte Bancaire') NOT NULL,
            date_paiement DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
            FOREIGN KEY (consultation_id) REFERENCES consultations(id) ON DELETE SET NULL
        )",
        
        "CREATE TABLE rendez_vous (
            id INT AUTO_INCREMENT PRIMARY KEY,
            patient_id INT NOT NULL,
            medecin_id INT NOT NULL,
            date_rdv DATE NOT NULL,
            heure TIME NOT NULL,
            statut ENUM('En attente','Confirmé','Annulé','Terminé') DEFAULT 'En attente',
            FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
            FOREIGN KEY (medecin_id) REFERENCES medecins(id) ON DELETE CASCADE
        )"
    ];
    
    foreach ($sqls as $sql) {
        $db->exec($sql);
        echo "<p>✓ Exécuté: " . substr($sql, 0, 50) . "...</p>";
    }
    
    echo "<h2 style='color: green;'>✅ Installation terminée avec succès !</h2>";
    echo "<p>Identifiants de connexion:</p>";
    echo "<ul>";
    echo "<li><strong>Nom d'utilisateur:</strong> admin</li>";
    echo "<li><strong>Mot de passe:</strong> admin123</li>";
    echo "</ul>";
    echo "<p><a href='login.php'>Se connecter</a></p>";
    echo "<p style='color: red; font-weight: bold;'>⚠️ Supprimez ce fichier (install.php) après l'installation pour des raisons de sécurité.</p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Erreur: " . $e->getMessage() . "</p>";
}
?>