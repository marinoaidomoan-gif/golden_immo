<?php
session_start();
$titre    = "Modifier un Client";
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

$id_client = $_GET['id'];

// Récupérer le client
$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id_utilisateur = :id AND role = 'client'");
$stmt->execute([':id' => $id_client]);

if($stmt->rowCount() == 0){
    header("Location: index.php?erreur=Client introuvable !");
    exit();
}

$client = $stmt->fetch();
$erreur = "";

if(isset($_POST['btn']) && $_POST['btn'] == "Modifier"){

    $nom       = $_POST['nom'];
    $email     = $_POST['email'];
    $telephone = $_POST['telephone'];
    $adresse   = $_POST['adresse'];

    if($nom == "" || $email == ""){
        $erreur = "Veuillez remplir tous les champs obligatoires !";

    }else{

        // Vérifier que l'email n'est pas déjà utilisé par un autre
        $stmt = $pdo->prepare("SELECT id_utilisateur FROM utilisateurs WHERE email = :email AND id_utilisateur != :id");
        $stmt->execute([':email' => $email, ':id' => $id_client]);

        if($stmt->rowCount() != 0){
            $erreur = "Cet email est déjà utilisé par un autre compte !";

        }else{

            // Mise à jour sans mot de passe
            $stmt = $pdo->prepare("UPDATE utilisateurs SET
                                    nom       = :nom,
                                    email     = :email,
                                    telephone = :telephone,
                                    adresse   = :adresse
                                    WHERE id_utilisateur = :id");
            $stmt->execute([
                ':nom'       => $nom,
                ':email'     => $email,
                ':telephone' => $telephone,
                ':adresse'   => $adresse,
                ':id'        => $id_client
            ]);

            // Nouveau mot de passe si renseigné
            if($_POST['mot_de_passe'] != ""){
                $pwd_hash = password_hash($_POST['mot_de_passe'], PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = :pwd WHERE id_utilisateur = :id");
                $stmt->execute([':pwd' => $pwd_hash, ':id' => $id_client]);
            }

            // Journal
            $stmt_log = $pdo->prepare("INSERT INTO journal_activite (action_ja, details, id_utilisateur)
                                       VALUES (:action, :details, :id)");
            $stmt_log->execute([
                ':action'  => "Modification client : " . $nom,
                ':details' => "Email: " . $email,
                ':id'      => $_SESSION['id_utilisateur']
            ]);

            header("Location: index.php?succes=Client modifié avec succès !");
            exit();
        }
    }

    // Si erreur → recharger les valeurs postées
    $client['nom']       = $_POST['nom'];
    $client['email']     = $_POST['email'];
    $client['telephone'] = $_POST['telephone'];
    $client['adresse']   = $_POST['adresse'];
}
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Modifier un Client</h1>
            <p class="page-sous-titre">Modifiez les informations du client</p>
        </div>
        <a href="index.php" class="bouton bouton-secondaire">
            <i class="fa-solid fa-arrow-left"></i> Retour
        </a>
    </div>

    <?php if($erreur != ""): ?>
        <div class="alerte alerte-danger"><?= $erreur ?></div>
    <?php endif; ?>

    <div class="admin-section">
        <form action="edit.php?id=<?= $id_client ?>" method="POST">

            <h3 class="admin-section-titre">Informations personnelles</h3>
            <div class="form-grille">

                <div class="champ-groupe">
                    <label>Nom complet *</label>
                    <input type="text" name="nom"
                           value="<?= $client['nom'] ?>">
                </div>

                <div class="champ-groupe">
                    <label>Email *</label>
                    <input type="email" name="email"
                           value="<?= $client['email'] ?>">
                </div>

                <div class="champ-groupe">
                    <label>Telephone</label>
                    <input type="text" name="telephone"
                           value="<?= $client['telephone'] ?>">
                </div>

                <div class="champ-groupe">
                    <label>Adresse</label>
                    <input type="text" name="adresse"
                           value="<?= $client['adresse'] ?>">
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