<?php
// Configuration de l'application
define('APP_NAME', 'HealthCare Manager');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/centre_sante/');
define('DB_HOST', 'localhost');
define('DB_NAME', 'centre_sante');
define('DB_USER', 'root');
define('DB_PASS', '');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('PATIENT_PHOTO_DIR', UPLOAD_DIR . 'patients/');

// Configuration de session
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Mettre à 1 en production avec HTTPS

// Fuseau horaire
date_default_timezone_set('Africa/Kinshasa');

// Activation des erreurs (à désactiver en production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>