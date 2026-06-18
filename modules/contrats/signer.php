<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

if($_SESSION['role'] != 'client'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

if(!isset($_GET['id'])){
    header("Location: index.php");
    exit();
}

$id_contrat = $_GET['id'];

// Vérifier que le contrat est validé et appartient au client
$stmt = $pdo->prepare("SELECT * FROM contrats WHERE id_contrat = :id AND id_client = :id_client AND statut = 'valide'");
$stmt->execute([':id' => $id_contrat, ':id_client' => $_SESSION['id_utilisateur']]);

if($stmt->rowCount() == 0){
    header("Location: index.php?erreur=Ce contrat ne peut pas être signé !");
    exit();
}

$contrat = $stmt->fetch();
$date    = date('Y-m-d');

// Signer le contrat
$stmt = $pdo->prepare("UPDATE contrats SET statut = 'signe', date_signature = :date WHERE id_contrat = :id");
$stmt->execute([':date' => $date, ':id' => $id_contrat]);

// Mettre à jour le statut du bien
$nouveau_statut = $contrat['type_contrat'] == 'location' ? 'loue' : 'vendu';
$stmt = $pdo->prepare("UPDATE biens SET statut = :statut WHERE id_bien = :id_bien");
$stmt->execute([':statut' => $nouveau_statut, ':id_bien' => $contrat['id_bien']]);

// Journal
$stmt_log = $pdo->prepare("INSERT INTO journal_activite (action_ja, details, id_utilisateur)
                            VALUES (:action, :details, :id)");
$stmt_log->execute([
    ':action'  => "Signature contrat ID: " . $id_contrat,
    ':details' => "Client ID: " . $_SESSION['id_utilisateur'] . " | Bien statut: " . $nouveau_statut,
    ':id'      => $_SESSION['id_utilisateur']
]);

header("Location: view.php?id=" . $id_contrat . "&succes=Contrat signé avec succès !");
exit();
?>