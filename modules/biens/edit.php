<?php
session_start();
$titre    = "Modifier un Bien";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

// Vérifier le rôle
if($_SESSION['role'] != 'agent' && $_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

// Vérifier que l'id est passé
if(!isset($_GET['id'])){
    header("Location: index.php");
    exit();
}

$id_bien = $_GET['id'];

// Récupérer le bien
$stmt = $pdo->prepare("SELECT * FROM biens WHERE id_bien = :id");
$stmt->execute([':id' => $id_bien]);

if($stmt->rowCount() == 0){
    header("Location: index.php?erreur=Bien introuvable !");
    exit();
}

$bien = $stmt->fetch();

// Récupérer les photos du bien
$stmt_photos = $pdo->prepare("SELECT * FROM photos_bien WHERE id_bien = :id ORDER BY est_principale DESC");
$stmt_photos->execute([':id' => $id_bien]);
$photos = $stmt_photos->fetchAll();

// Récupérer la liste des propriétaires
$stmt_proprios = $pdo->query("SELECT id_utilisateur, nom FROM utilisateurs WHERE role = 'proprietaire' ORDER BY nom");
$proprios      = $stmt_proprios->fetchAll();

$erreur = "";

if(isset($_POST['btn']) && $_POST['btn'] == "Modifier"){

    $type_bien       = $_POST['type_bien'];
    $type_contrat    = $_POST['type_contrat'];
    $adresse         = $_POST['adresse'];
    $code_postal     = $_POST['code_postal'];
    $ville           = $_POST['ville'];
    $superficie      = $_POST['superficie'];
    $prix            = $_POST['prix'];
    $statut          = $_POST['statut'];
    $id_proprietaire = $_POST['id_proprietaire'];

    // Vérification champs obligatoires
    if($type_bien == "" || $type_contrat == "" || $adresse == "" || $ville == "" || $superficie == "" || $prix == "" || $id_proprietaire == ""){
        $erreur = "Veuillez remplir tous les champs obligatoires !";

    }else{

        // Mettre à jour le bien
        $stmt = $pdo->prepare("UPDATE biens SET
                                type_bien       = :type_bien,
                                type_contrat    = :type_contrat,
                                adresse         = :adresse,
                                code_postal     = :code_postal,
                                ville           = :ville,
                                superficie      = :superficie,
                                prix            = :prix,
                                statut          = :statut,
                                id_proprietaire = :id_proprietaire
                                WHERE id_bien   = :id_bien");
        $stmt->execute([
            ':type_bien'       => $type_bien,
            ':type_contrat'    => $type_contrat,
            ':adresse'         => $adresse,
            ':code_postal'     => $code_postal,
            ':ville'           => $ville,
            ':superficie'      => $superficie,
            ':prix'            => $prix,
            ':statut'          => $statut,
            ':id_proprietaire' => $id_proprietaire,
            ':id_bien'         => $id_bien
        ]);

        // Nouvelles photos ajoutées ?
        if(!empty($_FILES['photos']['name'][0])){

            $dossier        = '../../assets/images/biens/';
            $extensions_ok  = ['jpg', 'jpeg', 'png', 'webp'];

            foreach($_FILES['photos']['tmp_name'] as $cle => $tmp){
                if($_FILES['photos']['error'][$cle] == 0){

                    $nom_original = $_FILES['photos']['name'][$cle];
                    $extension    = strtolower(pathinfo($nom_original, PATHINFO_EXTENSION));

                    if(in_array($extension, $extensions_ok)){

                        $nom_fichier = 'bien_' . $id_bien . '_' . uniqid() . '.' . $extension;

                        if(move_uploaded_file($tmp, $dossier . $nom_fichier)){

                            // Vérifier si le bien a déjà une photo principale
                            $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM photos_bien WHERE id_bien = :id_bien AND est_principale = 1");
                            $stmt_check->execute([':id_bien' => $id_bien]);
                            $a_principale = $stmt_check->fetchColumn();

                            $est_principale = ($cle == 0 && !$a_principale) ? 1 : 0;

                            $stmt_photo = $pdo->prepare("INSERT INTO photos_bien (id_bien, nom_fichier, est_principale) VALUES (:id_bien, :nom_fichier, :est_principale)");
                            $stmt_photo->execute([
                                ':id_bien'        => $id_bien,
                                ':nom_fichier'    => $nom_fichier,
                                ':est_principale' => $est_principale
                            ]);
                        }
                    }
                }
            }
        }

        // Journal d'activité
        $stmt_log = $pdo->prepare("INSERT INTO journal_activite (action_ja, details, id_utilisateur) VALUES (:action, :details, :id)");
        $stmt_log->execute([
            ':action'  => "Modification du bien ID: " . $id_bien,
            ':details' => "Type: " . $type_bien . " | Ville: " . $ville . " | Prix: " . $prix . " FCFA",
            ':id'      => $_SESSION['id_utilisateur']
        ]);

        header("Location: index.php?succes=Bien modifié avec succès !");
        exit();
    }

    // Si erreur → recharger les valeurs postées
    $bien['type_bien']       = $_POST['type_bien'];
    $bien['type_contrat']    = $_POST['type_contrat'];
    $bien['adresse']         = $_POST['adresse'];
    $bien['code_postal']     = $_POST['code_postal'];
    $bien['ville']           = $_POST['ville'];
    $bien['superficie']      = $_POST['superficie'];
    $bien['prix']            = $_POST['prix'];
    $bien['statut']          = $_POST['statut'];
    $bien['id_proprietaire'] = $_POST['id_proprietaire'];
}
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Modifier un Bien</h1>
            <p class="page-sous-titre">Modifiez les informations du bien immobilier</p>
        </div>
        <a href="index.php" class="bouton bouton-secondaire">← Retour</a>
    </div>

    <?php if($erreur != ""): ?>
        <div class="alerte alerte-danger"><?= $erreur ?></div>
    <?php endif; ?>

    <div class="admin-section">
        <form action="edit.php?id=<?= $id_bien ?>" method="POST" enctype="multipart/form-data">

            <!-- Infos générales -->
            <h3 class="admin-section-titre">Informations générales</h3>
            <div class="form-grille">

                <div class="champ-groupe">
                    <label>Type de bien *</label>
                    <select name="type_bien">
                        <option value="">-- Choisir --</option>
                        <option value="Villa"       <?= $bien['type_bien'] == 'Villa'       ? 'selected' : '' ?>>Villa</option>
                        <option value="Appartement" <?= $bien['type_bien'] == 'Appartement' ? 'selected' : '' ?>>Appartement</option>
                        <option value="Duplex"      <?= $bien['type_bien'] == 'Duplex'      ? 'selected' : '' ?>>Duplex</option>
                        <option value="Studio"      <?= $bien['type_bien'] == 'Studio'      ? 'selected' : '' ?>>Studio</option>
                        <option value="Bureau"      <?= $bien['type_bien'] == 'Bureau'      ? 'selected' : '' ?>>Bureau</option>
                        <option value="Terrain"     <?= $bien['type_bien'] == 'Terrain'     ? 'selected' : '' ?>>Terrain</option>
                        <option value="Commerce"    <?= $bien['type_bien'] == 'Commerce'    ? 'selected' : '' ?>>Commerce</option>
                    </select>
                </div>

                <div class="champ-groupe">
                    <label>Type de contrat *</label>
                    <select name="type_contrat">
                        <option value="">-- Choisir --</option>
                        <option value="vente"    <?= $bien['type_contrat'] == 'vente'    ? 'selected' : '' ?>><i class="fa-solid fa-house"></i> Vente</option>
                        <option value="location" <?= $bien['type_contrat'] == 'location' ? 'selected' : '' ?>><i class="fa-solid fa-key"></i> Location</option>
                    </select>
                </div>

                <div class="champ-groupe">
                    <label>Propriétaire *</label>
                    <select name="id_proprietaire">
                        <option value="">-- Choisir --</option>
                        <?php foreach($proprios as $proprio): ?>
                            <option value="<?= $proprio['id_utilisateur'] ?>"
                                <?= $bien['id_proprietaire'] == $proprio['id_utilisateur'] ? 'selected' : '' ?>>
                                <?= $proprio['nom'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="champ-groupe">
                    <label>Statut *</label>
                    <select name="statut">
                        <option value="disponible" <?= $bien['statut'] == 'disponible' ? 'selected' : '' ?>><i class="fa-solid fa-check"></i> Disponible</option>
                        <option value="loue"       <?= $bien['statut'] == 'loue'       ? 'selected' : '' ?>><i class="fa-solid fa-key"></i> Loué</option>
                        <option value="vendu"      <?= $bien['statut'] == 'vendu'      ? 'selected' : '' ?>><i class="fa-solid fa-house"></i> Vendu</option>
                        <option value="en_attente" <?= $bien['statut'] == 'en_attente' ? 'selected' : '' ?>><i class="fa-solid fa-clock"></i> En attente</option>
                    </select>
                </div>

                <div class="champ-groupe">
                    <label>Superficie (m²) *</label>
                    <input type="number" name="superficie"
                           value="<?= $bien['superficie'] ?>">
                </div>

                <div class="champ-groupe">
                    <label>Prix (FCFA) *</label>
                    <input type="number" name="prix"
                           value="<?= $bien['prix'] ?>">
                </div>

            </div>

            <!-- Localisation -->
            <h3 class="admin-section-titre" style="margin-top:25px;">Localisation</h3>
            <div class="form-grille">

                <div class="champ-groupe form-plein">
                    <label>Adresse complète *</label>
                    <input type="text" name="adresse"
                           value="<?= $bien['adresse'] ?>">
                </div>

                <div class="champ-groupe">
                    <label>Ville *</label>
                    <input type="text" name="ville"
                           value="<?= $bien['ville'] ?>">
                </div>

                <div class="champ-groupe">
                    <label>Code Postal</label>
                    <input type="text" name="code_postal"
                           value="<?= $bien['code_postal'] ?>">
                </div>

            </div>

            <!-- Photos existantes -->
            <?php if(count($photos) > 0): ?>
                <h3 class="admin-section-titre" style="margin-top:25px;"><i class="fa-solid fa-camera"></i> Photos actuelles</h3>
                <div style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:20px;">
                    <?php foreach($photos as $photo): ?>
                        <div style="position:relative; display:inline-block;">

                            <img src="/golden_immo/assets/images/biens/<?= $photo['nom_fichier'] ?>"
                                 style="width:120px; height:90px; object-fit:cover;
                                        border-radius:var(--rayon);
                                        border:2px solid <?= $photo['est_principale'] ? 'var(--primaire)' : 'var(--bordure)' ?>;">

                            <!-- Badge principale -->
                            <?php if($photo['est_principale']): ?>
                                <span style="position:absolute; bottom:5px; left:5px;
                                             background:var(--primaire); color:white;
                                             font-size:10px; padding:2px 6px; border-radius:10px;">
                                    Principale
                                </span>
                            <?php endif; ?>

                            <!-- Bouton supprimer photo -->
                            <a href="supprimer_photo.php?id=<?= $photo['id_photo'] ?>&id_bien=<?= $id_bien ?>"
                               style="position:absolute; top:3px; right:3px;
                                      background:var(--danger); color:white;
                                      border-radius:50%; width:20px; height:20px;
                                      display:flex; align-items:center; justify-content:center;
                                      font-size:12px; text-decoration:none;"
                               onclick="return confirm('Supprimer cette photo ?')">
                                ✕
                            </a>

                            <!-- Définir comme principale -->
                            <?php if(!$photo['est_principale']): ?>
                                <a href="principale_photo.php?id=<?= $photo['id_photo'] ?>&id_bien=<?= $id_bien ?>"
                                   style="position:absolute; top:3px; left:3px;
                                          background:var(--succes); color:white;
                                          font-size:9px; padding:2px 5px; border-radius:10px;
                                          text-decoration:none;">
                                    <i class="fa-solid fa-star"></i> Principale
                                </a>
                            <?php endif; ?>

                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <!-- Ajouter nouvelles photos -->
            <h3 class="admin-section-titre" style="margin-top:25px;"><i class="fa-solid fa-camera"></i> Ajouter des photos</h3>
            <div class="champ-groupe">
                <label>Nouvelles photos (optionnel)</label>
                <input type="file" name="photos[]" multiple
                       accept=".jpg,.jpeg,.png,.webp"
                       onchange="previsualiserPhotos(this)">
                <small style="color:var(--texte-secondaire);">
                    Formats acceptés : JPG, JPEG, PNG, WEBP
                </small>
            </div>

            <div id="preview-photos" style="display:flex; gap:10px; flex-wrap:wrap; margin-top:15px;"></div>

            <!-- Boutons -->
            <div style="margin-top:30px; display:flex; gap:15px;">
                <input type="submit" name="btn" value="Modifier"
                       class="bouton bouton-primaire">
                <a href="index.php" class="bouton bouton-secondaire">Annuler</a>
            </div>

        </form>
    </div>

</div>

<script>
function previsualiserPhotos(input) {
    var preview = document.getElementById('preview-photos');
    preview.innerHTML = '';
    var fichiers = input.files;
    for(var i = 0; i < fichiers.length; i++){
        var reader = new FileReader();
        reader.onload = function(e) {
            var img = document.createElement('img');
            img.src = e.target.result;
            img.style.cssText = 'width:120px; height:90px; object-fit:cover; border-radius:var(--rayon); border:2px solid var(--bordure);';
            preview.appendChild(img);
        }
        reader.readAsDataURL(fichiers[i]);
    }
}
</script>

<?php require_once '../../includes/admin/footer.php'; ?>