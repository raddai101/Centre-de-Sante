<?php
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

Session::init();

if (!Session::isAuthenticated()) {
    header('Location: ../login.php');
    exit();
}

$db = Database::getInstance()->getConnection();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $db->prepare("SELECT c.*, p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_dossier, m.nom AS medecin_nom, m.prenom AS medecin_prenom FROM consultations c JOIN patients p ON c.patient_id = p.id JOIN medecins m ON c.medecin_id = m.id WHERE c.id = ?");
$stmt->execute([$id]);
$consultation = $stmt->fetch();

if (!$consultation) {
    header('Location: list.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détail consultation - HealthCare Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include '../includes/sidebar.php'; ?>
    <div class="ml-64 min-h-screen">
        <?php include '../includes/navbar.php'; ?>
        <div class="p-6">
            <div class="max-w-4xl mx-auto bg-white rounded-xl shadow-sm p-6">
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-800">Détail de la consultation</h1>
                        <p class="text-gray-600 mt-1">Consultation du patient <?php echo htmlspecialchars($consultation['patient_prenom'] . ' ' . $consultation['patient_nom']); ?></p>
                    </div>
                    <a href="list.php" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600 transition">
                        <i class="fas fa-arrow-left mr-2"></i>Retour
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-sm text-gray-500">Patient</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($consultation['patient_prenom'] . ' ' . $consultation['patient_nom']); ?></p>
                        <p class="text-sm text-gray-500">Dossier: <?php echo htmlspecialchars($consultation['numero_dossier']); ?></p>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-sm text-gray-500">Médecin</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($consultation['medecin_prenom'] . ' ' . $consultation['medecin_nom']); ?></p>
                        <p class="text-sm text-gray-500">Date: <?php echo formatDateTime($consultation['date_consultation']); ?></p>
                    </div>
                    <div class="md:col-span-2 bg-gray-50 rounded-lg p-4">
                        <p class="text-sm text-gray-500">Symptômes</p>
                        <p class="mt-1 text-gray-700"><?php echo nl2br(htmlspecialchars($consultation['symptomes'] ?? '-')); ?></p>
                    </div>
                    <div class="md:col-span-2 bg-gray-50 rounded-lg p-4">
                        <p class="text-sm text-gray-500">Diagnostic</p>
                        <p class="mt-1 text-gray-700"><?php echo nl2br(htmlspecialchars($consultation['diagnostic'] ?? '-')); ?></p>
                    </div>
                    <div class="md:col-span-2 bg-gray-50 rounded-lg p-4">
                        <p class="text-sm text-gray-500">Observations</p>
                        <p class="mt-1 text-gray-700"><?php echo nl2br(htmlspecialchars($consultation['observation'] ?? '-')); ?></p>
                    </div>
                </div>
            </div>
        </div>
        <?php include '../includes/footer.php'; ?>
    </div>
</body>
</html>
