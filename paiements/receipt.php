<?php
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

Session::init();

if (!Session::isAuthenticated()) {
    header('Location: ../login.php');
    exit();
}

$paiement_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($paiement_id <= 0) {
    header('Location: list.php');
    exit();
}

$db = Database::getInstance()->getConnection();

$stmt = $db->prepare("
    SELECT p.*, pat.nom, pat.prenom, pat.postnom, pat.telephone, pat.adresse,
           c.date_consultation
    FROM paiements p
    JOIN patients pat ON p.patient_id = pat.id
    LEFT JOIN consultations c ON p.consultation_id = c.id
    WHERE p.id = ?
");
$stmt->execute([$paiement_id]);
$paiement = $stmt->fetch();

if (!$paiement) {
    header('Location: list.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reçu de paiement - HealthCare Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
    @media print {
        .no-print {
            display: none !important;
        }

        .receipt-container {
            box-shadow: none !important;
            border: 1px solid #ddd !important;
        }
    }
    </style>
</head>

<body class="bg-gray-50">
    <div class="min-h-screen flex items-center justify-center p-4">
        <div class="max-w-2xl w-full">
            <!-- Boutons d'action -->
            <div class="no-print mb-4 flex justify-end space-x-3">
                <button onclick="window.print()"
                    class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition">
                    <i class="fas fa-print mr-2"></i>Imprimer
                </button>
                <a href="list.php" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600 transition">
                    <i class="fas fa-arrow-left mr-2"></i>Retour
                </a>
            </div>

            <!-- Reçu -->
            <div class="receipt-container bg-white rounded-xl shadow-lg p-8">
                <!-- En-tête -->
                <div class="text-center border-b border-gray-200 pb-4 mb-4">
                    <h1 class="text-2xl font-bold text-gray-800">HealthCare Manager</h1>
                    <p class="text-gray-600">Système de gestion de centre de santé</p>
                    <p class="text-gray-500 text-sm">Reçu de paiement N°
                        <?php echo str_pad($paiement['id'], 6, '0', STR_PAD_LEFT); ?></p>
                </div>

                <!-- Informations du patient -->
                <div class="mb-4">
                    <h2 class="text-lg font-semibold text-gray-800">Informations du patient</h2>
                    <div class="grid grid-cols-2 gap-2 mt-2">
                        <div>
                            <p class="text-sm text-gray-500">Nom complet</p>
                            <p class="font-medium">
                                <?php echo htmlspecialchars($paiement['prenom'] . ' ' . $paiement['nom'] . ' ' . $paiement['postnom']); ?>
                            </p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Téléphone</p>
                            <p class="font-medium"><?php echo htmlspecialchars($paiement['telephone'] ?? '-'); ?></p>
                        </div>
                        <div class="col-span-2">
                            <p class="text-sm text-gray-500">Adresse</p>
                            <p class="font-medium"><?php echo htmlspecialchars($paiement['adresse'] ?? '-'); ?></p>
                        </div>
                    </div>
                </div>

                <!-- Détails du paiement -->
                <div class="border-t border-gray-200 pt-4 mb-4">
                    <h2 class="text-lg font-semibold text-gray-800">Détails du paiement</h2>
                    <div class="grid grid-cols-2 gap-2 mt-2">
                        <div>
                            <p class="text-sm text-gray-500">Date</p>
                            <p class="font-medium"><?php echo formatDateTime($paiement['date_paiement']); ?></p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Mode de paiement</p>
                            <p class="font-medium"><?php echo htmlspecialchars($paiement['mode_paiement']); ?></p>
                        </div>
                        <?php if ($paiement['consultation_id']): ?>
                        <div class="col-span-2">
                            <p class="text-sm text-gray-500">Consultation</p>
                            <p class="font-medium"><?php echo formatDateTime($paiement['date_consultation']); ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Montant -->
                <div class="border-t border-gray-200 pt-4">
                    <div class="flex justify-between items-center">
                        <span class="text-lg font-semibold text-gray-800">Montant total</span>
                        <span
                            class="text-2xl font-bold text-indigo-600"><?php echo formatCurrency($paiement['montant']); ?></span>
                    </div>
                </div>

                <!-- Pied de page -->
                <div class="border-t border-gray-200 mt-4 pt-4 text-center text-sm text-gray-500">
                    <p>Merci pour votre confiance</p>
                    <p class="mt-1">Ce reçu est généré automatiquement par le système</p>
                    <p class="mt-1"><?php echo date('d/m/Y H:i:s'); ?></p>
                </div>
            </div>
        </div>
    </div>
</body>

</html>