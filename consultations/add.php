<?php
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

Session::init();

if (!Session::isAuthenticated()) {
    header('Location: ../login.php');
    exit();
}

if (!Session::hasRole('admin') && !Session::hasRole('medecin')) {
    header('Location: ../index.php');
    exit();
}

$db = Database::getInstance()->getConnection();
$errors = [];
$success = false;

// Récupérer la liste des patients et médecins
$patients = $db->query("SELECT id, nom, prenom, postnom FROM patients ORDER BY nom")->fetchAll();
$medecins = $db->query("SELECT id, nom, prenom FROM medecins ORDER BY nom")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patient_id = (int)$_POST['patient_id'];
    $medecin_id = (int)$_POST['medecin_id'];
    $poids = (float)$_POST['poids'];
    $taille = (float)$_POST['taille'];
    $temperature = (float)$_POST['temperature'];
    $tension = sanitizeInput($_POST['tension'] ?? '');
    $symptomes = sanitizeInput($_POST['symptomes'] ?? '');
    $diagnostic = sanitizeInput($_POST['diagnostic'] ?? '');
    $observation = sanitizeInput($_POST['observation'] ?? '');
    
    if ($patient_id <= 0) $errors[] = 'Veuillez sélectionner un patient';
    if ($medecin_id <= 0) $errors[] = 'Veuillez sélectionner un médecin';
    
    if (empty($errors)) {
        try {
            $sql = "INSERT INTO consultations (patient_id, medecin_id, poids, taille, temperature, tension, symptomes, diagnostic, observation) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $db->prepare($sql);
            $stmt->execute([$patient_id, $medecin_id, $poids, $taille, $temperature, $tension, $symptomes, $diagnostic, $observation]);
            
            $consultation_id = $db->lastInsertId();
            $success = true;
            $_SESSION['success_message'] = 'Consultation enregistrée avec succès !';
            
            // Rediriger vers la page de l'ordonnance
            header('Location: ../prescriptions/add.php?consultation_id=' . $consultation_id);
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
    <title>Nouvelle consultation - HealthCare Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>

<body class="bg-gray-50">
    <?php include '../includes/sidebar.php'; ?>

    <div class="ml-64 min-h-screen">
        <?php include '../includes/navbar.php'; ?>

        <div class="p-6">
            <div class="max-w-4xl mx-auto">
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-800">Nouvelle consultation</h1>
                        <p class="text-gray-600 mt-1">Enregistrer une consultation médicale</p>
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
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Sélection patient et médecin -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Patient *</label>
                            <select name="patient_id" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                                <option value="">Sélectionner un patient</option>
                                <?php foreach ($patients as $patient): ?>
                                <option value="<?php echo $patient['id']; ?>">
                                    <?php echo htmlspecialchars($patient['prenom'] . ' ' . $patient['nom'] . ' ' . $patient['postnom']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Médecin *</label>
                            <select name="medecin_id" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                                <option value="">Sélectionner un médecin</option>
                                <?php foreach ($medecins as $medecin): ?>
                                <option value="<?php echo $medecin['id']; ?>">
                                    <?php echo htmlspecialchars($medecin['prenom'] . ' ' . $medecin['nom']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Signes vitaux -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Poids (kg)</label>
                            <input type="number" name="poids" step="0.1"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Taille (cm)</label>
                            <input type="number" name="taille" step="0.1"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Température (°C)</label>
                            <input type="number" name="temperature" step="0.1"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Tension artérielle</label>
                            <input type="text" name="tension"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                                placeholder="Ex: 120/80">
                        </div>

                        <!-- Symptômes et diagnostic -->
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Symptômes</label>
                            <textarea name="symptomes" rows="3"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                                placeholder="Décrivez les symptômes du patient"></textarea>
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Diagnostic</label>
                            <textarea name="diagnostic" rows="3"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                                placeholder="Diagnostic médical"></textarea>
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Observations</label>
                            <textarea name="observation" rows="2"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                                placeholder="Observations supplémentaires"></textarea>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end space-x-3">
                        <a href="list.php"
                            class="px-6 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">Annuler</a>
                        <button type="submit"
                            class="px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition">
                            <i class="fas fa-save mr-2"></i>Enregistrer et continuer
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <?php include '../includes/footer.php'; ?>
    </div>
</body>

</html>