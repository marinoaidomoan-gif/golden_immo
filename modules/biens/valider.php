<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

// Réservé aux agents et admins
if($_SESSION['role'] != 'agent' && $_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

if(!isset($_GET['id'])){
    header("Location: index.php");
    exit();
}

$id_bien = $_GET['id'];

$stmt = $pdo->prepare("SELECT * FROM biens WHERE id_bien = :id AND statut = 'en_attente'");
$stmt->execute([':id' => $id_bien]);

if($stmt->rowCount() == 0){
    header("Location: index.php?erreur=Ce bien ne peut pas être validé !");
    exit();
}

$bien = $stmt->fetch();

// Valider le bien → disponible + assigner l'agent
$stmt = $pdo->prepare("UPDATE biens SET statut = 'disponible', id_agent = :id_agent WHERE id_bien = :id");
$stmt->execute([':id_agent' => $_SESSION['id_utilisateur'], ':id' => $id_bien]);

// Journal
$stmt_log = $pdo->prepare("INSERT INTO journal_activite (action_ja, details, id_utilisateur)
                            VALUES (:action, :details, :id)");
$stmt_log->execute([
    ':action'  => "Validation bien ID: " . $id_bien,
    ':details' => "Type: " . $bien['type_bien'] . " | Ville: " . $bien['ville'] . " | Agent ID: " . $_SESSION['id_utilisateur'],
    ':id'      => $_SESSION['id_utilisateur']
]);

header("Location: index.php?succes=Bien validé et publié avec succès !");
exit();
?>