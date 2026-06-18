<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

// Vérifier le rôle
if($_SESSION['role'] != 'agent' && $_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

if(!isset($_GET['id'])){
    header("Location: index.php");
    exit();
}

$id_dossier = $_GET['id'];

$stmt = $pdo->prepare("SELECT * FROM dossiers WHERE id_dossier = :id");
$stmt->execute([':id' => $id_dossier]);

if($stmt->rowCount() == 0){
    header("Location: index.php?erreur=Dossier introuvable !");
    exit();
}

$dossier = $stmt->fetch();

// Supprimer les notes (CASCADE le fait mais on log avant)
$stmt = $pdo->prepare("DELETE FROM notes_dossier WHERE id_dossier = :id");
$stmt->execute([':id' => $id_dossier]);

// Supprimer le dossier
$stmt = $pdo->prepare("DELETE FROM dossiers WHERE id_dossier = :id");
$stmt->execute([':id' => $id_dossier]);

// Journal
$stmt_log = $pdo->prepare("INSERT INTO journal_activite (action_ja, details, id_utilisateur)
                            VALUES (:action, :details, :id)");
$stmt_log->execute([
    ':action'  => "Suppression dossier ID: " . $id_dossier,
    ':details' => "Client ID: " . $dossier['id_client'],
    ':id'      => $_SESSION['id_utilisateur']
]);

header("Location: index.php?succes=Dossier supprimé avec succès !");
exit();
?>