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
$consultation_id = isset($_GET['consultation_id']) ? (int)$_GET['consultation_id'] : 0;
$errors = [];
$success = false;
$consultation = null;

// Vérifier que la consultation existe
if ($consultation_id > 0) {
    $stmt = $db->prepare("
        SELECT c.*, p.nom, p.prenom, p.postnom, m.nom as medecin_nom, m.prenom as medecin_prenom 
        FROM consultations c 
        JOIN patients p ON c.patient_id = p.id 
        JOIN medecins m ON c.medecin_id = m.id 
        WHERE c.id = ?
    ");
    $stmt->execute([$consultation_id]);
    $consultation = $stmt->fetch();
    if (!$consultation) {
        $_SESSION['error_message'] = 'Consultation non trouvée.';
        header('Location: ../consultations/list.php');
        exit();
    }
} else {
    $_SESSION['error_message'] = 'Veuillez sélectionner une consultation pour créer une ordonnance.';
    header('Location: ../consultations/list.php');
    exit();
}

// Récupérer la liste des médicaments
$medicaments = $db->query("SELECT * FROM medicaments ORDER BY nom")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $consultation_id = (int)$_POST['consultation_id'];
    
    try {
        $db->beginTransaction();
        
        // Créer la prescription
        $sql = "INSERT INTO prescriptions (consultation_id) VALUES (?)";
        $stmt = $db->prepare($sql);
        $stmt->execute([$consultation_id]);
        $prescription_id = $db->lastInsertId();
        
        // Ajouter les détails des médicaments
        if (isset($_POST['medicaments']) && is_array($_POST['medicaments'])) {
            $sql = "INSERT INTO prescription_details (prescription_id, medicament_id, dosage, frequence, duree) 
                    VALUES (?, ?, ?, ?, ?)";
            $stmt = $db->prepare($sql);
            
            foreach ($_POST['medicaments'] as $medicament) {
                if (!empty($medicament['medicament_id'])) {
                    $stmt->execute([
                        $prescription_id,
                        $medicament['medicament_id'],
                        $medicament['dosage'] ?? '',
                        $medicament['frequence'] ?? '',
                        $medicament['duree'] ?? ''
                    ]);
                }
            }
        }
        
        $db->commit();
        $success = true;
        $_SESSION['success_message'] = 'Ordonnance créée avec succès !';
        header('Refresh: 2; URL=view.php?id=' . $prescription_id);
        
    } catch (Exception $e) {
        $db->rollback();
        $errors[] = 'Erreur lors de la création: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvelle ordonnance - HealthCare Manager</title>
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
                        <h1 class="text-3xl font-bold text-gray-800">Nouvelle ordonnance</h1>
                        <p class="text-gray-600 mt-1">
                            <i class="fas fa-user mr-2"></i>
                            Patient: <strong><?php echo htmlspecialchars($consultation['prenom'] . ' ' . $consultation['nom'] . ' ' . $consultation['postnom']); ?></strong>
                        </p>
                        <p class="text-gray-500 text-sm">
                            <i class="fas fa-user-md mr-2"></i>
                            Médecin: <?php echo htmlspecialchars($consultation['medecin_prenom'] . ' ' . $consultation['medecin_nom']); ?>
                        </p>
                    </div>
                    <a href="../consultations/list.php" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600 transition">
                        <i class="fas fa-arrow-left mr-2"></i>Retour
                    </a>
                </div>
                
                <?php if ($success): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4">
                    <i class="fas fa-check-circle mr-2"></i>
                    Ordonnance créée avec succès ! Redirection en cours...
                </div>
                <?php endif; ?>
                
                <?php if (!empty($errors)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
                    <ul class="list-disc list-inside">
                        <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="" class="bg-white rounded-xl shadow-sm p-6" id="prescriptionForm">
                    <input type="hidden" name="consultation_id" value="<?php echo $consultation_id; ?>">
                    
                    <div class="mb-4">
                        <div class="flex justify-between items-center">
                            <h3 class="text-lg font-semibold text-gray-800">Médicaments prescrits</h3>
                            <button type="button" onclick="addMedicament()" 
                                    class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition text-sm">
                                <i class="fas fa-plus mr-2"></i>Ajouter un médicament
                            </button>
                        </div>
                    </div>
                    
                    <div id="medicamentsContainer">
                        <!-- Premier médicament -->
                        <div class="medicament-item border border-gray-200 rounded-lg p-4 mb-4">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Médicament *</label>
                                    <select name="medicaments[0][medicament_id]" required
                                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                                        <option value="">Sélectionner un médicament</option>
                                        <?php foreach ($medicaments as $medicament): ?>
                                        <option value="<?php echo $medicament['id']; ?>">
                                            <?php echo htmlspecialchars($medicament['nom']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Dosage</label>
                                    <input type="text" name="medicaments[0][dosage]"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                                           placeholder="Ex: 500mg, 1 comprimé">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Fréquence</label>
                                    <select name="medicaments[0][frequence]"
                                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                                        <option value="">Sélectionner</option>
                                        <option value="1x par jour">1x par jour</option>
                                        <option value="2x par jour">2x par jour</option>
                                        <option value="3x par jour">3x par jour</option>
                                        <option value="4x par jour">4x par jour</option>
                                        <option value="Toutes les 6h">Toutes les 6h</option>
                                        <option value="Toutes les 8h">Toutes les 8h</option>
                                        <option value="Au besoin">Au besoin</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Durée</label>
                                    <input type="text" name="medicaments[0][duree]"
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                                           placeholder="Ex: 7 jours, 1 mois">
                                </div>
                            </div>
                            <div class="mt-2 text-right">
                                <button type="button" onclick="removeMedicament(this)" 
                                        class="text-red-600 hover:text-red-800 text-sm">
                                    <i class="fas fa-trash mr-1"></i>Supprimer
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-6 flex justify-end space-x-3">
                        <a href="../consultations/list.php" class="px-6 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">Annuler</a>
                        <button type="submit" class="px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition">
                            <i class="fas fa-save mr-2"></i>Enregistrer l'ordonnance
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <?php include '../includes/footer.php'; ?>
    </div>
    
    <script>
        let medicamentCount = 1;
        
        function addMedicament() {
            const container = document.getElementById('medicamentsContainer');
            const template = container.querySelector('.medicament-item').cloneNode(true);
            
            // Mettre à jour les indices
            template.querySelectorAll('[name]').forEach(element => {
                element.name = element.name.replace(/\[0\]/g, '[' + medicamentCount + ']');
                if (element.tagName === 'SELECT') {
                    element.selectedIndex = 0;
                } else if (element.tagName === 'INPUT') {
                    element.value = '';
                }
            });
            
            container.appendChild(template);
            medicamentCount++;
        }
        
        function removeMedicament(button) {
            const container = document.getElementById('medicamentsContainer');
            if (container.querySelectorAll('.medicament-item').length > 1) {
                button.closest('.medicament-item').remove();
            } else {
                alert('Vous devez avoir au moins un médicament');
            }
        }
    </script>
</body>
</html>