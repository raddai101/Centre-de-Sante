<?php
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

Session::init();

if (!Session::isAuthenticated()) {
    header('Location: ../login.php');
    exit();
}

if (!Session::hasRole('admin') && !Session::hasRole('caissier')) {
    header('Location: ../index.php');
    exit();
}

$db = Database::getInstance()->getConnection();
$errors = [];
$success = false;

// Récupérer la liste des patients et services
$patients = $db->query("SELECT id, nom, prenom, postnom FROM patients ORDER BY nom")->fetchAll();
$services = $db->query("SELECT * FROM services ORDER BY nom")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patient_id = (int)$_POST['patient_id'];
    $consultation_id = !empty($_POST['consultation_id']) ? (int)$_POST['consultation_id'] : null;
    $montant = (float)$_POST['montant'];
    $mode_paiement = $_POST['mode_paiement'] ?? '';
    $description = sanitizeInput($_POST['description'] ?? '');
    
    if ($patient_id <= 0) $errors[] = 'Veuillez sélectionner un patient';
    if ($montant <= 0) $errors[] = 'Le montant doit être supérieur à 0';
    if (empty($mode_paiement)) $errors[] = 'Veuillez sélectionner un mode de paiement';
    
    if (empty($errors)) {
        try {
            $sql = "INSERT INTO paiements (patient_id, consultation_id, montant, mode_paiement) 
                    VALUES (?, ?, ?, ?)";
            $stmt = $db->prepare($sql);
            $stmt->execute([$patient_id, $consultation_id, $montant, $mode_paiement]);
            
            $paiement_id = $db->lastInsertId();
            $success = true;
            $_SESSION['success_message'] = 'Paiement enregistré avec succès !';
            
            // Rediriger vers le reçu
            header('Location: receipt.php?id=' . $paiement_id);
            exit();
            
        } catch (PDOException $e) {
            $errors[] = 'Erreur lors de l\'enregistrement: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouveau paiement - HealthCare Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include '../includes/sidebar.php'; ?>
    
    <div class="ml-64 min-h-screen">
        <?php include '../includes/navbar.php'; ?>
        
        <div class="p-6">
            <div class="max-w-2xl mx-auto">
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-800">Nouveau paiement</h1>
                        <p class="text-gray-600 mt-1">Enregistrer un paiement</p>
                    </div>
                    <a href="list.php" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600 transition">
                        <i class="fas fa-arrow-left mr-2"></i>Retour
                    </a>
                </div>
                
                <?php if (!empty($errors)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
                    <ul class="list-disc list-inside">
                        <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="bg-white rounded-xl shadow-sm p-6">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Patient *</label>
                            <select name="patient_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                                <option value="">Sélectionner un patient</option>
                                <?php foreach ($patients as $patient): ?>
                                <option value="<?php echo $patient['id']; ?>">
                                    <?php echo htmlspecialchars($patient['prenom'] . ' ' . $patient['nom'] . ' ' . $patient['postnom']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Consultation (optionnel)</label>
                            <select name="consultation_id" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                                <option value="">Sans consultation</option>
                                <?php
                                $consultations = $db->query("
                                    SELECT c.*, p.nom, p.prenom 
                                    FROM consultations c 
                                    JOIN patients p ON c.patient_id = p.id 
                                    ORDER BY c.date_consultation DESC 
                                    LIMIT 50
                                ")->fetchAll();
                                foreach ($consultations as $consultation):
                                ?>
                                <option value="<?php echo $consultation['id']; ?>">
                                    <?php echo formatDate($consultation['date_consultation']); ?> - 
                                    <?php echo htmlspecialchars($consultation['prenom'] . ' ' . $consultation['nom']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Montant (FC) *</label>
                            <input type="number" name="montant" step="0.01" required
                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Mode de paiement *</label>
                            <select name="mode_paiement" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                                <option value="">Sélectionner</option>
                                <option value="Espèces">Espèces</option>
                                <option value="Mobile Money">Mobile Money</option>
                                <option value="Carte Bancaire">Carte Bancaire</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mt-6 flex justify-end space-x-3">
                        <a href="list.php" class="px-6 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">Annuler</a>
                        <button type="submit" class="px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition">
                            <i class="fas fa-save mr-2"></i>Enregistrer et imprimer
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <?php include '../includes/footer.php'; ?>
    </div>
</body>
</html>