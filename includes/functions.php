<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';

function requireAuth($redirect = 'login.php') {
    Session::init();
    if (!Session::isAuthenticated()) {
        header('Location: ' . $redirect);
        exit();
    }
}

function requireRole($roles, $redirect = 'index.php') {
    Session::init();
    if (!Session::isAuthenticated()) {
        header('Location: ' . $redirect);
        exit();
    }
    $roles = (array) $roles;
    if (!in_array(Session::get('user_role'), $roles, true)) {
        header('Location: ' . $redirect);
        exit();
    }
}

function ensureDefaultAdminUser() {
    $db = Database::getInstance()->getConnection();
    $db->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(100) NOT NULL,
        prenom VARCHAR(100) NOT NULL,
        username VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin','medecin','receptionniste','caissier') NOT NULL,
        date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $stmt = $db->query('SELECT COUNT(*) FROM users');
    if ((int) $stmt->fetchColumn() === 0) {
        $db->prepare('INSERT INTO users (nom, prenom, username, password, role) VALUES (?, ?, ?, ?, ?)')
            ->execute(['Administrateur', 'Système', 'admin', password_hash('admin123', PASSWORD_DEFAULT), 'admin']);
    }
}

function loginUser($username, $password) {
    ensureDefaultAdminUser();

    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare('SELECT id, nom, prenom, username, password, role FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        Session::set('user_id', $user['id']);
        Session::set('user_nom', $user['nom']);
        Session::set('user_prenom', $user['prenom']);
        Session::set('user_role', $user['role']);
        Session::set('user_fullname', $user['prenom'] . ' ' . $user['nom']);
        return true;
    }
    return false;
}

// Fonctions utilitaires globales

function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function generatePatientNumber() {
    $prefix = 'PAT';
    $year = date('Y');
    $random = str_pad(rand(1, 99999), 5, '0', STR_PAD_LEFT);
    return $prefix . $year . $random;
}

function formatDate($date, $format = 'd/m/Y') {
    if (empty($date)) return '-';
    return date($format, strtotime($date));
}

function formatDateTime($date, $format = 'd/m/Y H:i') {
    if (empty($date)) return '-';
    return date($format, strtotime($date));
}

function formatCurrency($amount) {
    return number_format($amount, 2, ',', ' ') . ' FC';
}

function getAge($dateNaissance) {
    if (empty($dateNaissance)) return '-';
    $birthDate = new DateTime($dateNaissance);
    $today = new DateTime('today');
    $age = $birthDate->diff($today);
    return $age->y . ' ans';
}

function getStatusBadge($status) {
    $badges = [
        'En attente' => 'bg-yellow-100 text-yellow-800',
        'Confirmé' => 'bg-blue-100 text-blue-800',
        'Annulé' => 'bg-red-100 text-red-800',
        'Terminé' => 'bg-green-100 text-green-800'
    ];
    return isset($badges[$status]) ? $badges[$status] : 'bg-gray-100 text-gray-800';
}

function getGenderBadge($sexe) {
    if ($sexe === 'Masculin') {
        return 'bg-blue-100 text-blue-800';
    }
    return 'bg-pink-100 text-pink-800';
}

function getRoleBadge($role) {
    $badges = [
        'admin' => 'bg-purple-100 text-purple-800',
        'medecin' => 'bg-green-100 text-green-800',
        'receptionniste' => 'bg-blue-100 text-blue-800',
        'caissier' => 'bg-orange-100 text-orange-800'
    ];
    return isset($badges[$role]) ? $badges[$role] : 'bg-gray-100 text-gray-800';
}

function getRoleLabel($role) {
    $labels = [
        'admin' => 'Administrateur',
        'medecin' => 'Médecin',
        'receptionniste' => 'Réceptionniste',
        'caissier' => 'Caissier'
    ];
    return isset($labels[$role]) ? $labels[$role] : $role;
}

function uploadFile($file, $targetDir, $allowedTypes = ['jpg', 'jpeg', 'png', 'gif']) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Erreur lors du téléchargement du fichier'];
    }
    
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowedTypes)) {
        return ['success' => false, 'message' => 'Type de fichier non autorisé'];
    }
    
    $fileName = uniqid() . '.' . $extension;
    $targetPath = $targetDir . $fileName;
    
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }
    
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => true, 'filename' => $fileName];
    }
    
    return ['success' => false, 'message' => 'Erreur lors du déplacement du fichier'];
}

function deleteFile($filePath) {
    if (file_exists($filePath)) {
        return unlink($filePath);
    }
    return false;
}

function generatePDFReceipt($data) {
    // Cette fonction sera implémentée plus tard avec une librairie PDF
    return true;
}

function getPagination($totalItems, $currentPage = 1, $itemsPerPage = 10) {
    $totalPages = ceil($totalItems / $itemsPerPage);
    return [
        'current_page' => $currentPage,
        'total_pages' => $totalPages,
        'items_per_page' => $itemsPerPage,
        'total_items' => $totalItems,
        'has_previous' => $currentPage > 1,
        'has_next' => $currentPage < $totalPages,
        'previous_page' => $currentPage - 1,
        'next_page' => $currentPage + 1
    ];
}

function getDashboardStats() {
    $db = Database::getInstance()->getConnection();
    
    $stats = [];
    
    // Nombre de patients
    $stmt = $db->query("SELECT COUNT(*) as count FROM patients");
    $stats['patients'] = $stmt->fetch()['count'];
    
    // Nombre de médecins
    $stmt = $db->query("SELECT COUNT(*) as count FROM medecins");
    $stats['medecins'] = $stmt->fetch()['count'];
    
    // Consultations aujourd'hui
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM consultations WHERE DATE(date_consultation) = CURDATE()");
    $stmt->execute();
    $stats['consultations_jour'] = $stmt->fetch()['count'];
    
    // Revenus du jour
    $stmt = $db->prepare("SELECT SUM(montant) as total FROM paiements WHERE DATE(date_paiement) = CURDATE()");
    $stmt->execute();
    $result = $stmt->fetch();
    $stats['revenus_jour'] = $result['total'] ?? 0;
    
    // Revenus du mois
    $stmt = $db->prepare("SELECT SUM(montant) as total FROM paiements WHERE MONTH(date_paiement) = MONTH(CURDATE()) AND YEAR(date_paiement) = YEAR(CURDATE())");
    $stmt->execute();
    $result = $stmt->fetch();
    $stats['revenus_mois'] = $result['total'] ?? 0;
    
    // Rendez-vous aujourd'hui
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM rendez_vous WHERE date_rdv = CURDATE() AND statut != 'Annulé'");
    $stmt->execute();
    $stats['rendez_vous_jour'] = $stmt->fetch()['count'];
    
    return $stats;
}

function getRecentActivities($limit = 10) {
    $db = Database::getInstance()->getConnection();
    
    $activities = [];
    
    // Dernières consultations
    $stmt = $db->prepare("
        SELECT c.*, p.nom as patient_nom, p.prenom as patient_prenom, 
               m.nom as medecin_nom, m.prenom as medecin_prenom
        FROM consultations c
        JOIN patients p ON c.patient_id = p.id
        JOIN medecins m ON c.medecin_id = m.id
        ORDER BY c.date_consultation DESC
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    $activities['consultations'] = $stmt->fetchAll();
    
    // Derniers paiements
    $stmt = $db->prepare("
        SELECT p.*, pat.nom as patient_nom, pat.prenom as patient_prenom
        FROM paiements p
        JOIN patients pat ON p.patient_id = pat.id
        ORDER BY p.date_paiement DESC
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    $activities['paiements'] = $stmt->fetchAll();
    
    return $activities;
}

/**
 * Récupère les données des consultations mensuelles pour l'année en cours
 * @return array Tableau avec les mois et leurs comptes
 */
function getMonthlyConsultationsData() {
    $db = Database::getInstance()->getConnection();
    
    // Récupérer l'année en cours
    $currentYear = date('Y');
    
    // Requête pour compter les consultations par mois
    $sql = "SELECT 
                MONTH(date_consultation) as month_num,
                DATE_FORMAT(date_consultation, '%b') as month,
                COUNT(*) as count
            FROM consultations 
            WHERE YEAR(date_consultation) = :year
            GROUP BY MONTH(date_consultation), DATE_FORMAT(date_consultation, '%b')
            ORDER BY MONTH(date_consultation) ASC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([':year' => $currentYear]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Initialiser tous les mois avec 0
    $allMonths = [
        'Jan' => 0, 'Fév' => 0, 'Mar' => 0, 'Avr' => 0,
        'Mai' => 0, 'Juin' => 0, 'Juil' => 0, 'Aoû' => 0,
        'Sep' => 0, 'Oct' => 0, 'Nov' => 0, 'Déc' => 0
    ];
    
    // Remplir avec les données réelles
    foreach ($results as $row) {
        $allMonths[$row['month']] = (int)$row['count'];
    }
    
    // Convertir en tableau pour l'affichage
    $monthlyData = [];
    foreach ($allMonths as $month => $count) {
        $monthlyData[] = ['month' => $month, 'count' => $count];
    }
    
    return $monthlyData;
}

/**
 * Récupère les consultations mensuelles pour une année spécifique
 * @param int $year Année à récupérer
 * @return array Tableau associatif mois => nombre
 */
function getMonthlyConsultationsByYear($year = null) {
    if ($year === null) {
        $year = date('Y');
    }
    
    $db = Database::getInstance()->getConnection();
    
    $sql = "SELECT 
                MONTH(date_consultation) as month_num,
                DATE_FORMAT(date_consultation, '%b') as month,
                COUNT(*) as count
            FROM consultations 
            WHERE YEAR(date_consultation) = :year
            GROUP BY MONTH(date_consultation), DATE_FORMAT(date_consultation, '%b')
            ORDER BY MONTH(date_consultation) ASC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute([':year' => $year]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Initialiser tous les mois avec 0
    $allMonths = [
        'Jan' => 0, 'Fév' => 0, 'Mar' => 0, 'Avr' => 0,
        'Mai' => 0, 'Juin' => 0, 'Juil' => 0, 'Aoû' => 0,
        'Sep' => 0, 'Oct' => 0, 'Nov' => 0, 'Déc' => 0
    ];
    
    // Remplir avec les données réelles
    foreach ($results as $row) {
        $allMonths[$row['month']] = (int)$row['count'];
    }
    
    return $allMonths;
}
?>