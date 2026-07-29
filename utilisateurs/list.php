<?php
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

Session::init();

if (!Session::isAuthenticated() || !Session::isAdmin()) {
    header('Location: ../login.php');
    exit();
}

$db = Database::getInstance()->getConnection();
$stmt = $db->query('SELECT * FROM users ORDER BY date_creation DESC');
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Utilisateurs - HealthCare Manager</title>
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
                    <h1 class="text-3xl font-bold text-gray-800">Utilisateurs</h1>
                    <p class="text-gray-600 mt-1">Gestion des comptes du système</p>
                </div>
                <a href="add.php" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition"><i class="fas fa-plus mr-2"></i>Nouvel utilisateur</a>
            </div>
            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nom</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nom d’utilisateur</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Rôle</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php foreach ($users as $user): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 text-sm text-gray-800"><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></td>
                            <td class="px-6 py-4 text-sm text-gray-800"><?php echo htmlspecialchars($user['username']); ?></td>
                            <td class="px-6 py-4 text-sm"><span class="px-2 py-1 rounded-full <?php echo getRoleBadge($user['role']); ?>"><?php echo getRoleLabel($user['role']); ?></span></td>
                            <td class="px-6 py-4 text-sm">
                                <a href="edit.php?id=<?php echo $user['id']; ?>" class="text-indigo-600 hover:text-indigo-800"><i class="fas fa-edit"></i></a>
                                <a href="delete.php?id=<?php echo $user['id']; ?>" class="ml-3 text-red-600 hover:text-red-800" onclick="return confirm('Supprimer cet utilisateur ?')"><i class="fas fa-trash"></i></a>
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
