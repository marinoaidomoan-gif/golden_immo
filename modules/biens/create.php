<?php
session_start();
$titre    = "Ajouter un Bien";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

// Vérifier le rôle
if($_SESSION['role'] != 'agent' && $_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

// Variables
$type_bien     = "";
$type_contrat  = "";
$adresse       = "";
$code_postal   = "";
$ville         = "";
$superficie    = "";
$prix          = "";
$id_proprietaire = "";
$erreur        = "";
$succes        = "";

// Récupérer la liste des propriétaires
$stmt_proprios = $pdo->query("SELECT id_utilisateur, nom FROM utilisateurs WHERE role = 'proprietaire' ORDER BY nom");
$proprios      = $stmt_proprios->fetchAll();

if(isset($_POST['btn']) && $_POST['btn'] == "Ajouter"){

    $type_bien       = $_POST['type_bien'];
    $type_contrat    = $_POST['type_contrat'];
    $adresse         = $_POST['adresse'];
    $code_postal     = $_POST['code_postal'];
    $ville           = $_POST['ville'];
    $superficie      = $_POST['superficie'];
    $prix            = $_POST['prix'];
    $id_proprietaire = $_POST['id_proprietaire'];

    // Vérification des champs obligatoires
    if($type_bien == "" || $type_contrat == "" || $adresse == "" || $ville == "" || $superficie == "" || $prix == "" || $id_proprietaire == ""){
        $erreur = "Veuillez remplir tous les champs obligatoires !";

    }else{

        // Insérer le bien
        $stmt = $pdo->prepare("INSERT INTO biens (type_bien, type_contrat, adresse, code_postal, ville, superficie, prix, statut, id_proprietaire, id_agent)
                                VALUES (:type_bien, :type_contrat, :adresse, :code_postal, :ville, :superficie, :prix, 'disponible', :id_proprietaire, :id_agent)");
        $stmt->execute([
            ':type_bien'       => $type_bien,
            ':type_contrat'    => $type_contrat,
            ':adresse'         => $adresse,
            ':code_postal'     => $code_postal,
            ':ville'           => $ville,
            ':superficie'      => $superficie,
            ':prix'            => $prix,
            ':id_proprietaire' => $id_proprietaire,
            ':id_agent'        => $_SESSION['id_utilisateur']
        ]);

        // Récupérer l'id du bien inséré
        $id_bien = $pdo->lastInsertId();

        // ===== GESTION DES PHOTOS =====
        if(!empty($_FILES['photos']['name'][0])){

            $dossier       = '../../assets/images/biens/';
            $extensions_ok = ['jpg', 'jpeg', 'png', 'webp'];
            $premiere_photo = true;

            foreach($_FILES['photos']['tmp_name'] as $cle => $tmp){

                // Vérifier que le fichier est valide
                if($_FILES['photos']['error'][$cle] == 0){

                    $nom_original = $_FILES['photos']['name'][$cle];
                    $extension    = strtolower(pathinfo($nom_original, PATHINFO_EXTENSION));

                    // Vérifier l'extension
                    if(in_array($extension, $extensions_ok)){

                        // Générer un nom unique
                        $nom_fichier = 'bien_' . $id_bien . '_' . uniqid() . '.' . $extension;

                        // Déplacer le fichier
                        if(move_uploaded_file($tmp, $dossier . $nom_fichier)){

                            // La première photo = principale
                            $est_principale = $premiere_photo ? 1 : 0;

                            // Insérer en base
                            $stmt_photo = $pdo->prepare("INSERT INTO photos_bien (id_bien, nom_fichier, est_principale) VALUES (:id_bien, :nom_fichier, :est_principale)");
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

        // Journal d'activité
        $action  = "Ajout du bien : " . $type_bien . " à " . $ville;
        $stmt_log = $pdo->prepare("INSERT INTO journal_activite (action_ja, details, id_utilisateur) VALUES (:action, :details, :id)");
        $stmt_log->execute([
            ':action'  => $action,
            ':details' => "Bien ID: " . $id_bien . " | Prix: " . $prix . " FCFA",
            ':id'      => $_SESSION['id_utilisateur']
        ]);

        header("Location: index.php?succes=Bien ajouté avec succès !");
        exit();
    }
}
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Ajouter un Bien</h1>
            <p class="page-sous-titre">Remplissez les informations du bien immobilier</p>
        </div>
        <a href="index.php" class="bouton bouton-secondaire">← Retour</a>
    </div>

    <?php if($erreur != ""): ?>
        <div class="alerte alerte-danger"><?= $erreur ?></div>
    <?php endif; ?>

    <div class="admin-section">
        <form action="create.php" method="POST" enctype="multipart/form-data">

            <!-- Infos générales -->
            <h3 class="admin-section-titre"><i class="fa-solid fa-clipboard-list"></i> Informations générales</h3>
            <div class="form-grille">

                <div class="champ-groupe">
                    <label>Type de bien *</label>
                    <select name="type_bien">
                        <option value="">-- Choisir --</option>
                        <option value="Villa"        <?= $type_bien == 'Villa'        ? 'selected' : '' ?>>Villa</option>
                        <option value="Appartement"  <?= $type_bien == 'Appartement'  ? 'selected' : '' ?>>Appartement</option>
                        <option value="Duplex"       <?= $type_bien == 'Duplex'       ? 'selected' : '' ?>>Duplex</option>
                        <option value="Studio"       <?= $type_bien == 'Studio'       ? 'selected' : '' ?>>Studio</option>
                        <option value="Bureau"       <?= $type_bien == 'Bureau'       ? 'selected' : '' ?>>Bureau</option>
                        <option value="Terrain"      <?= $type_bien == 'Terrain'      ? 'selected' : '' ?>>Terrain</option>
                        <option value="Commerce"     <?= $type_bien == 'Commerce'     ? 'selected' : '' ?>>Commerce</option>
                    </select>
                </div>

                <div class="champ-groupe">
                    <label>Type de contrat *</label>
                    <select name="type_contrat">
                        <option value="">-- Choisir --</option>
                        <option value="vente"    <?= $type_contrat == 'vente'    ? 'selected' : '' ?>><i class="fa-solid fa-house"></i> Vente</option>
                        <option value="location" <?= $type_contrat == 'location' ? 'selected' : '' ?>><i class="fa-solid fa-key"></i> Location</option>
                    </select>
                </div>

                <div class="champ-groupe">
                    <label>Propriétaire *</label>
                    <select name="id_proprietaire">
                        <option value="">-- Choisir un propriétaire --</option>
                        <?php foreach($proprios as $proprio): ?>
                            <option value="<?= $proprio['id_utilisateur'] ?>"
                                <?= $id_proprietaire == $proprio['id_utilisateur'] ? 'selected' : '' ?>>
                                <?= $proprio['nom'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="champ-groupe">
                    <label>Superficie (m²) *</label>
                    <input type="number" name="superficie"
                           placeholder="Ex: 120" value="<?= $superficie ?>">
                </div>

            </div>

            <!-- Localisation -->
            <h3 class="admin-section-titre" style="margin-top:25px;"><i class="fa-solid fa-location-dot"></i> Localisation</h3>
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
                           placeholder="Ex: Cotonou" value="<?= $ville ?>">
                </div>

                <div class="champ-groupe">
                    <label>Code Postal</label>
                    <input type="text" name="code_postal"
                           placeholder="Ex: 00229" value="<?= $code_postal ?>">
                </div>

            </div>

            <!-- Prix -->
            <h3 class="admin-section-titre" style="margin-top:25px;"><i class="fa-solid fa-money-bill-wave"></i> Prix</h3>
            <div class="form-grille">

                <div class="champ-groupe">
                    <label>Prix (FCFA) *</label>
                    <input type="number" name="prix"
                           placeholder="Ex: 25000000" value="<?= $prix ?>">
                </div>

            </div>

            <!-- Photos -->
            <h3 class="admin-section-titre" style="margin-top:25px;"><i class="fa-solid fa-camera"></i> Photos</h3>
            <div class="champ-groupe">
                <label>Photos du bien (la 1ère sera la photo principale)</label>
                <input type="file" name="photos[]" multiple
                       accept=".jpg,.jpeg,.png,.webp"
                       id="input-photos"
                       onchange="previsualiserPhotos(this)">
                <small style="color:var(--texte-secondaire);">
                    Formats acceptés : JPG, JPEG, PNG, WEBP — Plusieurs photos possibles
                </small>
            </div>

            <!-- Prévisualisation photos -->
            <div id="preview-photos" style="display:flex; gap:10px; flex-wrap:wrap; margin-top:15px;"></div>

            <!-- Boutons -->
            <div style="margin-top:30px; display:flex; gap:15px;">
                <input type="submit" name="btn" value="Ajouter"
                       class="bouton bouton-primaire">
                <a href="index.php" class="bouton bouton-secondaire">Annuler</a>
            </div>

        </form>
    </div>

</div>

<script>
// Prévisualisation des photos avant upload
function previsualiserPhotos(input) {
    var preview = document.getElementById('preview-photos');
    preview.innerHTML = '';

    var fichiers = input.files;
    for(var i = 0; i < fichiers.length; i++){
        var reader = new FileReader();
        reader.onload = function(e) {
            var div = document.createElement('div');
            div.style.cssText = 'position:relative; display:inline-block;';

            var img = document.createElement('img');
            img.src = e.target.result;
            img.style.cssText = 'width:120px; height:90px; object-fit:cover; border-radius:var(--rayon); border:2px solid var(--bordure);';

            // Badge "Principale" sur la première photo
            if(preview.children.length === 0){
                var badge = document.createElement('span');
                badge.textContent = 'Principale';
                badge.style.cssText = 'position:absolute; bottom:5px; left:5px; background:var(--primaire); color:white; font-size:10px; padding:2px 6px; border-radius:10px;';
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