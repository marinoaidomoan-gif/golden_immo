<?php
session_start();
$titre    = "Soumettre un Bien";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

// Réservé aux propriétaires
if($_SESSION['role'] != 'proprietaire'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

$type_bien    = "";
$type_contrat = "";
$adresse      = "";
$code_postal  = "";
$ville        = "";
$superficie   = "";
$prix         = "";
$erreur       = "";

if(isset($_POST['btn']) && $_POST['btn'] == "Soumettre"){

    $type_bien    = $_POST['type_bien'];
    $type_contrat = $_POST['type_contrat'];
    $adresse      = $_POST['adresse'];
    $code_postal  = $_POST['code_postal'];
    $ville        = $_POST['ville'];
    $superficie   = $_POST['superficie'];
    $prix         = $_POST['prix'];

    if($type_bien == "" || $type_contrat == "" || $adresse == "" || $ville == "" || $superficie == "" || $prix == ""){
        $erreur = "Veuillez remplir tous les champs obligatoires !";

    }else{

        // Insérer le bien avec statut en_attente
        $stmt = $pdo->prepare("INSERT INTO biens (type_bien, type_contrat, adresse, code_postal, ville, superficie, prix, statut, id_proprietaire)
                               VALUES (:type_bien, :type_contrat, :adresse, :code_postal, :ville, :superficie, :prix, 'en_attente', :id_proprietaire)");
        $stmt->execute([
            ':type_bien'       => $type_bien,
            ':type_contrat'    => $type_contrat,
            ':adresse'         => $adresse,
            ':code_postal'     => $code_postal,
            ':ville'           => $ville,
            ':superficie'      => $superficie,
            ':prix'            => $prix,
            ':id_proprietaire' => $_SESSION['id_utilisateur']
        ]);

        $id_bien = $pdo->lastInsertId();

        // Gérer les photos si uploadées
        if(!empty($_FILES['photos']['name'][0])){

            $dossier        = '../../assets/images/biens/';
            $extensions_ok  = ['jpg', 'jpeg', 'png', 'webp'];
            $premiere_photo = true;

            foreach($_FILES['photos']['tmp_name'] as $cle => $tmp){
                if($_FILES['photos']['error'][$cle] == 0){

                    $nom_original = $_FILES['photos']['name'][$cle];
                    $extension    = strtolower(pathinfo($nom_original, PATHINFO_EXTENSION));

                    if(in_array($extension, $extensions_ok)){

                        $nom_fichier = 'bien_' . $id_bien . '_' . uniqid() . '.' . $extension;

                        if(move_uploaded_file($tmp, $dossier . $nom_fichier)){
                            $est_principale = $premiere_photo ? 1 : 0;
                            $stmt_photo = $pdo->prepare("INSERT INTO photos_bien (id_bien, nom_fichier, est_principale)
                                                         VALUES (:id_bien, :nom_fichier, :est_principale)");
                            $stmt_photo->execute([
                                ':id_bien'        => $id_bien,
                                ':nom_fichier'    => $nom_fichier,
                                ':est_principale' => $est_principale
                            ]);
                            $premiere_photo = false;
                        }
                    }
                }
            }
        }

        // Journal
        $stmt_log = $pdo->prepare("INSERT INTO journal_activite (action_ja, details, id_utilisateur)
                                   VALUES (:action, :details, :id)");
        $stmt_log->execute([
            ':action'  => "Soumission bien : " . $type_bien . " a " . $ville,
            ':details' => "Bien ID: " . $id_bien . " | Statut: en_attente",
            ':id'      => $_SESSION['id_utilisateur']
        ]);

        header("Location: index.php?succes=Bien soumis avec succès ! En attente de validation par un agent.");
        exit();
    }
}
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Soumettre un Bien</h1>
            <p class="page-sous-titre">Soumettez votre bien pour validation par notre équipe</p>
        </div>
        <a href="index.php" class="bouton bouton-secondaire">
            <i class="fa-solid fa-arrow-left"></i> Retour
        </a>
    </div>

    <!-- Info validation -->
    <div class="alerte alerte-info">
        <i class="fa-solid fa-circle-info"></i>
        Votre bien sera examiné par notre équipe avant d'être publié sur le site.
        Ce processus prend généralement 24 à 48 heures.
    </div>

    <?php if($erreur != ""): ?>
        <div class="alerte alerte-danger"><?= $erreur ?></div>
    <?php endif; ?>

    <div class="admin-section">
        <form action="soumettre.php" method="POST" enctype="multipart/form-data">

            <h3 class="admin-section-titre">Informations generales</h3>
            <div class="form-grille">

                <div class="champ-groupe">
                    <label>Type de bien *</label>
                    <select name="type_bien">
                        <option value="">-- Choisir --</option>
                        <option value="Villa"       <?= $type_bien == 'Villa'       ? 'selected' : '' ?>>Villa</option>
                        <option value="Appartement" <?= $type_bien == 'Appartement' ? 'selected' : '' ?>>Appartement</option>
                        <option value="Duplex"      <?= $type_bien == 'Duplex'      ? 'selected' : '' ?>>Duplex</option>
                        <option value="Studio"      <?= $type_bien == 'Studio'      ? 'selected' : '' ?>>Studio</option>
                        <option value="Bureau"      <?= $type_bien == 'Bureau'      ? 'selected' : '' ?>>Bureau</option>
                        <option value="Terrain"     <?= $type_bien == 'Terrain'     ? 'selected' : '' ?>>Terrain</option>
                        <option value="Commerce"    <?= $type_bien == 'Commerce'    ? 'selected' : '' ?>>Commerce</option>
                    </select>
                </div>

                <div class="champ-groupe">
                    <label>Type de contrat *</label>
                    <select name="type_contrat">
                        <option value="">-- Choisir --</option>
                        <option value="vente"    <?= $type_contrat == 'vente'    ? 'selected' : '' ?>>Vente</option>
                        <option value="location" <?= $type_contrat == 'location' ? 'selected' : '' ?>>Location</option>
                    </select>
                </div>

                <div class="champ-groupe">
                    <label>Superficie (m²) *</label>
                    <input type="number" name="superficie"
                           placeholder="Ex: 120"
                           value="<?= $superficie ?>">
                </div>

                <div class="champ-groupe">
                    <label>Prix (FCFA) *</label>
                    <input type="number" name="prix"
                           placeholder="Ex: 25000000"
                           value="<?= $prix ?>">
                </div>

            </div>

            <h3 class="admin-section-titre">Localisation</h3>
            <div class="form-grille">

                <div class="champ-groupe form-plein">
                    <label>Adresse complète *</label>
                    <input type="text" name="adresse"
                           placeholder="Ex: Rue des Cocotiers, Fidjrossè"
                           value="<?= $adresse ?>">
                </div>

                <div class="champ-groupe">
                    <label>Ville *</label>
                    <input type="text" name="ville"
                           placeholder="Ex: Cotonou"
                           value="<?= $ville ?>">
                </div>

                <div class="champ-groupe">
                    <label>Code Postal</label>
                    <input type="text" name="code_postal"
                           placeholder="Ex: 00229"
                           value="<?= $code_postal ?>">
                </div>

            </div>

            <h3 class="admin-section-titre">Photos</h3>
            <div class="champ-groupe">
                <label>Photos du bien (optionnel)</label>
                <input type="file" name="photos[]" multiple
                       accept=".jpg,.jpeg,.png,.webp"
                       onchange="previsualiserPhotos(this)">
                <small>Formats acceptés : JPG, JPEG, PNG, WEBP</small>
            </div>

            <div id="preview-photos" class="preview-photos-grille"></div>

            <div class="form-boutons">
                <input type="submit" name="btn" value="Soumettre"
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
            var div = document.createElement('div');
            div.className = 'preview-photo-item';
            var img = document.createElement('img');
            img.src = e.target.result;
            img.className = 'preview-photo-img';
            if(preview.children.length === 0){
                var badge = document.createElement('span');
                badge.textContent = 'Principale';
                badge.className = 'preview-photo-badge';
                div.appendChild(badge);
            }
            div.appendChild(img);
            preview.appendChild(div);
        }
        reader.readAsDataURL(fichiers[i]);
    }
}
</script>

<?php require_once '../../includes/admin/footer.php'; ?>