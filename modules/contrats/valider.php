<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

if($_SESSION['role'] != 'manager' && $_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

if(!isset($_GET['id'])){
    header("Location: index.php");
    exit();
}

$id_contrat = $_GET['id'];

$stmt = $pdo->prepare("SELECT * FROM contrats WHERE id_contrat = :id AND statut = 'brouillon'");
$stmt->execute([':id' => $id_contrat]);

if($stmt->rowCount() == 0){
    header("Location: index.php?erreur=Ce contrat ne peut pas être validé !");
    exit();
}

// Valider le contrat → en attente de signature client
$stmt = $pdo->prepare("UPDATE contrats SET statut = 'valide' WHERE id_contrat = :id");
$stmt->execute([':id' => $id_contrat]);

// Journal
$stmt_log = $pdo->prepare("INSERT INTO journal_activite (action_ja, details, id_utilisateur)
                            VALUES (:action, :details, :id)");
$stmt_log->execute([
    ':action'  => "Validation contrat ID: " . $id_contrat,
    ':details' => "Manager ID: " . $_SESSION['id_utilisateur'],
    ':id'      => $_SESSION['id_utilisateur']
]);

header("Location: view.php?id=" . $id_contrat . "&succes=Contrat validé ! Le client peut maintenant le signer.");
exit();
?>