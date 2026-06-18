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

$id_bien = $_GET['id'];

// Vérifier que le bien existe
$stmt = $pdo->prepare("SELECT * FROM biens WHERE id_bien = :id");
$stmt->execute([':id' => $id_bien]);

if($stmt->rowCount() == 0){
    header("Location: index.php?erreur=Bien introuvable !");
    exit();
}

$bien = $stmt->fetch();

// Récupérer les photos du bien pour les supprimer
$stmt_photos = $pdo->prepare("SELECT nom_fichier FROM photos_bien WHERE id_bien = :id");
$stmt_photos->execute([':id' => $id_bien]);
$photos = $stmt_photos->fetchAll();

// Supprimer les fichiers photos physiques
foreach($photos as $photo){
    $fichier = '../../assets/images/biens/' . $photo['nom_fichier'];
    if(file_exists($fichier)){
        unlink($fichier);
    }
}

// Supprimer les photos en base (CASCADE le fait automatiquement
// mais on l'a déjà fait physiquement)
$stmt = $pdo->prepare("DELETE FROM photos_bien WHERE id_bien = :id");
$stmt->execute([':id' => $id_bien]);

// Supprimer le bien
$stmt = $pdo->prepare("DELETE FROM biens WHERE id_bien = :id");
$stmt->execute([':id' => $id_bien]);

// Journal d'activité
$stmt_log = $pdo->prepare("INSERT INTO journal_activite (action_ja, details, id_utilisateur) 
                            VALUES (:action, :details, :id)");
$stmt_log->execute([
    ':action'  => "Suppression du bien ID: " . $id_bien,
    ':details' => "Type: " . $bien['type_bien'] . " | Ville: " . $bien['ville'],
    ':id'      => $_SESSION['id_utilisateur']
]);

header("Location: index.php?succes=Bien supprimé avec succès !");
exit();
?>