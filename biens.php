<?php
session_start();
$base_url = "/golden_immo/";
$titre    = "Nos Biens";
require_once 'config/database.php';
require_once 'includes/header.php';
require_once 'includes/navbar.php';

// Récupérer le filtre sélectionné
$filtre = isset($_GET['type']) ? $_GET['type'] : 'tous';

// Récupérer la recherche
$recherche = isset($_GET['recherche']) ? $_GET['recherche'] : '';

// Construction de la requête selon le filtre
if($filtre == 'location'){
    $sql = "SELECT * FROM biens WHERE statut = 'disponible' AND type_contrat = 'location'";
}elseif($filtre == 'vente'){
    $sql = "SELECT * FROM biens WHERE statut = 'disponible' AND type_contrat = 'vente'";
}else{
    $sql = "SELECT * FROM biens WHERE statut = 'disponible'";
}

// Ajouter la recherche si elle existe
if($recherche != ''){
    $sql .= " AND (ville LIKE '%$recherche%' OR type_bien LIKE '%$recherche%' OR adresse LIKE '%$recherche%')";
}

$sql .= " ORDER BY created_at DESC";

$stmt  = $pdo->query($sql);
$biens = $stmt->fetchAll();
?>

<!-- ===== ENTETE PAGE ===== -->
<div style="background-color:var(--secondaire); padding:40px 0; text-align:center;">
    <h1 style="color:var(--primaire);">Nos Biens Disponibles</h1>
    <p style="color:var(--texte-secondaire);">Trouvez le bien qui vous correspond</p>
</div>

<!-- ===== FILTRES ET RECHERCHE ===== -->
<section class="section section-gris" style="padding:30px 0;">
    <div class="conteneur">

        <!-- Barre de recherche -->
        <form action="biens.php" method="GET" style="display:flex; gap:10px; margin-bottom:20px;">
            <input type="hidden" name="type" value="<?= $filtre ?>">
            <input type="text" name="recherche"
                   placeholder="Rechercher par ville, type de bien..."
                   value="<?= $recherche ?>"
                   style="flex:1; padding:12px 15px; border:1px solid var(--bordure);
                          border-radius:var(--rayon); font-size:15px; outline:none;">
            <button type="submit" class="bouton bouton-primaire">🔍 Rechercher</button>
            <?php if($recherche != ''): ?>
                <a href="biens.php?type=<?= $filtre ?>" class="bouton bouton-secondaire">✕ Effacer</a>
            <?php endif; ?>
        </form>

        <!-- Boutons filtres -->
        <div class="biens-filtres">
            <a href="biens.php?type=tous&recherche=<?= $recherche ?>"
               class="filtre-btn <?= $filtre == 'tous' ? 'actif' : '' ?>">
                Tous
            </a>
            <a href="biens.php?type=location&recherche=<?= $recherche ?>"
               class="filtre-btn <?= $filtre == 'location' ? 'actif' : '' ?>">
                Location
            </a>
            <a href="biens.php?type=vente&recherche=<?= $recherche ?>"
               class="filtre-btn <?= $filtre == 'vente' ? 'actif' : '' ?>">
                Vente
            </a>
        </div>

    </div>
</section>

<!-- ===== LISTE DES BIENS ===== -->
<section class="section section-clair">
    <div class="conteneur">

        <!-- Nombre de résultats -->
        <p style="color:var(--texte-secondaire); margin-bottom:25px;">
            <?= count($biens) ?> bien(s) trouvé(s)
            <?= $recherche != '' ? 'pour "' . $recherche . '"' : '' ?>
        </p>

        <?php if(count($biens) > 0): ?>
            <div class="biens-grille">
                <?php foreach($biens as $bien): ?>

                    <!-- Récupérer la photo principale -->
                    <?php
                        $stmt_photo = $pdo->prepare("SELECT nom_fichier FROM photos_bien WHERE id_bien = :id AND est_principale = 1 LIMIT 1");
                        $stmt_photo->execute([':id' => $bien['id_bien']]);
                        $photo = $stmt_photo->fetch();
                    ?>

                    <div class="bien-carte">

                        <!-- Image -->
                        <?php if($photo): ?>
                            <img src="<?= $base_url ?>assets/images/biens/<?= $photo['nom_fichier'] ?>"
                                 alt="<?= $bien['type_bien'] ?>"
                                 class="bien-image" style="object-fit:cover;">
                        <?php else: ?>
                            <div class="bien-image">🏠</div>
                        <?php endif; ?>

                        <div class="bien-corps">

                            <!-- Badge type -->
                            <span class="bien-badge <?= $bien['type_contrat'] == 'location' ? 'badge-location' : 'badge-vente' ?>">
                                <?= $bien['type_contrat'] == 'location' ? '🔑 Location' : '🏠 Vente' ?>
                            </span>

                            <h3 class="bien-titre"><?= $bien['type_bien'] ?></h3>
                            <p class="bien-ville">📍 <?= $bien['ville'] ?></p>

                            <div class="bien-infos">
                                <span>📐 <?= $bien['superficie'] ?> m²</span>
                                <span>📮 <?= $bien['code_postal'] ?></span>
                            </div>

                            <p class="bien-prix">
                                <?= number_format($bien['prix'], 0, ',', ' ') ?> FCFA
                                <?= $bien['type_contrat'] == 'location' ? '/mois' : '' ?>
                            </p>

                            <a href="bien-detail.php?id=<?= $bien['id_bien'] ?>"
                               class="bouton bouton-primaire bouton-plein">
                                Voir le détail
                            </a>

                        </div>
                    </div>

                <?php endforeach; ?>
            </div>

        <?php else: ?>
            <div class="alerte alerte-info">
                <?php if($recherche != ''): ?>
                    Aucun bien trouvé pour "<?= $recherche ?>".
                    <a href="biens.php">Voir tous les biens</a>
                <?php else: ?>
                    Aucun bien disponible pour le moment. Revenez bientôt !
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </div>
</section>

<?php require_once 'includes/footer.php'; ?>