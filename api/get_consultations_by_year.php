<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../config/session.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

// Vérifier l'authentification
Session::init();
if (!Session::isAuthenticated()) {
    http_response_code(401);
    echo json_encode(['error' => 'Non authentifié']);
    exit;
}

// Récupérer l'année
$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');

// Récupérer les données
$data = getMonthlyConsultationsByYear($year);

// Format pour le graphique
$labels = array_keys($data);
$values = array_values($data);

echo json_encode([
    'labels' => $labels,
    'data' => $values,
    'year' => $year,
    'total' => array_sum($values)
]);
?>