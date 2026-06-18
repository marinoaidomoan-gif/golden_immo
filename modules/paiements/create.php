<?php
session_start();
$titre    = "Enregistrer un Paiement";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

if($_SESSION['role'] != 'agent' && $_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

// Récupérer les contrats validés
$stmt_contrats = $pdo->query("SELECT c.id_contrat, c.type_contrat,
                               cl.nom as nom_client, b.type_bien, b.ville
                               FROM contrats c
                               JOIN utilisateurs cl ON c.id_client = cl.id_utilisateur
                               JOIN biens b ON c.id_bien = b.id_bien
                               WHERE c.statut = 'signe'
                               ORDER BY cl.nom");
$contrats = $stmt_contrats->fetchAll();

$id_contrat = isset($_GET['id_contrat']) ? $_GET['id_contrat'] : "";
$erreur     = "";

if(isset($_POST['btn']) && $_POST['btn'] == "Enregistrer"){

    $id_contrat   = $_POST['id_contrat'];
    $montant      = $_POST['montant'];
    $mode         = $_POST['mode_paiement'];
    $date         = $_POST['date_paiement'];
    $reference    = 'PAY-' . strtoupper(uniqid());

    if($id_contrat == "" || $montant == "" || $mode == "" || $date == ""){
        $erreur = "Veuillez remplir tous les champs obligatoires !";

    }else{

        $stmt = $pdo->prepare("INSERT INTO paiements (montant, date_paiement, mode_paiement, reference, statut, id_contrat)
                               VALUES (:montant, :date, :mode, :reference, 'en_attente', :id_contrat)");
        $stmt->execute([
            ':montant'     => $montant,
            ':date'        => $date,
            ':mode'        => $mode,
            ':reference'   => $reference,
            ':id_contrat'  => $id_contrat
        ]);

        $id_paiement = $pdo->lastInsertId();

        // Créer une transaction
        $stmt_contrat = $pdo->prepare("SELECT c.*, b.id_bien FROM contrats c JOIN biens b ON c.id_bien = b.id_bien WHERE c.id_contrat = :id");
        $stmt_contrat->execute([':id' => $id_contrat]);
        $contrat = $stmt_contrat->fetch();

        $stmt_trans = $pdo->prepare("INSERT INTO transactions (montant, date_transaction, type_transaction, id_bien, id_paiement)
                                     VALUES (:montant, :date, :type, :id_bien, :id_paiement)");
        $stmt_trans->execute([
            ':montant'     => $montant,
            ':date'        => $date,
            ':type'        => $contrat['type_contrat'] == 'location' ? 'loyer' : 'achat',
            ':id_bien'     => $contrat['id_bien'],
            ':id_paiement' => $id_paiement
        ]);

        // Journal
        $stmt_log = $pdo->prepare("INSERT INTO journal_activite (action_ja, details, id_utilisateur)
                                   VALUES (:action, :details, :id)");
        $stmt_log->execute([
            ':action'  => "Enregistrement paiement : " . $reference,
            ':details' => "Montant: " . $montant . " FCFA | Contrat ID: " . $id_contrat,
            ':id'      => $_SESSION['id_utilisateur']
        ]);

        header("Location: index.php?succes=Paiement enregistré avec succès !");
        exit();
    }
}
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Enregistrer un Paiement</h1>
            <p class="page-sous-titre">Saisissez les informations du paiement</p>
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

            <h3 class="admin-section-titre">Informations du paiement</h3>
            <div class="form-grille">

                <div class="champ-groupe">
                    <label>Contrat *</label>
                    <select name="id_contrat">
                        <option value="">-- Choisir un contrat --</option>
                        <?php foreach($contrats as $contrat): ?>
                            <option value="<?= $contrat['id_contrat'] ?>"
                                <?= $id_contrat == $contrat['id_contrat'] ? 'selected' : '' ?>>
                                CON-<?= str_pad($contrat['id_contrat'], 4, '0', STR_PAD_LEFT) ?>
                                — <?= $contrat['nom_client'] ?>
                                — <?= $contrat['type_bien'] ?> <?= $contrat['ville'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="champ-groupe">
                    <label>Montant (FCFA) *</label>
                    <input type="number" name="montant" placeholder="Ex: 150000">
                </div>

                <div class="champ-groupe">
                    <label>Mode de paiement *</label>
                    <select name="mode_paiement">
                        <option value="">-- Choisir --</option>
                        <option value="especes">Especes</option>
                        <option value="virement">Virement bancaire</option>
                        <option value="cheque">Cheque</option>
                        <option value="mobile_money">Mobile Money</option>
                    </select>
                </div>

                <div class="champ-groupe">
                    <label>Date du paiement *</label>
                    <input type="date" name="date_paiement" value="<?= date('Y-m-d') ?>">
                </div>

            </div>

            <div class="form-boutons">
                <input type="submit" name="btn" value="Enregistrer"
                       class="bouton bouton-primaire">
                <a href="index.php" class="bouton bouton-secondaire">Annuler</a>
            </div>

        </form>
    </div>

</div>

<?php require_once '../../includes/admin/footer.php'; ?>