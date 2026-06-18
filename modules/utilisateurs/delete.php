<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

if($_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

if(!isset($_GET['id'])){
    header("Location: index.php");
    exit();
}

$id_utilisateur = $_GET['id'];

// Empêcher de supprimer son propre compte
if($id_utilisateur == $_SESSION['id_utilisateur']){
    header("Location: index.php?erreur=Vous ne pouvez pas supprimer votre propre compte !");
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id_utilisateur = :id");
$stmt->execute([':id' => $id_utilisateur]);

if($stmt->rowCount() == 0){
    header("Location: index.php?erreur=Utilisateur introuvable !");
    exit();
}

$user = $stmt->fetch();

$stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id_utilisateur = :id");
$stmt->execute([':id' => $id_utilisateur]);

// Journal
$stmt_log = $pdo->prepare("INSERT INTO journal_activite (action_ja, details, id_utilisateur)
                            VALUES (:action, :details, :id)");
$stmt_log->execute([
    ':action'  => "Suppression utilisateur : " . $user['nom'],
    ':details' => "Role: " . $user['role'] . " | Email: " . $user['email'],
    ':id'      => $_SESSION['id_utilisateur']
]);

header("Location: index.php?succes=Utilisateur supprimé avec succès !");
exit();
?>