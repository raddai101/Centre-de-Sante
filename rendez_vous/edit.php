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
$errors = [];
$success = false;
$patients = $db->query('SELECT id, prenom, nom, postnom FROM patients ORDER BY nom')->fetchAll();
$medecins = $db->query('SELECT id, prenom, nom FROM medecins ORDER BY nom')->fetchAll();

$stmt = $db->prepare('SELECT * FROM rendez_vous WHERE id = ?');
$stmt->execute([$id]);
$rdv = $stmt->fetch();

if (!$rdv) {
    header('Location: list.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patient_id = (int)$_POST['patient_id'];
    $medecin_id = (int)$_POST['medecin_id'];
    $date_rdv = $_POST['date_rdv'] ?? '';
    $heure = $_POST['heure'] ?? '';
    $statut = $_POST['statut'] ?? 'En attente';

    if ($patient_id <= 0) $errors[] = 'Veuillez choisir un patient';
    if ($medecin_id <= 0) $errors[] = 'Veuillez choisir un médecin';
    if (empty($date_rdv)) $errors[] = 'La date du rendez-vous est requise';
    if (empty($heure)) $errors[] = 'L’heure du rendez-vous est requise';

    if (empty($errors)) {
        $stmt = $db->prepare('UPDATE rendez_vous SET patient_id = ?, medecin_id = ?, date_rdv = ?, heure = ?, statut = ? WHERE id = ?');
        $stmt->execute([$patient_id, $medecin_id, $date_rdv, $heure, $statut, $id]);
        $success = true;
        $rdv = ['patient_id' => $patient_id, 'medecin_id' => $medecin_id, 'date_rdv' => $date_rdv, 'heure' => $heure, 'statut' => $statut];
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier rendez-vous - HealthCare Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include '../includes/sidebar.php'; ?>
    <div class="ml-64 min-h-screen">
        <?php include '../includes/navbar.php'; ?>
        <div class="p-6">
            <div class="max-w-2xl mx-auto bg-white rounded-xl shadow-sm p-6">
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-800">Modifier le rendez-vous</h1>
                        <p class="text-gray-600 mt-1">Mettre à jour la planification</p>
                    </div>
                    <a href="list.php" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600 transition"><i class="fas fa-arrow-left mr-2"></i>Retour</a>
                </div>
                <?php if ($success): ?><div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4"><i class="fas fa-check-circle mr-2"></i> Rendez-vous mis à jour.</div><?php endif; ?>
                <?php if (!empty($errors)): ?><div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4"><ul class="list-disc list-inside"><?php foreach ($errors as $error): ?><li><?php echo htmlspecialchars($error); ?></li><?php endforeach; ?></ul></div><?php endif; ?>
                <form method="POST" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Patient *</label>
                        <select name="patient_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                            <?php foreach ($patients as $patient): ?><option value="<?php echo $patient['id']; ?>" <?php echo ($rdv['patient_id'] == $patient['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($patient['prenom'] . ' ' . $patient['nom'] . ' ' . $patient['postnom']); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Médecin *</label>
                        <select name="medecin_id" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                            <?php foreach ($medecins as $medecin): ?><option value="<?php echo $medecin['id']; ?>" <?php echo ($rdv['medecin_id'] == $medecin['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($medecin['prenom'] . ' ' . $medecin['nom']); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div><label class="block text-sm font-medium text-gray-700 mb-2">Date *</label><input type="date" name="date_rdv" required value="<?php echo htmlspecialchars($rdv['date_rdv']); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"></div>
                        <div><label class="block text-sm font-medium text-gray-700 mb-2">Heure *</label><input type="time" name="heure" required value="<?php echo htmlspecialchars($rdv['heure']); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"></div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Statut</label>
                        <select name="statut" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                            <?php foreach (['En attente','Confirmé','Terminé','Annulé'] as $status): ?><option value="<?php echo $status; ?>" <?php echo ($rdv['statut'] == $status) ? 'selected' : ''; ?>><?php echo $status; ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="flex justify-end space-x-3"><a href="list.php" class="px-6 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">Annuler</a><button type="submit" class="px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition"><i class="fas fa-save mr-2"></i>Enregistrer</button></div>
                </form>
            </div>
        </div>
        <?php include '../includes/footer.php'; ?>
    </div>
</body>
</html>
