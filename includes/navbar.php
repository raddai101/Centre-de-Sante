<nav class="bg-white shadow-sm border-b border-gray-200 px-6 py-3">
    <div class="flex items-center justify-between">
        <div class="flex items-center space-x-4">
            <button id="sidebarToggle" class="text-gray-600 hover:text-gray-800 lg:hidden">
                <i class="fas fa-bars text-xl"></i>
            </button>
            <div class="relative">
                <input type="text" placeholder="Rechercher..."
                    class="pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent w-64">
                <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
            </div>
        </div>

        <div class="flex items-center space-x-4">
            <div class="relative">
                <button class="text-gray-600 hover:text-gray-800 relative">
                    <i class="fas fa-bell text-xl"></i>
                    <span
                        class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center">3</span>
                </button>
            </div>

            <div class="relative group">
                <button class="flex items-center space-x-2 text-gray-700 hover:text-gray-900">
                    <div class="w-8 h-8 bg-indigo-100 rounded-full flex items-center justify-center">
                        <span class="text-indigo-600 font-semibold">
                            <?php echo strtoupper(substr(Session::get('user_prenom'), 0, 1) . substr(Session::get('user_nom'), 0, 1)); ?>
                        </span>
                    </div>
                    <span
                        class="hidden md:inline font-medium"><?php echo htmlspecialchars(Session::get('user_fullname')); ?></span>
                    <i class="fas fa-chevron-down text-xs"></i>
                </button>

                <div
                    class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg py-2 hidden group-hover:block border border-gray-100">
                    <a href="<?php echo BASE_URL; ?>index.php" class="block px-4 py-2 text-gray-700 hover:bg-gray-50">
                        <i class="fas fa-user mr-2"></i>Mon profil
                    </a>
                    <a href="<?php echo BASE_URL; ?>index.php" class="block px-4 py-2 text-gray-700 hover:bg-gray-50">
                        <i class="fas fa-cog mr-2"></i>Paramètres
                    </a>
                    <hr class="my-1">
                    <a href="<?php echo BASE_URL; ?>logout.php" class="block px-4 py-2 text-red-600 hover:bg-red-50">
                        <i class="fas fa-sign-out-alt mr-2"></i>Déconnexion
                    </a>
                </div>
            </div>
        </div>
    </div>
</nav>

<script>
document.getElementById('sidebarToggle')?.addEventListener('click', function() {
    const sidebar = document.querySelector('.sidebar');
    sidebar.classList.toggle('hidden');
});
</script>