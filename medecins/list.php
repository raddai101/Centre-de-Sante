<?php
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

requireAuth('../login.php');
requireRole(['admin'], '../index.php');

$db = Database::getInstance()->getConnection();
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$where = '';
$params = [];
if (!empty($search)) {
    $where = "WHERE nom LIKE ? OR prenom LIKE ? OR specialite LIKE ? OR telephone LIKE ?";
    $searchTerm = "%$search%";
    $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm];
}

$countSql = "SELECT COUNT(*) as total FROM medecins $where";
$stmt = $db->prepare($countSql);
$stmt->execute($params);
$totalMedecins = $stmt->fetch()['total'];
$totalPages = ceil($totalMedecins / $perPage);

$sql = "SELECT * FROM medecins $where ORDER BY date_creation DESC LIMIT ? OFFSET ?";
$stmt = $db->prepare($sql);
$allParams = array_merge($params, [$perPage, $offset]);
$stmt->execute($allParams);
$medecins = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Médecins - HealthCare Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>

<body class="bg-gray-50">
    <?php include '../includes/sidebar.php'; ?>

    <div class="ml-64 min-h-screen">
        <?php include '../includes/navbar.php'; ?>

        <div class="p-6">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-gray-800">Médecins</h1>
                    <p class="text-gray-600 mt-1">Gestion des médecins du centre de santé</p>
                </div>
                <a href="add.php"
                    class="mt-4 md:mt-0 bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition flex items-center">
                    <i class="fas fa-plus mr-2"></i>
                    Nouveau médecin
                </a>
            </div>

            <div class="bg-white rounded-xl shadow-sm p-4 mb-6">
                <form method="GET" class="flex flex-col md:flex-row gap-4">
                    <div class="flex-1 relative">
                        <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>"
                            placeholder="Rechercher par nom, prénom, spécialité..."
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

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php if (empty($medecins)): ?>
                <div class="col-span-full text-center py-12 text-gray-500">
                    <i class="fas fa-user-md text-6xl block mb-4"></i>
                    <p>Aucun médecin trouvé</p>
                </div>
                <?php else: ?>
                <?php foreach ($medecins as $medecin): ?>
                <div class="bg-white rounded-xl shadow-sm p-6 hover:shadow-md transition-shadow duration-300">
                    <div class="flex items-start justify-between">
                        <div class="flex items-center">
                            <div class="h-16 w-16 rounded-full bg-indigo-100 flex items-center justify-center">
                                <i class="fas fa-user-md text-2xl text-indigo-600"></i>
                            </div>
                            <div class="ml-4">
                                <h3 class="font-semibold text-gray-800">
                                    <?php echo htmlspecialchars($medecin['prenom'] . ' ' . $medecin['nom']); ?>
                                </h3>
                                <p class="text-sm text-indigo-600">
                                    <?php echo htmlspecialchars($medecin['specialite'] ?? 'Généraliste'); ?></p>
                            </div>
                        </div>
                        <div class="flex space-x-2">
                            <a href="edit.php?id=<?php echo $medecin['id']; ?>"
                                class="text-indigo-600 hover:text-indigo-800">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="delete.php?id=<?php echo $medecin['id']; ?>"
                                class="text-red-600 hover:text-red-800 delete-confirm"
                                onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce médecin ?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                    <div class="mt-4 space-y-2 text-sm text-gray-600">
                        <p><i class="fas fa-phone w-5 text-gray-400"></i>
                            <?php echo htmlspecialchars($medecin['telephone'] ?? '-'); ?></p>
                        <p><i class="fas fa-envelope w-5 text-gray-400"></i>
                            <?php echo htmlspecialchars($medecin['email'] ?? '-'); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if ($totalPages > 1): ?>
            <div class="mt-6 flex justify-center">
                <div class="flex space-x-2">
                    <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?>"
                        class="px-3 py-1 border border-gray-300 rounded hover:bg-gray-50">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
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
            <?php endif; ?>
        </div>

        <?php include '../includes/footer.php'; ?>
    </div>
</body>

</html>