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

$id_visite = $_GET['id'];

$stmt = $pdo->prepare("SELECT * FROM visites WHERE id_visite = :id");
$stmt->execute([':id' => $id_visite]);

if($stmt->rowCount() == 0){
    header("Location: index.php?erreur=Visite introuvable !");
    exit();
}

// Confirmer la visite
$stmt = $pdo->prepare("UPDATE visites SET statut = 'confirmee' WHERE id_visite = :id");
$stmt->execute([':id' => $id_visite]);

// Journal
$stmt_log = $pdo->prepare("INSERT INTO journal_activite (action_ja, details, id_utilisateur)
                            VALUES (:action, :details, :id)");
$stmt_log->execute([
    ':action'  => "Confirmation visite ID: " . $id_visite,
    ':details' => "Agent ID: " . $_SESSION['id_utilisateur'],
    ':id'      => $_SESSION['id_utilisateur']
]);

header("Location: index.php?succes=Visite confirmée avec succès !");
exit();
?>