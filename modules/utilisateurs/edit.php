<?php
session_start();
$titre    = "Modifier un Utilisateur";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

if($_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

if(!isset($_GET['id'])){
    header("Location: index.php");
    exit();
}

$id_utilisateur = $_GET['id'];

$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id_utilisateur = :id");
$stmt->execute([':id' => $id_utilisateur]);

if($stmt->rowCount() == 0){
    header("Location: index.php?erreur=Utilisateur introuvable !");
    exit();
}

$user   = $stmt->fetch();
$erreur = "";

if(isset($_POST['btn']) && $_POST['btn'] == "Modifier"){

    $nom       = $_POST['nom'];
    $email     = $_POST['email'];
    $telephone = $_POST['telephone'];
    $adresse   = $_POST['adresse'];
    $role      = $_POST['role'];

    if($nom == "" || $email == "" || $role == ""){
        $erreur = "Veuillez remplir tous les champs obligatoires !";

    }else{

        $stmt = $pdo->prepare("SELECT id_utilisateur FROM utilisateurs
                               WHERE email = :email AND id_utilisateur != :id");
        $stmt->execute([':email' => $email, ':id' => $id_utilisateur]);

        if($stmt->rowCount() != 0){
            $erreur = "Cet email est déjà utilisé !";

        }else{

            $stmt = $pdo->prepare("UPDATE utilisateurs SET
                                   nom       = :nom,
                                   email     = :email,
                                   telephone = :telephone,
                                   adresse   = :adresse,
                                   role      = :role
                                   WHERE id_utilisateur = :id");
            $stmt->execute([
                ':nom'       => $nom,
                ':email'     => $email,
                ':telephone' => $telephone,
                ':adresse'   => $adresse,
                ':role'      => $role,
                ':id'        => $id_utilisateur
            ]);

            // Nouveau mot de passe si renseigné
            if($_POST['mot_de_passe'] != ""){
                $pwd_hash = password_hash($_POST['mot_de_passe'], PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = :pwd WHERE id_utilisateur = :id");
                $stmt->execute([':pwd' => $pwd_hash, ':id' => $id_utilisateur]);
            }

            // Journal
            $stmt_log = $pdo->prepare("INSERT INTO journal_activite (action_ja, details, id_utilisateur)
                                       VALUES (:action, :details, :id)");
            $stmt_log->execute([
                ':action'  => "Modification utilisateur : " . $nom,
                ':details' => "Role: " . $role . " | Email: " . $email,
                ':id'      => $_SESSION['id_utilisateur']
            ]);

            header("Location: index.php?succes=Utilisateur modifié avec succès !");
            exit();
        }
    }

    $user['nom']       = $_POST['nom'];
    $user['email']     = $_POST['email'];
    $user['telephone'] = $_POST['telephone'];
    $user['adresse']   = $_POST['adresse'];
    $user['role']      = $_POST['role'];
}
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Modifier un Utilisateur</h1>
            <p class="page-sous-titre">Modifiez les informations de l'utilisateur</p>
        </div>
        <a href="index.php" class="bouton bouton-secondaire">
            <i class="fa-solid fa-arrow-left"></i> Retour
        </a>
    </div>

    <?php if($erreur != ""): ?>
        <div class="alerte alerte-danger"><?= $erreur ?></div>
    <?php endif; ?>

    <div class="admin-section">
        <form action="edit.php?id=<?= $id_utilisateur ?>" method="POST">

            <h3 class="admin-section-titre">Informations personnelles</h3>
            <div class="form-grille">

                <div class="champ-groupe">
                    <label>Nom complet *</label>
                    <input type="text" name="nom" value="<?= $user['nom'] ?>">
                </div>

                <div class="champ-groupe">
                    <label>Email *</label>
                    <input type="email" name="email" value="<?= $user['email'] ?>">
                </div>

                <div class="champ-groupe">
                    <label>Telephone</label>
                    <input type="text" name="telephone" value="<?= $user['telephone'] ?>">
                </div>

                <div class="champ-groupe">
                    <label>Adresse</label>
                    <input type="text" name="adresse" value="<?= $user['adresse'] ?>">
                </div>

                <div class="champ-groupe">
                    <label>Role *</label>
                    <select name="role">
                        <option value="administrateur" <?= $user['role'] == 'administrateur' ? 'selected' : '' ?>>Administrateur</option>
                        <option value="manager"        <?= $user['role'] == 'manager'        ? 'selected' : '' ?>>Manager</option>
                        <option value="agent"          <?= $user['role'] == 'agent'          ? 'selected' : '' ?>>Agent Immobilier</option>
                        <option value="proprietaire"   <?= $user['role'] == 'proprietaire'   ? 'selected' : '' ?>>Propriétaire</option>
                        <option value="client"         <?= $user['role'] == 'client'         ? 'selected' : '' ?>>Client</option>
                    </select>
                </div>

                <div class="champ-groupe">
                    <label>Nouveau mot de passe</label>
                    <input type="password" name="mot_de_passe"
                           placeholder="Laisser vide pour ne pas changer">
                </div>

            </div>

            <div class="form-boutons">
                <input type="submit" name="btn" value="Modifier"
                       class="bouton bouton-primaire">
                <a href="index.php" class="bouton bouton-secondaire">Annuler</a>
            </div>

        </form>
    </div>

</div>

<?php require_once '../../includes/admin/footer.php'; ?>