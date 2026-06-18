<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

if($_SESSION['role'] != 'agent' && $_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

if(!isset($_GET['id']) || !isset($_GET['id_dossier'])){
    header("Location: index.php");
    exit();
}

$id_note    = $_GET['id'];
$id_dossier = $_GET['id_dossier'];

$stmt = $pdo->prepare("DELETE FROM notes_dossier WHERE id_note = :id");
$stmt->execute([':id' => $id_note]);

header("Location: view.php?id=" . $id_dossier . "&succes=Note supprimée !");
exit();
?>