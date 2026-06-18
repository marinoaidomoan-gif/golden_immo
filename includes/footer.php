<footer class="pied-page">
    <div class="conteneur">

        <div class="pied-grille">

            <!-- Colonne 1 : Logo + Description -->
            <div>
                <div class="pied-logo">Golden Immo</div>
                <p class="pied-description">
                    Votre agence immobilière de confiance à Cotonou.
                    Nous vous accompagnons dans tous vos projets
                    d'achat, de vente et de location immobilière.
                </p>
            </div>

            <!-- Colonne 2 : Liens rapides -->
            <div>
                <h4 class="pied-titre">Liens rapides</h4>
                <ul class="pied-liens">
                    <li><a href="<?= $base_url ?>index.php">Accueil</a></li>
                    <li><a href="<?= $base_url ?>biens.php">Nos Biens</a></li>
                    <li><a href="<?= $base_url ?>index.php#apropos">À Propos</a></li>
                    <li><a href="<?= $base_url ?>index.php#faq">FAQ</a></li>
                    <li><a href="<?= $base_url ?>index.php#contact">Contact</a></li>
                </ul>
            </div>

            <!-- Colonne 3 : Contact -->
            <div>
                <h4 class="pied-titre">Contact</h4>
                <ul class="pied-liens">
                    <li>Cotonou, Bénin</li>
                    <li>+229 01 00 00 00 00</li>
                    <li>admin@goldenimmo.com</li>
                    <li>Lun - Sam : 8h - 18h</li>
                </ul>
            </div>

        </div>

        <!-- Bas du footer -->
        <div class="pied-bas">
            <p>© <?= date('Y') ?> Golden Immo — Tous droits réservés</p>
        </div>

    </div>
</footer>

<script src="<?= $base_url ?>/assets/js/main.js"></script>
</body>
</html>