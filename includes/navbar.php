<nav class="barre-navigation">
    <div class="conteneur">

        <!-- LOGO -->
        <a href="<?= $base_url ?>index.php" class="nav-logo">
            Golden Immo
        </a>

        <!-- MENU HAMBURGER (mobile) -->
        <div class="nav-hamburger" onclick="toggleMenu()">
            <span></span>
            <span></span>
            <span></span>
        </div>

        <!-- LIENS -->
        <ul class="nav-liens" id="nav-menu">

            <li><a href="<?= $base_url ?>index.php">Accueil</a></li>
            <li><a href="<?= $base_url ?>biens.php">Nos Biens</a></li>
            <li><a href="<?= $base_url ?>index.php#apropos">À Propos</a></li>
            <li><a href="<?= $base_url ?>index.php#faq">FAQ</a></li>
            <li><a href="<?= $base_url ?>index.php#contact">Contact</a></li>

            <?php if(isset($_SESSION['id_utilisateur'])): ?>
                <!-- Utilisateur connecté -->
                <li>
                    <a href="<?= $base_url ?>dashboard.php" class="bouton bouton-contour">
                        <?= $_SESSION['nom'] ?>
                    </a>
                </li>
                <li>
                    <a href="<?= $base_url ?>auth/logout.php" class="bouton bouton-secondaire">
                        Déconnexion
                    </a>
                </li>
            <?php else: ?>
                <!-- Visiteur non connecté -->
                <li>
                    <a href="<?= $base_url ?>auth/login.php" class="bouton bouton-contour">
                        Connexion
                    </a>
                </li>
                <li>
                    <a href="<?= $base_url ?>auth/register.php" class="bouton bouton-primaire">
                        S'inscrire
                    </a>
                </li>
            <?php endif; ?>

        </ul>
    </div>
</nav>

<!-- Script menu hamburger mobile -->
<script>
    function toggleMenu() {
        var menu = document.getElementById('nav-menu');
        menu.classList.toggle('ouvert');
    }
</script>