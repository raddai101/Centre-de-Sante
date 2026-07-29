<?php
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

requireAuth('../login.php');
requireRole(['admin'], '../index.php');

$db = Database::getInstance()->getConnection();
$stats = getDashboardStats();

$stmt = $db->prepare("SELECT MONTH(date_consultation) AS mois, COUNT(*) AS total FROM consultations WHERE YEAR(date_consultation) = YEAR(CURDATE()) GROUP BY MONTH(date_consultation) ORDER BY MONTH(date_consultation)");
$stmt->execute();
$monthlyRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$labels = ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'];
$monthlyData = array_fill(0, 12, 0);
foreach ($monthlyRows as $row) {
    $monthlyData[(int)$row['mois'] - 1] = (int)$row['total'];
}

$activities = getRecentActivities(6);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistiques - HealthCare Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-50">
    <?php include '../includes/sidebar.php'; ?>

    <div class="ml-64 min-h-screen">
        <?php include '../includes/navbar.php'; ?>

        <div class="p-6">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-gray-800">Statistiques</h1>
                    <p class="text-gray-600 mt-1">Vue d’ensemble de l’activité du centre de santé</p>
                </div>
                <div class="mt-4 md:mt-0 inline-flex items-center px-4 py-2 rounded-full bg-indigo-50 text-indigo-700 text-sm font-medium">
                    <i class="fas fa-calendar-alt mr-2"></i>
                    <?php echo date('F Y'); ?>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-4 mb-6">
                <div class="bg-white rounded-xl shadow-sm p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Patients</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo number_format($stats['patients']); ?></p>
                        </div>
                        <div class="bg-blue-100 p-3 rounded-full text-blue-600"><i class="fas fa-users"></i></div>
                    </div>
                </div>
                <div class="bg-white rounded-xl shadow-sm p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Médecins</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo number_format($stats['medecins']); ?></p>
                        </div>
                        <div class="bg-emerald-100 p-3 rounded-full text-emerald-600"><i class="fas fa-user-md"></i></div>
                    </div>
                </div>
                <div class="bg-white rounded-xl shadow-sm p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Consultations</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo number_format($stats['consultations_jour']); ?></p>
                        </div>
                        <div class="bg-amber-100 p-3 rounded-full text-amber-600"><i class="fas fa-stethoscope"></i></div>
                    </div>
                </div>
                <div class="bg-white rounded-xl shadow-sm p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Revenus du mois</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo formatCurrency($stats['revenus_mois']); ?></p>
                        </div>
                        <div class="bg-violet-100 p-3 rounded-full text-violet-600"><i class="fas fa-hand-holding-usd"></i></div>
                    </div>
                </div>
                <div class="bg-white rounded-xl shadow-sm p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Rendez-vous</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo number_format($stats['rendez_vous_jour']); ?></p>
                        </div>
                        <div class="bg-rose-100 p-3 rounded-full text-rose-600"><i class="fas fa-calendar-check"></i></div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                <div class="xl:col-span-2 bg-white rounded-xl shadow-sm p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h2 class="text-lg font-semibold text-gray-800">Consultations mensuelles</h2>
                            <p class="text-sm text-gray-500">Évolution de l’activité sur l’année en cours</p>
                        </div>
                        <span class="text-sm text-indigo-600 font-medium"><?php echo date('Y'); ?></span>
                    </div>
                    <div class="h-72">
                        <canvas id="consultationsChart"></canvas>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-sm p-6">
                    <h2 class="text-lg font-semibold text-gray-800 mb-4">Activités récentes</h2>
                    <div class="space-y-4">
                        <?php foreach ($activities['consultations'] as $consultation): ?>
                        <div class="flex items-start space-x-3">
                            <div class="bg-blue-100 rounded-full p-2 mt-1">
                                <i class="fas fa-stethoscope text-blue-600 text-sm"></i>
                            </div>
                            <div>
                                <p class="text-sm text-gray-800">
                                    Consultation de <strong><?php echo htmlspecialchars($consultation['patient_prenom'] . ' ' . $consultation['patient_nom']); ?></strong>
                                </p>
                                <p class="text-xs text-gray-500"><?php echo formatDateTime($consultation['date_consultation']); ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>

                        <?php foreach ($activities['paiements'] as $paiement): ?>
                        <div class="flex items-start space-x-3">
                            <div class="bg-green-100 rounded-full p-2 mt-1">
                                <i class="fas fa-hand-holding-usd text-green-600 text-sm"></i>
                            </div>
                            <div>
                                <p class="text-sm text-gray-800">
                                    Paiement <strong><?php echo formatCurrency($paiement['montant']); ?></strong>
                                </p>
                                <p class="text-xs text-gray-500">
                                    <?php echo htmlspecialchars($paiement['patient_prenom'] . ' ' . $paiement['patient_nom']); ?>
                                </p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <?php include '../includes/footer.php'; ?>
    </div>

    <script>
    const ctx = document.getElementById('consultationsChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode($labels); ?>,
            datasets: [{
                label: 'Consultations',
                data: <?php echo json_encode($monthlyData); ?>,
                backgroundColor: 'rgba(79, 70, 229, 0.55)',
                borderColor: 'rgba(79, 70, 229, 1)',
                borderWidth: 1,
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            layout: {
                padding: {
                    top: 8,
                    right: 6,
                    left: 0,
                    bottom: 0
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    },
                    grid: {
                        color: 'rgba(15, 23, 42, 0.06)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
    </script>
</body>
</html>
