<?php
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

requireAuth('../login.php');
requireRole(['admin', 'receptionniste'], '../index.php');

$db = Database::getInstance()->getConnection();
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Récupérer les données
    $nom = sanitizeInput($_POST['nom'] ?? '');
    $postnom = sanitizeInput($_POST['postnom'] ?? '');
    $prenom = sanitizeInput($_POST['prenom'] ?? '');
    $sexe = $_POST['sexe'] ?? '';
    $date_naissance = $_POST['date_naissance'] ?? '';
    $telephone = sanitizeInput($_POST['telephone'] ?? '');
    $adresse = sanitizeInput($_POST['adresse'] ?? '');
    $groupe_sanguin = $_POST['groupe_sanguin'] ?? '';
    $allergies = sanitizeInput($_POST['allergies'] ?? '');
    $personne_contact = sanitizeInput($_POST['personne_contact'] ?? '');
    $telephone_contact = sanitizeInput($_POST['telephone_contact'] ?? '');
    
    // Validation
    if (empty($nom)) $errors[] = 'Le nom est requis';
    if (empty($prenom)) $errors[] = 'Le prénom est requis';
    if (empty($sexe)) $errors[] = 'Le sexe est requis';
    if (empty($date_naissance)) $errors[] = 'La date de naissance est requise';
    
    // Upload de la photo
    $photo = '';
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = uploadFile($_FILES['photo'], PATIENT_PHOTO_DIR);
        if ($uploadResult['success']) {
            $photo = $uploadResult['filename'];
        } else {
            $errors[] = $uploadResult['message'];
        }
    }
    
    if (empty($errors)) {
        try {
            $numero_dossier = generatePatientNumber();
            
            $sql = "INSERT INTO patients (numero_dossier, nom, postnom, prenom, sexe, date_naissance, 
                                           telephone, adresse, groupe_sanguin, allergies, photo, 
                                           personne_contact, telephone_contact) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $db->prepare($sql);
            $stmt->execute([
                $numero_dossier, $nom, $postnom, $prenom, $sexe, $date_naissance,
                $telephone, $adresse, $groupe_sanguin, $allergies, $photo,
                $personne_contact, $telephone_contact
            ]);
            
            $success = true;
            $_SESSION['success_message'] = 'Patient ajouté avec succès !';
            
            // Rediriger vers la liste après 2 secondes
            header('Refresh: 2; URL=list.php');
            
        } catch (PDOException $e) {
            $errors[] = 'Erreur lors de l\'ajout du patient: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un patient - HealthCare Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>

<body class="bg-gray-50">
    <?php include '../includes/sidebar.php'; ?>

    <div class="ml-64 min-h-screen">
        <?php include '../includes/navbar.php'; ?>

        <div class="p-6">
            <div class="max-w-4xl mx-auto">
                <!-- En-tête -->
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-800">Ajouter un patient</h1>
                        <p class="text-gray-600 mt-1">Enregistrer un nouveau patient dans le système</p>
                    </div>
                    <a href="list.php" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600 transition">
                        <i class="fas fa-arrow-left mr-2"></i>Retour
                    </a>
                </div>

                <!-- Messages -->
                <?php if ($success): ?>
                <div
                    class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4 flex items-center">
                    <i class="fas fa-check-circle mr-2"></i>
                    Patient ajouté avec succès ! Redirection en cours...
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

                <!-- Formulaire -->
                <form method="POST" action="" enctype="multipart/form-data" class="bg-white rounded-xl shadow-sm p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Informations personnelles -->
                        <div class="md:col-span-2">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b border-gray-200 pb-2">
                                <i class="fas fa-user mr-2 text-indigo-600"></i>Informations personnelles
                            </h3>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nom *</label>
                            <input type="text" name="nom" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                                value="<?php echo htmlspecialchars($_POST['nom'] ?? ''); ?>">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Postnom</label>
                            <input type="text" name="postnom"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                                value="<?php echo htmlspecialchars($_POST['postnom'] ?? ''); ?>">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Prénom *</label>
                            <input type="text" name="prenom" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                                value="<?php echo htmlspecialchars($_POST['prenom'] ?? ''); ?>">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Sexe *</label>
                            <select name="sexe" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                                <option value="">Sélectionner</option>
                                <option value="Masculin"
                                    <?php echo (isset($_POST['sexe']) && $_POST['sexe'] == 'Masculin') ? 'selected' : ''; ?>>
                                    Masculin</option>
                                <option value="Feminin"
                                    <?php echo (isset($_POST['sexe']) && $_POST['sexe'] == 'Feminin') ? 'selected' : ''; ?>>
                                    Féminin</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date de naissance *</label>
                            <input type="date" name="date_naissance" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                                value="<?php echo htmlspecialchars($_POST['date_naissance'] ?? ''); ?>">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Téléphone</label>
                            <input type="tel" name="telephone"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                                value="<?php echo htmlspecialchars($_POST['telephone'] ?? ''); ?>">
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Adresse</label>
                            <input type="text" name="adresse"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                                value="<?php echo htmlspecialchars($_POST['adresse'] ?? ''); ?>">
                        </div>

                        <!-- Informations médicales -->
                        <div class="md:col-span-2">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b border-gray-200 pb-2">
                                <i class="fas fa-notes-medical mr-2 text-indigo-600"></i>Informations médicales
                            </h3>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Groupe sanguin</label>
                            <select name="groupe_sanguin"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                                <option value="">Non renseigné</option>
                                <?php 
                                $groups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
                                foreach ($groups as $group):
                                ?>
                                <option value="<?php echo $group; ?>"
                                    <?php echo (isset($_POST['groupe_sanguin']) && $_POST['groupe_sanguin'] == $group) ? 'selected' : ''; ?>>
                                    <?php echo $group; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Photo</label>
                            <input type="file" name="photo" accept="image/*"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                            <p class="text-xs text-gray-500 mt-1">Format acceptés: JPG, PNG, GIF (max 2MB)</p>
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Allergies</label>
                            <textarea name="allergies" rows="2"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                                placeholder="Liste des allergies (séparées par des virgules)"><?php echo htmlspecialchars($_POST['allergies'] ?? ''); ?></textarea>
                        </div>

                        <!-- Contact d'urgence -->
                        <div class="md:col-span-2">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4 border-b border-gray-200 pb-2">
                                <i class="fas fa-phone-alt mr-2 text-indigo-600"></i>Contact d'urgence
                            </h3>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Personne à contacter</label>
                            <input type="text" name="personne_contact"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                                value="<?php echo htmlspecialchars($_POST['personne_contact'] ?? ''); ?>">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Téléphone du contact</label>
                            <input type="tel" name="telephone_contact"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                                value="<?php echo htmlspecialchars($_POST['telephone_contact'] ?? ''); ?>">
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end space-x-3">
                        <a href="list.php"
                            class="px-6 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">Annuler</a>
                        <button type="submit"
                            class="px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition">
                            <i class="fas fa-save mr-2"></i>Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <?php include '../includes/footer.php'; ?>
    </div>
</body>

</html>