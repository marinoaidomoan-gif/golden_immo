<?php
session_start();
$titre    = "Ajouter un Client";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

// Vérifier le rôle
if($_SESSION['role'] != 'agent' && $_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

$nom       = "";
$email     = "";
$telephone = "";
$adresse   = "";
$erreur    = "";

if(isset($_POST['btn']) && $_POST['btn'] == "Ajouter"){

    $nom       = $_POST['nom'];
    $email     = $_POST['email'];
    $telephone = $_POST['telephone'];
    $adresse   = $_POST['adresse'];
    $pwd       = $_POST['mot_de_passe'];

    if($nom == "" || $email == "" || $pwd == ""){
        $erreur = "Veuillez remplir tous les champs obligatoires !";

    }else{

        // Vérifier que l'email n'existe pas déjà
        $stmt = $pdo->prepare("SELECT id_utilisateur FROM utilisateurs WHERE email = :email");
        $stmt->execute([':email' => $email]);

        if($stmt->rowCount() != 0){
            $erreur = "Cet email est déjà utilisé !";

        }else{

            $pwd_hash = password_hash($pwd, PASSWORD_DEFAULT);
            $date     = date('Y-m-d');

            $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom, email, mot_de_passe, telephone, adresse, role, date_inscription)
                                   VALUES (:nom, :email, :mot_de_passe, :telephone, :adresse, 'client', :date)");
            $stmt->execute([
                ':nom'          => $nom,
                ':email'        => $email,
                ':mot_de_passe' => $pwd_hash,
                ':telephone'    => $telephone,
                ':adresse'      => $adresse,
                ':date'         => $date
            ]);

            // Journal
            $stmt_log = $pdo->prepare("INSERT INTO journal_activite (action_ja, details, id_utilisateur)
                                       VALUES (:action, :details, :id)");
            $stmt_log->execute([
                ':action'  => "Ajout client : " . $nom,
                ':details' => "Email: " . $email,
                ':id'      => $_SESSION['id_utilisateur']
            ]);

            header("Location: index.php?succes=Client ajouté avec succès !");
            exit();
        }
    }
}
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Ajouter un Client</h1>
            <p class="page-sous-titre">Remplissez les informations du client</p>
        </div>
        <a href="index.php" class="bouton bouton-secondaire">
            <i class="fa-solid fa-arrow-left"></i> Retour
        </a>
    </div>

    <?php if($erreur != ""): ?>
        <div class="alerte alerte-danger"><?= $erreur ?></div>
    <?php endif; ?>

    <div class="admin-section">
        <form action="create.php" method="POST">

            <h3 class="admin-section-titre">Informations personnelles</h3>
            <div class="form-grille">

                <div class="champ-groupe">
                    <label>Nom complet *</label>
                    <input type="text" name="nom"
                           placeholder="Ex: Madjib Soon"
                           value="<?= $nom ?>">
                </div>

                <div class="champ-groupe">
                    <label>Email *</label>
                    <input type="email" name="email"
                           placeholder="Ex: Roland@email.com"
                           value="<?= $email ?>">
                </div>

                <div class="champ-groupe">
                    <label>Telephone</label>
                    <input type="text" name="telephone"
                           placeholder="Ex: +229 00 00 00 00"
                           value="<?= $telephone ?>">
                </div>

                <div class="champ-groupe">
                    <label>Adresse</label>
                    <input type="text" name="adresse"
                           placeholder="Ex: Cotonou, Bénin"
                           value="<?= $adresse ?>">
                </div>

                <div class="champ-groupe">
                    <label>Mot de passe *</label>
                    <input type="password" name="mot_de_passe"
                           placeholder="Minimum 8 caractères">
                </div>

            </div>

            <div class="form-boutons">
                <input type="submit" name="btn" value="Ajouter"
                       class="bouton bouton-primaire">
                <a href="index.php" class="bouton bouton-secondaire">Annuler</a>
            </div>

        </form>
    </div>

</div>

<?php require_once '../../includes/admin/footer.php'; ?>