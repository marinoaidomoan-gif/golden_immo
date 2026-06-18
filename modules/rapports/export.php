<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

if($_SESSION['role'] != 'manager' && $_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

// Export depuis un rapport sauvegardé
if(isset($_GET['id'])){

    $id_rapport = $_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM rapports WHERE id_rapport = :id");
    $stmt->execute([':id' => $id_rapport]);

    if($stmt->rowCount() == 0){
        header("Location: index.php?erreur=Rapport introuvable !");
        exit();
    }

    $rapport = $stmt->fetch();
    $periode = $rapport['periode'];
    $contenu = $rapport['contenu'];

// Export depuis le rapport financier en cours
}elseif(isset($_GET['mois']) && isset($_GET['annee'])){

    $mois    = $_GET['mois'];
    $annee   = $_GET['annee'];
    $periode = date('F Y', mktime(0, 0, 0, $mois, 1, $annee));

    $stmt = $pdo->prepare("SELECT SUM(montant) as total FROM paiements
                           WHERE statut = 'valide'
                           AND MONTH(date_paiement) = :mois
                           AND YEAR(date_paiement) = :annee");
    $stmt->execute([':mois' => $mois, ':annee' => $annee]);
    $total = $stmt->fetch()['total'] ?? 0;

    $contenu  = "RAPPORT FINANCIER — " . strtoupper($periode) . "\n\n";
    $contenu .= "Généré le : " . date('d/m/Y') . "\n";
    $contenu .= "Par : " . $_SESSION['nom'] . "\n\n";
    $contenu .= "Total encaissé : " . number_format($total, 0, ',', ' ') . " FCFA\n";

}else{
    header("Location: index.php");
    exit();
}

// Télécharger comme fichier texte
$nom_fichier = 'rapport_' . str_replace(' ', '_', $periode) . '_' . date('Ymd') . '.txt';

header('Content-Type: text/plain; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nom_fichier . '"');
echo $contenu;
exit();
?>