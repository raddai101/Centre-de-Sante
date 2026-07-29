<?php
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

requireAuth('../login.php');
requireRole(['admin', 'receptionniste', 'medecin'], '../index.php');

$db = Database::getInstance()->getConnection();

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

// Recherche
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Requête avec recherche
$where = '';
$params = [];
if (!empty($search)) {
    $where = "WHERE nom LIKE ? OR prenom LIKE ? OR postnom LIKE ? OR numero_dossier LIKE ? OR telephone LIKE ?";
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm];
}

// Comptage total
$countSql = "SELECT COUNT(*) as total FROM patients $where";
$stmt = $db->prepare($countSql);
$stmt->execute($params);
$totalPatients = $stmt->fetch()['total'];
$totalPages = ceil($totalPatients / $perPage);

// Récupération des patients
$sql = "SELECT * FROM patients $where ORDER BY date_creation DESC LIMIT ? OFFSET ?";
$stmt = $db->prepare($sql);
$allParams = array_merge($params, [$perPage, $offset]);
$stmt->execute($allParams);
$patients = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patients - HealthCare Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>

<body class="bg-gray-50">
    <?php include '../includes/sidebar.php'; ?>

    <div class="ml-64 min-h-screen">
        <?php include '../includes/navbar.php'; ?>

        <div class="p-6">
            <!-- En-tête -->
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-gray-800">Patients</h1>
                    <p class="text-gray-600 mt-1">Gestion des patients du centre de santé</p>
                </div>
                <?php if (Session::hasRole('admin') || Session::hasRole('receptionniste')): ?>
                <a href="add.php"
                    class="mt-4 md:mt-0 bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition flex items-center">
                    <i class="fas fa-plus mr-2"></i>
                    Nouveau patient
                </a>
                <?php endif; ?>
            </div>

            <!-- Filtres et recherche -->
            <div class="bg-white rounded-xl shadow-sm p-4 mb-6">
                <form method="GET" class="flex flex-col md:flex-row gap-4">
                    <div class="flex-1 relative">
                        <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>"
                            placeholder="Rechercher par nom, prénom, dossier ou téléphone..."
                            class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                    </div>
                    <button type="submit"
                        class="bg-indigo-600 text-white px-6 py-2 rounded-lg hover:bg-indigo-700 transition">
                        <i class="fas fa-search mr-2"></i>Rechercher
                    </button>
                    <?php if (!empty($search)): ?>
                    <a href="list.php"
                        class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 transition text-center">
                        <i class="fas fa-times mr-2"></i>Effacer
                    </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Tableau des patients -->
            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    #</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Dossier</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Nom complet</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Sexe</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Téléphone</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Date création</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php if (empty($patients)): ?>
                            <tr>
                                <td colspan="7" class="px-6 py-4 text-center text-gray-500">
                                    <i class="fas fa-user-slash text-4xl block mb-2"></i>
                                    Aucun patient trouvé
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($patients as $index => $patient): ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo $offset + $index + 1; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars($patient['numero_dossier']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <?php if (!empty($patient['photo'])): ?>
                                        <img src="../uploads/patients/<?php echo htmlspecialchars($patient['photo']); ?>"
                                            alt="Photo" class="h-10 w-10 rounded-full object-cover mr-3">
                                        <?php else: ?>
                                        <div
                                            class="h-10 w-10 rounded-full bg-gray-200 flex items-center justify-center mr-3">
                                            <i class="fas fa-user text-gray-500"></i>
                                        </div>
                                        <?php endif; ?>
                                        <div>
                                            <div class="text-sm font-medium text-gray-900">
                                                <?php echo htmlspecialchars($patient['prenom'] . ' ' . $patient['nom'] . ' ' . $patient['postnom']); ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span
                                        class="px-2 py-1 text-xs rounded-full <?php echo getGenderBadge($patient['sexe']); ?>">
                                        <?php echo htmlspecialchars($patient['sexe']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo htmlspecialchars($patient['telephone'] ?? '-'); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo formatDate($patient['date_creation']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <div class="flex space-x-2">
                                        <a href="view.php?id=<?php echo $patient['id']; ?>"
                                            class="text-blue-600 hover:text-blue-800" title="Voir">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <?php if (Session::hasRole('admin') || Session::hasRole('receptionniste')): ?>
                                        <a href="edit.php?id=<?php echo $patient['id']; ?>"
                                            class="text-indigo-600 hover:text-indigo-800" title="Modifier">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <?php if (Session::isAdmin()): ?>
                                        <a href="delete.php?id=<?php echo $patient['id']; ?>"
                                            class="text-red-600 hover:text-red-800 delete-confirm" title="Supprimer"
                                            onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce patient ?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                        <?php endif; ?>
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
                            <?php echo min($offset + $perPage, $totalPatients); ?> sur <?php echo $totalPatients; ?>
                            patients
                        </div>
                        <div class="flex space-x-2">
                            <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
                                class="px-3 py-1 border border-gray-300 rounded hover:bg-gray-50">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                            <?php endif; ?>

                            <?php 
                            $start = max(1, $page - 2);
                            $end = min($totalPages, $page + 2);
                            for ($i = $start; $i <= $end; $i++): 
                            ?>
                            <a href="?page=<?php echo $i; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
                                class="px-3 py-1 border <?php echo $i == $page ? 'bg-indigo-600 text-white border-indigo-600' : 'border-gray-300 hover:bg-gray-50'; ?> rounded">
                                <?php echo $i; ?>
                            </a>
                            <?php endfor; ?>

                            <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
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