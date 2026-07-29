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

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Filtres
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$date_filter = isset($_GET['date_filter']) ? $_GET['date_filter'] : '';

// Construction de la requête
$where = [];
$params = [];

if (!empty($search)) {
    $where[] = "(p.nom LIKE ? OR p.prenom LIKE ? OR p.postnom LIKE ? OR p.numero_dossier LIKE ?)";
    $searchTerm = "%$search%";
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
}

if (!empty($date_filter)) {
    $where[] = "DATE(c.date_consultation) = ?";
    $params[] = $date_filter;
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Compter le total
$countSql = "
    SELECT COUNT(*) as total 
    FROM consultations c
    JOIN patients p ON c.patient_id = p.id
    $whereClause
";
$stmt = $db->prepare($countSql);
$stmt->execute($params);
$totalConsultations = $stmt->fetch()['total'];
$totalPages = ceil($totalConsultations / $perPage);

// Récupérer les consultations
$sql = "
    SELECT c.*, 
           p.nom as patient_nom, p.prenom as patient_prenom, p.postnom as patient_postnom,
           m.nom as medecin_nom, m.prenom as medecin_prenom
    FROM consultations c
    JOIN patients p ON c.patient_id = p.id
    JOIN medecins m ON c.medecin_id = m.id
    $whereClause
    ORDER BY c.date_consultation DESC
    LIMIT ? OFFSET ?
";
$stmt = $db->prepare($sql);
$allParams = array_merge($params, [$perPage, $offset]);
$stmt->execute($allParams);
$consultations = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consultations - HealthCare Manager</title>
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
                    <h1 class="text-3xl font-bold text-gray-800">Consultations</h1>
                    <p class="text-gray-600 mt-1">Gestion des consultations médicales</p>
                </div>
                <a href="add.php" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition">
                    <i class="fas fa-plus mr-2"></i>Nouvelle consultation
                </a>
            </div>
            
            <?php if (isset($_SESSION['success_message'])): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4">
                <i class="fas fa-check-circle mr-2"></i>
                <?php 
                echo $_SESSION['success_message'];
                unset($_SESSION['success_message']);
                ?>
            </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error_message'])): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
                <i class="fas fa-exclamation-circle mr-2"></i>
                <?php 
                echo $_SESSION['error_message'];
                unset($_SESSION['error_message']);
                ?>
            </div>
            <?php endif; ?>
            
            <!-- Filtres -->
            <div class="bg-white rounded-xl shadow-sm p-4 mb-6">
                <form method="GET" class="flex flex-col md:flex-row gap-4">
                    <div class="flex-1 relative">
                        <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>"
                               placeholder="Rechercher par nom, prénom ou dossier..."
                               class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                    </div>
                    <div>
                        <input type="date" name="date_filter" value="<?php echo htmlspecialchars($date_filter); ?>"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                    </div>
                    <button type="submit" class="bg-indigo-600 text-white px-6 py-2 rounded-lg hover:bg-indigo-700 transition">
                        <i class="fas fa-search mr-2"></i>Filtrer
                    </button>
                    <?php if (!empty($search) || !empty($date_filter)): ?>
                    <a href="list.php" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 transition text-center">
                        <i class="fas fa-times mr-2"></i>Effacer
                    </a>
                    <?php endif; ?>
                </form>
            </div>
            
            <!-- Tableau des consultations -->
            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">#</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Médecin</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Signes vitaux</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php if (empty($consultations)): ?>
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                    <i class="fas fa-stethoscope text-5xl block mb-3 text-gray-300"></i>
                                    <p>Aucune consultation trouvée</p>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($consultations as $index => $consultation): ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo $offset + $index + 1; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        <?php echo htmlspecialchars($consultation['patient_prenom'] . ' ' . $consultation['patient_nom'] . ' ' . $consultation['patient_postnom']); ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    <?php echo htmlspecialchars($consultation['medecin_prenom'] . ' ' . $consultation['medecin_nom']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo formatDateTime($consultation['date_consultation']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <span class="text-xs">
                                        <?php if ($consultation['poids']): ?>P: <?php echo $consultation['poids']; ?>kg <?php endif; ?>
                                        <?php if ($consultation['temperature']): ?>T: <?php echo $consultation['temperature']; ?>°C <?php endif; ?>
                                        <?php if ($consultation['tension']): ?>TA: <?php echo $consultation['tension']; ?> <?php endif; ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <div class="flex space-x-2">
                                        <a href="view.php?id=<?php echo $consultation['id']; ?>" 
                                           class="text-blue-600 hover:text-blue-800" title="Voir">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if (Session::hasRole('admin') || Session::hasRole('medecin')): ?>
                                        <a href="../prescriptions/add.php?consultation_id=<?php echo $consultation['id']; ?>" 
                                           class="text-green-600 hover:text-green-800" title="Ordonnance">
                                            <i class="fas fa-prescription-bottle-alt"></i>
                                        </a>
                                        <?php endif; ?>
                                        <?php if (Session::isAdmin()): ?>
                                        <a href="delete.php?id=<?php echo $consultation['id']; ?>" 
                                           class="text-red-600 hover:text-red-800" title="Supprimer"
                                           onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette consultation ?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="px-6 py-4 border-t border-gray-200">
                    <div class="flex justify-between items-center">
                        <div class="text-sm text-gray-700">
                            Affichage de <?php echo $offset + 1; ?> à 
                            <?php echo min($offset + $perPage, $totalConsultations); ?> sur <?php echo $totalConsultations; ?>
                        </div>
                        <div class="flex space-x-2">
                            <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($date_filter) ? '&date_filter=' . urlencode($date_filter) : ''; ?>"
                               class="px-3 py-1 border border-gray-300 rounded hover:bg-gray-50">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                            <?php endif; ?>
                            
                            <?php 
                            $start = max(1, $page - 2);
                            $end = min($totalPages, $page + 2);
                            for ($i = $start; $i <= $end; $i++): 
                            ?>
                            <a href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($date_filter) ? '&date_filter=' . urlencode($date_filter) : ''; ?>"
                               class="px-3 py-1 border <?php echo $i == $page ? 'bg-indigo-600 text-white border-indigo-600' : 'border-gray-300 hover:bg-gray-50'; ?> rounded">
                                <?php echo $i; ?>
                            </a>
                            <?php endfor; ?>
                            
                            <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($date_filter) ? '&date_filter=' . urlencode($date_filter) : ''; ?>"
                               class="px-3 py-1 border border-gray-300 rounded hover:bg-gray-50">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <?php include '../includes/footer.php'; ?>
    </div>
</body>
</html>
os.environ['TF_CPP_MIN_LOG_LEVEL'] = '3'


