<aside class="sidebar fixed left-0 top-0 h-screen w-64 bg-indigo-800 text-white shadow-lg overflow-y-auto z-50">
    <div class="p-4 border-b border-indigo-700">
        <div class="flex items-center space-x-3">
            <i class="fas fa-heartbeat text-2xl text-indigo-300"></i>
            <div>
                <h1 class="text-lg font-bold">HealthCare</h1>
                <p class="text-xs text-indigo-300">Gestion de centre de santé</p>
            </div>
        </div>
    </div>

    <nav class="p-4 space-y-1">
        <a href="<?php echo BASE_URL; ?>index.php"
            class="flex items-center space-x-3 px-4 py-3 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'bg-indigo-700' : 'hover:bg-indigo-700/50'; ?> transition-colors duration-200">
            <i class="fas fa-chart-pie w-5"></i>
            <span>Tableau de bord</span>
        </a>

        <?php if (Session::hasRole('admin') || Session::hasRole('receptionniste') || Session::hasRole('medecin')): ?>
        <a href="<?php echo BASE_URL; ?>patients/list.php"
            class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-indigo-700/50 transition-colors duration-200">
            <i class="fas fa-users w-5"></i>
            <span>Patients</span>
        </a>
        <?php endif; ?>

        <?php if (Session::isAdmin()): ?>
        <a href="<?php echo BASE_URL; ?>medecins/list.php"
            class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-indigo-700/50 transition-colors duration-200">
            <i class="fas fa-user-md w-5"></i>
            <span>Médecins</span>
        </a>
        <?php endif; ?>

        <?php if (Session::hasRole('admin') || Session::hasRole('medecin')): ?>
        <a href="<?php echo BASE_URL; ?>consultations/list.php"
            class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-indigo-700/50 transition-colors duration-200">
            <i class="fas fa-stethoscope w-5"></i>
            <span>Consultations</span>
        </a>
        <?php endif; ?>

        <?php if (Session::hasRole('admin') || Session::hasRole('medecin')): ?>
        <a href="<?php echo BASE_URL; ?>prescriptions/list.php"
            class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-indigo-700/50 transition-colors duration-200">
            <i class="fas fa-prescription-bottle-alt w-5"></i>
            <span>Ordonnances</span>
        </a>
        <?php endif; ?>

        <?php if (Session::hasRole('admin') || Session::hasRole('caissier')): ?>
        <a href="<?php echo BASE_URL; ?>paiements/list.php"
            class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-indigo-700/50 transition-colors duration-200">
            <i class="fas fa-hand-holding-usd w-5"></i>
            <span>Paiements</span>
        </a>
        <?php endif; ?>

        <?php if (Session::isAdmin()): ?>
        <a href="<?php echo BASE_URL; ?>utilisateurs/list.php"
            class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-indigo-700/50 transition-colors duration-200">
            <i class="fas fa-user-cog w-5"></i>
            <span>Utilisateurs</span>
        </a>
        <?php endif; ?>

        <?php if (Session::hasRole('admin') || Session::hasRole('receptionniste') || Session::hasRole('medecin')): ?>
        <a href="<?php echo BASE_URL; ?>rendez_vous/list.php"
            class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-indigo-700/50 transition-colors duration-200">
            <i class="fas fa-calendar-check w-5"></i>
            <span>Rendez-vous</span>
        </a>
        <?php endif; ?>

        <?php if (Session::isAdmin()): ?>
        <a href="<?php echo BASE_URL; ?>statistiques/index.php"
            class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-indigo-700/50 transition-colors duration-200">
            <i class="fas fa-chart-bar w-5"></i>
            <span>Statistiques</span>
        </a>
        <?php endif; ?>

        <hr class="border-indigo-700 my-2">

        <?php if (Session::isAdmin()): ?>
        <a href="<?php echo BASE_URL; ?>parametres/index.php"
            class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-indigo-700/50 transition-colors duration-200">
            <i class="fas fa-cog w-5"></i>
            <span>Paramètres</span>
        </a>
        <?php endif; ?>

        <a href="<?php echo BASE_URL; ?>logout.php"
            class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-red-600/50 transition-colors duration-200 text-red-300 hover:text-white">
            <i class="fas fa-sign-out-alt w-5"></i>
            <span>Déconnexion</span>
        </a>
    </nav>
</aside>