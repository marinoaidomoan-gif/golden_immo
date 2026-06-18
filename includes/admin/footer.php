</div><!-- fin admin-contenu -->
</div><!-- fin admin-layout -->

<!-- FOOTER ADMIN -->
<footer class="admin-footer">
    <p>© <?= date('Y') ?> Golden Immo — Tous droits réservés</p>
</footer>

<script>
document.addEventListener('DOMContentLoaded', function () {

    var toggle  = document.querySelector('.sidebar-toggle');
    var sidebar = document.getElementById('sidebar');

    // Créer l'overlay
    var overlay = document.createElement('div');
    overlay.classList.add('sidebar-overlay');
    document.body.appendChild(overlay);

    function ouvrirSidebar() {
        sidebar.classList.add('ouvert');
        overlay.classList.add('actif');
    }

    function fermerSidebar() {
        sidebar.classList.remove('ouvert');
        overlay.classList.remove('actif');
    }

    if (toggle && sidebar) {

        // Bouton hamburger
        toggle.addEventListener('click', function () {
            if (sidebar.classList.contains('ouvert')) {
                fermerSidebar();
            } else {
                ouvrirSidebar();
            }
        });

        // Clic sur l'overlay → fermer
        overlay.addEventListener('click', function () {
            fermerSidebar();
        });

        // Clic sur un lien → fermer
        sidebar.querySelectorAll('.sidebar-lien').forEach(function (lien) {
            lien.addEventListener('click', function () {
                fermerSidebar();
            });
        });
    }
});
</script>

</body>
</html>