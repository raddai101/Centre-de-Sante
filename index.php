<?php
require_once 'config/session.php';
require_once 'config/database.php';
require_once 'includes/functions.php';

requireAuth('login.php');

$db = Database::getInstance()->getConnection();

// Récupérer les statistiques
$stats = getDashboardStats();

// Récupérer les activités récentes
$activities = getRecentActivities(5);

// Récupérer les données des consultations mensuelles
$monthlyData = getMonthlyConsultationsData();
$months = array_column($monthlyData, 'month');
$consultationCounts = array_column($monthlyData, 'count');

// Convertir en JSON pour JavaScript
$monthsJson = json_encode($months);
$consultationsJson = json_encode($consultationCounts);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - HealthCare Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-50">
    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>
    
    <!-- Main content -->
    <div class="ml-64 min-h-screen">
        <!-- Navbar -->
        <?php include 'includes/navbar.php'; ?>
        
        <!-- Content -->
        <div class="p-6">
            <!-- En-tête -->
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-800">Tableau de bord</h1>
                <p class="text-gray-600 mt-2">Bienvenue <?php echo htmlspecialchars(Session::get('user_fullname')); ?></p>
            </div>
            
            <!-- Cartes de statistiques -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <!-- Patients -->
                <div class="bg-white rounded-xl shadow-sm p-6 hover:shadow-md transition-shadow duration-300">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Patients</p>
                            <p class="text-3xl font-bold text-gray-800 mt-1"><?php echo number_format($stats['patients']); ?></p>
                        </div>
                        <div class="bg-blue-100 rounded-full p-3">
                            <i class="fas fa-users text-blue-600 text-xl"></i>
                        </div>
                    </div>
                    <div class="mt-4">
                        <a href="patients/list.php" class="text-blue-600 text-sm hover:text-blue-700">
                            Voir tous les patients <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                </div>
                
                <!-- Médecins -->
                <div class="bg-white rounded-xl shadow-sm p-6 hover:shadow-md transition-shadow duration-300">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Médecins</p>
                            <p class="text-3xl font-bold text-gray-800 mt-1"><?php echo number_format($stats['medecins']); ?></p>
                        </div>
                        <div class="bg-green-100 rounded-full p-3">
                            <i class="fas fa-user-md text-green-600 text-xl"></i>
                        </div>
                    </div>
                    <div class="mt-4">
                        <a href="medecins/list.php" class="text-green-600 text-sm hover:text-green-700">
                            Voir tous les médecins <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                </div>
                
                <!-- Consultations du jour -->
                <div class="bg-white rounded-xl shadow-sm p-6 hover:shadow-md transition-shadow duration-300">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Consultations aujourd'hui</p>
                            <p class="text-3xl font-bold text-gray-800 mt-1"><?php echo number_format($stats['consultations_jour']); ?></p>
                        </div>
                        <div class="bg-yellow-100 rounded-full p-3">
                            <i class="fas fa-stethoscope text-yellow-600 text-xl"></i>
                        </div>
                    </div>
                    <div class="mt-4">
                        <a href="consultations/list.php" class="text-yellow-600 text-sm hover:text-yellow-700">
                            Voir les consultations <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                </div>
                
                <!-- Revenus du jour -->
                <div class="bg-white rounded-xl shadow-sm p-6 hover:shadow-md transition-shadow duration-300">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-sm">Revenus du jour</p>
                            <p class="text-3xl font-bold text-gray-800 mt-1"><?php echo formatCurrency($stats['revenus_jour']); ?></p>
                        </div>
                        <div class="bg-purple-100 rounded-full p-3">
                            <i class="fas fa-money-bill-wave text-purple-600 text-xl"></i>
                        </div>
                    </div>
                    <div class="mt-4">
                        <a href="paiements/list.php" class="text-purple-600 text-sm hover:text-purple-700">
                            Voir les paiements <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Graphiques et activités récentes -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Graphique des consultations -->
                <div class="lg:col-span-2 bg-white rounded-xl shadow-sm p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-800">Consultations mensuelles</h3>
                        <span class="text-sm text-gray-500"><?php echo date('Y'); ?></span>
                    </div>
                    <div style="position: relative; height: 280px; width: 100%;">
                        <canvas id="consultationsChart"></canvas>
                    </div>
                    <div class="mt-3 text-center">
                        <span class="text-xs text-gray-500">
                            Total: <strong id="totalConsultations"><?php echo array_sum($consultationCounts); ?></strong> consultations cette année
                        </span>
                    </div>
                </div>
                
                <!-- Activités récentes -->
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Activités récentes</h3>
                    <div class="space-y-4 max-h-[400px] overflow-y-auto">
                        <?php 
                        $activitiesCount = 0;
                        foreach ($activities['consultations'] as $consultation): 
                            if ($activitiesCount >= 5) break;
                        ?>
                            <div class="flex items-start space-x-3">
                                <div class="bg-blue-100 rounded-full p-2 mt-1">
                                    <i class="fas fa-stethoscope text-blue-600 text-sm"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-800">
                                        Consultation de <strong><?php echo htmlspecialchars($consultation['patient_prenom'] . ' ' . $consultation['patient_nom']); ?></strong>
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        <?php echo formatDateTime($consultation['date_consultation']); ?>
                                    </p>
                                </div>
                            </div>
                        <?php 
                            $activitiesCount++;
                        endforeach; 
                        ?>
                        
                        <?php foreach ($activities['paiements'] as $paiement): ?>
                            <?php if ($activitiesCount >= 5) break; ?>
                            <div class="flex items-start space-x-3">
                                <div class="bg-green-100 rounded-full p-2 mt-1">
                                    <i class="fas fa-hand-holding-usd text-green-600 text-sm"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-800">
                                        Paiement de <strong><?php echo formatCurrency($paiement['montant']); ?></strong>
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        <?php echo htmlspecialchars($paiement['patient_prenom'] . ' ' . $paiement['patient_nom']); ?>
                                    </p>
                                </div>
                            </div>
                        <?php 
                            $activitiesCount++;
                        endforeach; 
                        ?>
                        
                        <?php if ($activitiesCount == 0): ?>
                            <div class="text-center py-8 text-gray-500">
                                <i class="fas fa-inbox text-4xl block mb-2"></i>
                                <p>Aucune activité récente</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <?php include 'includes/footer.php'; ?>
    </div>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const canvas = document.getElementById('consultationsChart');
        const container = canvas.parentElement;
        
        // Définir les dimensions
        canvas.style.height = '100%';
        canvas.style.width = '100%';
        
        // Données dynamiques de PHP
        const monthlyLabels = <?php echo $monthsJson; ?>;
        const monthlyData = <?php echo $consultationsJson; ?>;
        
        const ctx = canvas.getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: monthlyLabels,
                datasets: [{
                    label: 'Nombre de consultations',
                    data: monthlyData,
                    backgroundColor: 'rgba(99, 102, 241, 0.6)',
                    borderColor: 'rgba(99, 102, 241, 1)',
                    borderWidth: 2,
                    borderRadius: 4,
                    hoverBackgroundColor: 'rgba(99, 102, 241, 0.8)',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Consultations: ' + context.parsed.y;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            display: true,
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            stepSize: 1,
                            callback: function(value) {
                                if (value % 1 === 0) {
                                    return value;
                                }
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                },
                animation: {
                    duration: 1000,
                    easing: 'easeInOutQuart'
                }
            }
        });
    });
    </script>
</body>
</html>