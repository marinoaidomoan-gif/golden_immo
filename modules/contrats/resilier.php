<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

if($_SESSION['role'] != 'agent' && $_SESSION['role'] != 'manager' && $_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

if(!isset($_GET['id'])){
    header("Location: index.php");
    exit();
}

$id_contrat = $_GET['id'];

$stmt = $pdo->prepare("SELECT * FROM contrats WHERE id_contrat = :id");
$stmt->execute([':id' => $id_contrat]);

if($stmt->rowCount() == 0){
    header("Location: index.php?erreur=Contrat introuvable !");
    exit();
}

$contrat = $stmt->fetch();

// Résilier le contrat
$stmt = $pdo->prepare("UPDATE contrats SET statut = 'resilie' WHERE id_contrat = :id AND statut = 'signe'");
$stmt->execute([':id' => $id_contrat]);

// Remettre le bien disponible
$stmt = $pdo->prepare("UPDATE biens SET statut = 'disponible' WHERE id_bien = :id_bien");
$stmt->execute([':id_bien' => $contrat['id_bien']]);

// Journal
$stmt_log = $pdo->prepare("INSERT INTO journal_activite (action_ja, details, id_utilisateur)
                            VALUES (:action, :details, :id)");
$stmt_log->execute([
    ':action'  => "Résiliation contrat ID: " . $id_contrat,
    ':details' => "Bien ID: " . $contrat['id_bien'] . " remis disponible",
    ':id'      => $_SESSION['id_utilisateur']
]);

header("Location: index.php?succes=Contrat résilié avec succès !");
exit();
?>