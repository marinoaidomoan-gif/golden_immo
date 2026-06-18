<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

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

// Vérifier que le client existe
$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id_utilisateur = :id AND role = 'client'");
$stmt->execute([':id' => $id_client]);

if($stmt->rowCount() == 0){
    header("Location: index.php?erreur=Client introuvable !");
    exit();
}

$client = $stmt->fetch();

// Supprimer le client
$stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id_utilisateur = :id");
$stmt->execute([':id' => $id_client]);

// Journal
$stmt_log = $pdo->prepare("INSERT INTO journal_activite (action_ja, details, id_utilisateur)
                            VALUES (:action, :details, :id)");
$stmt_log->execute([
    ':action'  => "Suppression client : " . $client['nom'],
    ':details' => "Email: " . $client['email'],
    ':id'      => $_SESSION['id_utilisateur']
]);

header("Location: index.php?succes=Client supprimé avec succès !");
exit();
?>