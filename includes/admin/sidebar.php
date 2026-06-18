<aside class="sidebar" id="sidebar">

    <!-- Infos utilisateur -->
    <div class="sidebar-profil">
        <div class="sidebar-avatar">
            <?= strtoupper(substr($_SESSION['nom'], 0, 1)) ?>
        </div>
        <div class="sidebar-profil-info">
            <div class="sidebar-nom"><?= $_SESSION['nom'] ?></div>
            <div class="sidebar-role"><?= ucfirst($_SESSION['role']) ?></div>
        </div>
    </div>

    <!-- Navigation selon le rôle -->
    <nav class="sidebar-nav">

        <!-- Lien commun à tous -->
        <a href="/golden_immo/dashboard.php"
           class="sidebar-lien <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'actif' : '' ?>">
            <i class="fa-solid fa-gauge"></i> Tableau de bord
        </a>

        <?php if($_SESSION['role'] == 'agent'): ?>
        <!-- ================================ -->
        <!-- MENU AGENT -->
        <!-- ================================ -->
            <div class="sidebar-categorie">GESTION</div>

            <a href="/golden_immo/modules/biens/index.php"
               class="sidebar-lien <?= strpos($_SERVER['PHP_SELF'], 'biens') ? 'actif' : '' ?>">
                <i class="fa-solid fa-house"></i> Biens
            </a>

            <a href="/golden_immo/modules/clients/index.php"
               class="sidebar-lien <?= strpos($_SERVER['PHP_SELF'], 'clients') ? 'actif' : '' ?>">
                <i class="fa-solid fa-user"></i> Clients
            </a>

            <a href="/golden_immo/modules/dossiers/index.php"
               class="sidebar-lien <?= strpos($_SERVER['PHP_SELF'], 'dossiers') ? 'actif' : '' ?>">
                <i class="fa-solid fa-folder"></i> Dossiers
            </a>

            <div class="sidebar-categorie">TRANSACTIONS</div>

            <a href="/golden_immo/modules/visites/index.php"
               class="sidebar-lien <?= strpos($_SERVER['PHP_SELF'], 'visites') ? 'actif' : '' ?>">
                <i class="fa-solid fa-calendar-days"></i> Visites
            </a>

            <a href="/golden_immo/modules/contrats/index.php"
               class="sidebar-lien <?= strpos($_SERVER['PHP_SELF'], 'contrats') ? 'actif' : '' ?>">
                <i class="fa-solid fa-file-contract"></i> Contrats
            </a>

            <a href="/golden_immo/modules/paiements/index.php"
               class="sidebar-lien <?= strpos($_SERVER['PHP_SELF'], 'paiements') ? 'actif' : '' ?>">
                <i class="fa-solid fa-money-bill-wave"></i> Paiements
            </a>

        <?php elseif($_SESSION['role'] == 'manager'): ?>
        <!-- ================================ -->
        <!-- MENU MANAGER -->
        <!-- ================================ -->
            <div class="sidebar-categorie">SUPERVISION</div>

            <a href="/golden_immo/modules/contrats/index.php"
               class="sidebar-lien <?= strpos($_SERVER['PHP_SELF'], 'contrats') ? 'actif' : '' ?>">
                <i class="fa-solid fa-file-contract"></i> Contrats
            </a>

            <a href="/golden_immo/modules/rapports/transactions.php"
               class="sidebar-lien <?= strpos($_SERVER['PHP_SELF'], 'transactions') ? 'actif' : '' ?>">
                <i class="fa-solid fa-credit-card"></i> Transactions
            </a>

            <div class="sidebar-categorie">RAPPORTS</div>

            <a href="/golden_immo/modules/rapports/index.php"
               class="sidebar-lien <?= strpos($_SERVER['PHP_SELF'], 'rapports') ? 'actif' : '' ?>">
                <i class="fa-solid fa-chart-bar"></i> Rapports
            </a>

            <a href="/golden_immo/modules/rapports/financier.php"
               class="sidebar-lien <?= strpos($_SERVER['PHP_SELF'], 'financier') ? 'actif' : '' ?>">
                <i class="fa-solid fa-chart-line"></i> Rapport Financier
            </a>

        <?php elseif($_SESSION['role'] == 'client'): ?>
        <!-- ================================ -->
        <!-- MENU CLIENT -->
        <!-- ================================ -->
            <div class="sidebar-categorie">MON ESPACE</div>

            <a href="/golden_immo/modules/dossiers/index.php"
               class="sidebar-lien <?= strpos($_SERVER['PHP_SELF'], 'dossiers') ? 'actif' : '' ?>">
                <i class="fa-solid fa-folder"></i> Mon Dossier
            </a>

            <a href="/golden_immo/modules/visites/index.php"
               class="sidebar-lien <?= strpos($_SERVER['PHP_SELF'], 'visites') ? 'actif' : '' ?>">
                <i class="fa-solid fa-calendar-days"></i> Mes Visites
            </a>

            <a href="/golden_immo/modules/contrats/index.php"
               class="sidebar-lien <?= strpos($_SERVER['PHP_SELF'], 'contrats') ? 'actif' : '' ?>">
                <i class="fa-solid fa-file-contract"></i> Mes Contrats
            </a>

            <a href="/golden_immo/modules/paiements/index.php"
               class="sidebar-lien <?= strpos($_SERVER['PHP_SELF'], 'paiements') ? 'actif' : '' ?>">
                <i class="fa-solid fa-money-bill-wave"></i> Mes Paiements
            </a>

            <div class="sidebar-categorie">RECHERCHE</div>

            <a href="/golden_immo/biens.php"
               class="sidebar-lien">
                <i class="fa-solid fa-magnifying-glass"></i> Chercher un bien
            </a>

        <?php elseif($_SESSION['role'] == 'proprietaire'): ?>
        <!-- ================================ -->
        <!-- MENU PROPRIETAIRE -->
        <!-- ================================ -->
            <div class="sidebar-categorie">MES BIENS</div>

            <a href="/golden_immo/modules/biens/index.php"
            class="sidebar-lien <?= strpos($_SERVER['PHP_SELF'], 'biens') ? 'actif' : '' ?>">
                <i class="fa-solid fa-house"></i> Mes Biens
            </a>

            <!-- Ajout du lien soumettre -->
            <a href="/golden_immo/modules/biens/soumettre.php"
            class="sidebar-lien <?= strpos($_SERVER['PHP_SELF'], 'soumettre') ? 'actif' : '' ?>">
                <i class="fa-solid fa-plus"></i> Soumettre un bien
            </a>

            <div class="sidebar-categorie">FINANCES</div>

            <a href="/golden_immo/modules/paiements/index.php"
            class="sidebar-lien <?= strpos($_SERVER['PHP_SELF'], 'paiements') ? 'actif' : '' ?>">
                <i class="fa-solid fa-money-bill-wave"></i> Paiements Recus
            </a>

        <?php elseif($_SESSION['role'] == 'administrateur'): ?>
        <!-- ================================ -->
        <!-- MENU ADMINISTRATEUR -->
        <!-- ================================ -->
            <div class="sidebar-categorie">ADMINISTRATION</div>

            <a href="/golden_immo/modules/utilisateurs/index.php"
               class="sidebar-lien <?= strpos($_SERVER['PHP_SELF'], 'utilisateurs') ? 'actif' : '' ?>">
                <i class="fa-solid fa-user"></i> Utilisateurs
            </a>

            <a href="/golden_immo/modules/journal/index.php"
               class="sidebar-lien <?= strpos($_SERVER['PHP_SELF'], 'journal') ? 'actif' : '' ?>">
                <i class="fa-solid fa-clipboard-list"></i> Journal d'Activité
            </a>

            <div class="sidebar-categorie">RAPPORTS</div>

            <a href="/golden_immo/modules/rapports/index.php"
               class="sidebar-lien <?= strpos($_SERVER['PHP_SELF'], 'rapports') ? 'actif' : '' ?>">
                <i class="fa-solid fa-chart-bar"></i> Rapports
            </a>

        <?php endif; ?>

        <!-- Lien commun : retour site public -->
        <div class="sidebar-categorie">SITE PUBLIC</div>
        <a href="/golden_immo/index.php" class="sidebar-lien">
            <i class="fa-solid fa-globe"></i> Voir le site
        </a>

    </nav>
</aside>