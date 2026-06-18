<?php
session_start();
$base_url = "/golden_immo/";
$titre    = "Détail du Bien";
require_once 'config/database.php';
require_once 'includes/header.php';
require_once 'includes/navbar.php';

// Vérifier que l'id est passé en URL
if(!isset($_GET['id'])){
    header("Location: biens.php");
    exit();
}

$id_bien = $_GET['id'];

// Récupérer le bien
$stmt = $pdo->prepare("SELECT * FROM biens WHERE id_bien = :id AND statut = 'disponible'");
$stmt->execute([':id' => $id_bien]);

// Si le bien n'existe pas → rediriger
if($stmt->rowCount() == 0){
    header("Location: biens.php");
    exit();
}

$bien = $stmt->fetch();

// Récupérer toutes les photos du bien
$stmt_photos = $pdo->prepare("SELECT * FROM photos_bien WHERE id_bien = :id ORDER BY est_principale DESC");
$stmt_photos->execute([':id' => $id_bien]);
$photos = $stmt_photos->fetchAll();

// Récupérer la photo principale
$stmt_principale = $pdo->prepare("SELECT nom_fichier FROM photos_bien WHERE id_bien = :id AND est_principale = 1 LIMIT 1");
$stmt_principale->execute([':id' => $id_bien]);
$photo_principale = $stmt_principale->fetch();
?>

<!-- ENTETE -->
<div class="detail-entete">
    <div class="conteneur">
        <a href="biens.php" class="detail-retour">← Retour aux biens</a>
    </div>
</div>

<!-- DETAIL -->
<section class="section section-clair">
    <div class="conteneur">
        <div class="detail-grille">

            <!-- Colonne gauche : Photos -->
            <div>
                <?php if($photo_principale): ?>
                    <img src="<?= $base_url ?>assets/images/biens/<?= $photo_principale['nom_fichier'] ?>"
                         alt="<?= $bien['type_bien'] ?>"
                         id="photo-principale"
                         class="detail-photo-principale">
                <?php else: ?>
                    <div class="detail-photo-vide"><i class="fa-solid fa-house"></i></div>
                <?php endif; ?>

                <?php if(count($photos) > 1): ?>
                    <div class="detail-galerie">
                        <?php foreach($photos as $photo): ?>
                            <img src="<?= $base_url ?>assets/images/biens/<?= $photo['nom_fichier'] ?>"
                                 alt="Photo"
                                 onclick="changerPhoto(this.src)"
                                 class="detail-miniature">
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Colonne droite : Infos -->
            <div>
                <span class="bien-badge <?= $bien['type_contrat'] == 'location' ? 'badge-location' : 'badge-vente' ?>">
                    <?= $bien['type_contrat'] == 'location' ? '<i class="fa-solid fa-key"></i> Location' : '<i class="fa-solid fa-house"></i> Vente' ?>
                </span>

                <h1 class="detail-titre"><?= $bien['type_bien'] ?></h1>

                <p class="detail-adresse">
                    📍 <?= $bien['adresse'] ?>, <?= $bien['ville'] ?>
                </p>

                <p class="detail-prix">
                    <?= number_format($bien['prix'], 0, ',', ' ') ?> FCFA
                    <?= $bien['type_contrat'] == 'location' ? '<span class="detail-prix-unite">/mois</span>' : '' ?>
                </p>

                <!-- Caractéristiques -->
                <div class="detail-caracteristiques">
                    <h3>Caractéristiques</h3>
                    <div class="detail-carac-grille">
                        <div>
                            <div class="detail-carac-label">Type</div>
                            <div class="detail-carac-valeur"><?= $bien['type_bien'] ?></div>
                        </div>
                        <div>
                            <div class="detail-carac-label">Superficie</div>
                            <div class="detail-carac-valeur"><?= $bien['superficie'] ?> m²</div>
                        </div>
                        <div>
                            <div class="detail-carac-label">Ville</div>
                            <div class="detail-carac-valeur"><?= $bien['ville'] ?></div>
                        </div>
                        <div>
                            <div class="detail-carac-label">Code Postal</div>
                            <div class="detail-carac-valeur"><?= $bien['code_postal'] ?></div>
                        </div>
                        <div>
                            <div class="detail-carac-label">Statut</div>
                            <div class="detail-carac-valeur disponible">Disponible <i class="fa-solid fa-check"></i></div>
                        </div>
                        <div>
                            <div class="detail-carac-label">Type contrat</div>
                            <div class="detail-carac-valeur">
                                <?= $bien['type_contrat'] == 'location' ? 'Location' : 'Vente' ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bouton demande de visite -->
                <?php if(isset($_SESSION['id_utilisateur']) && $_SESSION['role'] == 'client'): ?>
                    <a href="modules/visites/demande.php?id_bien=<?= $bien['id_bien'] ?>"
                       class="bouton bouton-primaire bouton-plein">
                        <i class="fa-solid fa-calendar-days"></i> Demander une visite
                    </a>

                <?php elseif(!isset($_SESSION['id_utilisateur'])): ?>
                    <div class="alerte alerte-info">
                        Vous devez être connecté pour demander une visite.
                    </div>
                    <a href="auth/login.php" class="bouton bouton-primaire bouton-plein">
                        <i class="fa-solid fa-lock"></i> Se connecter pour demander une visite
                    </a>
                    <a href="auth/register.php" class="bouton bouton-contour bouton-plein"
                       style="margin-top:10px; display:block; text-align:center;">
                        Pas encore de compte ? S'inscrire
                    </a>

                <?php else: ?>
                    <div class="alerte alerte-info">
                        Seuls les clients peuvent faire une demande de visite.
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</section>

<script>
function changerPhoto(src) {
    document.getElementById('photo-principale').src = src;
}
</script>

<?php require_once 'includes/footer.php'; ?>