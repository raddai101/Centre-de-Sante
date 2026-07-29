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
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$errors = [];
$success = false;

$stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: list.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = sanitizeInput($_POST['nom'] ?? '');
    $prenom = sanitizeInput($_POST['prenom'] ?? '');
    $username = sanitizeInput($_POST['username'] ?? '');
    $role = $_POST['role'] ?? 'receptionniste';

    if (empty($nom)) $errors[] = 'Le nom est requis';
    if (empty($prenom)) $errors[] = 'Le prénom est requis';
    if (empty($username)) $errors[] = 'Le nom d’utilisateur est requis';

    if (empty($errors)) {
        $stmt = $db->prepare('UPDATE users SET nom = ?, prenom = ?, username = ?, role = ? WHERE id = ?');
        $stmt->execute([$nom, $prenom, $username, $role, $id]);
        $success = true;
        $user = ['nom' => $nom, 'prenom' => $prenom, 'username' => $username, 'role' => $role];
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier un utilisateur - HealthCare Manager</title>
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
                        <h1 class="text-3xl font-bold text-gray-800">Modifier un utilisateur</h1>
                        <p class="text-gray-600 mt-1">Mettre à jour les informations du compte</p>
                    </div>
                    <a href="list.php" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600 transition"><i class="fas fa-arrow-left mr-2"></i>Retour</a>
                </div>
                <?php if ($success): ?><div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4"><i class="fas fa-check-circle mr-2"></i> Utilisateur mis à jour avec succès.</div><?php endif; ?>
                <?php if (!empty($errors)): ?><div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4"><ul class="list-disc list-inside"><?php foreach ($errors as $error): ?><li><?php echo htmlspecialchars($error); ?></li><?php endforeach; ?></ul></div><?php endif; ?>
                <form method="POST" class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4"><div><label class="block text-sm font-medium text-gray-700 mb-2">Nom *</label><input type="text" name="nom" required value="<?php echo htmlspecialchars($user['nom'] ?? ''); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"></div><div><label class="block text-sm font-medium text-gray-700 mb-2">Prénom *</label><input type="text" name="prenom" required value="<?php echo htmlspecialchars($user['prenom'] ?? ''); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"></div></div>
                    <div><label class="block text-sm font-medium text-gray-700 mb-2">Nom d’utilisateur *</label><input type="text" name="username" required value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"></div>
                    <div><label class="block text-sm font-medium text-gray-700 mb-2">Rôle</label><select name="role" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent"><option value="receptionniste" <?php echo ($user['role'] == 'receptionniste') ? 'selected' : ''; ?>>Réceptionniste</option><option value="medecin" <?php echo ($user['role'] == 'medecin') ? 'selected' : ''; ?>>Médecin</option><option value="caissier" <?php echo ($user['role'] == 'caissier') ? 'selected' : ''; ?>>Caissier</option><option value="admin" <?php echo ($user['role'] == 'admin') ? 'selected' : ''; ?>>Administrateur</option></select></div>
                    <div class="flex justify-end space-x-3"><a href="list.php" class="px-6 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">Annuler</a><button type="submit" class="px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition"><i class="fas fa-save mr-2"></i>Enregistrer</button></div>
                </form>
            </div>
        </div>
        <?php include '../includes/footer.php'; ?>
    </div>
</body>
</html>
