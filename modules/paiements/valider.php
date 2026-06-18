<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

if($_SESSION['role'] != 'agent' && $_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

if(!isset($_GET['id'])){
    header("Location: index.php");
    exit();
}

$id_paiement = $_GET['id'];

$stmt = $pdo->prepare("SELECT * FROM paiements WHERE id_paiement = :id");
$stmt->execute([':id' => $id_paiement]);

if($stmt->rowCount() == 0){
    header("Location: index.php?erreur=Paiement introuvable !");
    exit();
}

$stmt = $pdo->prepare("UPDATE paiements SET statut = 'valide' WHERE id_paiement = :id");
$stmt->execute([':id' => $id_paiement]);

// Journal
$stmt_log = $pdo->prepare("INSERT INTO journal_activite (action_ja, details, id_utilisateur)
                            VALUES (:action, :details, :id)");
$stmt_log->execute([
    ':action'  => "Validation paiement ID: " . $id_paiement,
    ':details' => "Agent ID: " . $_SESSION['id_utilisateur'],
    ':id'      => $_SESSION['id_utilisateur']
]);

header("Location: index.php?succes=Paiement validé avec succès !");
exit();
?>