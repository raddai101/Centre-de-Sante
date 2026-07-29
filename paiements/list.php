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
$stmt = $db->prepare("SELECT p.*, pat.nom AS patient_nom, pat.prenom AS patient_prenom FROM paiements p JOIN patients pat ON p.patient_id = pat.id ORDER BY p.date_paiement DESC");
$stmt->execute();
$paiements = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paiements - HealthCare Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include '../includes/sidebar.php'; ?>
    <div class="ml-64 min-h-screen">
        <?php include '../includes/navbar.php'; ?>
        <div class="p-6">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-gray-800">Paiements</h1>
                    <p class="text-gray-600 mt-1">Historique des paiements du centre</p>
                </div>
                <a href="add.php" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition">
                    <i class="fas fa-plus mr-2"></i>Nouveau paiement
                </a>
            </div>

            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Montant</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Mode</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($paiements as $paiement): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 text-sm text-gray-800"><?php echo htmlspecialchars($paiement['patient_prenom'] . ' ' . $paiement['patient_nom']); ?></td>
                            <td class="px-6 py-4 text-sm text-gray-800"><?php echo formatCurrency($paiement['montant']); ?></td>
                            <td class="px-6 py-4 text-sm text-gray-800"><?php echo htmlspecialchars($paiement['mode_paiement']); ?></td>
                            <td class="px-6 py-4 text-sm text-gray-500"><?php echo formatDateTime($paiement['date_paiement']); ?></td>
                            <td class="px-6 py-4 text-sm">
                                <a href="receipt.php?id=<?php echo $paiement['id']; ?>" class="text-indigo-600 hover:text-indigo-800"><i class="fas fa-receipt"></i></a>
                                <?php if (Session::isAdmin()): ?>
                                <a href="delete.php?id=<?php echo $paiement['id']; ?>" class="ml-3 text-red-600 hover:text-red-800" onclick="return confirm('Supprimer ce paiement ?')"><i class="fas fa-trash"></i></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php include '../includes/footer.php'; ?>
    </div>
</body>
</html>
