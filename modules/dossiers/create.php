<?php
session_start();
$titre    = "Ouvrir un Dossier";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

// Vérifier le rôle
if($_SESSION['role'] != 'agent' && $_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

// Récupérer la liste des clients
$stmt_clients = $pdo->query("SELECT id_utilisateur, nom FROM utilisateurs WHERE role = 'client' ORDER BY nom");
$clients      = $stmt_clients->fetchAll();

$id_client = isset($_GET['id_client']) ? $_GET['id_client'] : "";
$erreur    = "";

if(isset($_POST['btn']) && $_POST['btn'] == "Ouvrir"){

    $id_client = $_POST['id_client'];

    if($id_client == ""){
        $erreur = "Veuillez sélectionner un client !";

    }else{

        // Vérifier qu'un dossier n'existe pas déjà pour ce client
        $stmt = $pdo->prepare("SELECT id_dossier FROM dossiers WHERE id_client = :id");
        $stmt->execute([':id' => $id_client]);

        if($stmt->rowCount() != 0){
            $erreur = "Ce client a déjà un dossier ouvert !";

        }else{

            $date = date('Y-m-d');

            $stmt = $pdo->prepare("INSERT INTO dossiers (date_ouverture, id_client, id_agent)
                                   VALUES (:date, :id_client, :id_agent)");
            $stmt->execute([
                ':date'      => $date,
                ':id_client' => $id_client,
                ':id_agent'  => $_SESSION['id_utilisateur']
            ]);

            $id_dossier = $pdo->lastInsertId();

            // Journal
            $stmt_log = $pdo->prepare("INSERT INTO journal_activite (action_ja, details, id_utilisateur)
                                       VALUES (:action, :details, :id)");
            $stmt_log->execute([
                ':action'  => "Ouverture dossier client ID: " . $id_client,
                ':details' => "Dossier ID: " . $id_dossier,
                ':id'      => $_SESSION['id_utilisateur']
            ]);

            header("Location: view.php?id=" . $id_dossier . "&succes=Dossier ouvert avec succès !");
            exit();
        }
    }
}
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Ouvrir un Dossier</h1>
            <p class="page-sous-titre">Créer un nouveau dossier client</p>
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

            <h3 class="admin-section-titre">Informations du dossier</h3>
            <div class="form-grille">

                <div class="champ-groupe">
                    <label>Client *</label>
                    <select name="id_client">
                        <option value="">-- Choisir un client --</option>
                        <?php foreach($clients as $client): ?>
                            <option value="<?= $client['id_utilisateur'] ?>"
                                <?= $id_client == $client['id_utilisateur'] ? 'selected' : '' ?>>
                                <?= $client['nom'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="champ-groupe">
                    <label>Agent responsable</label>
                    <input type="text" value="<?= $_SESSION['nom'] ?>" disabled>
                </div>

            </div>

            <div class="form-boutons">
                <input type="submit" name="btn" value="Ouvrir"
                       class="bouton bouton-primaire">
                <a href="index.php" class="bouton bouton-secondaire">Annuler</a>
            </div>

        </form>
    </div>

</div>

<?php require_once '../../includes/admin/footer.php'; ?>