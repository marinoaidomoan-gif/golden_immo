<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';

if(!isset($_GET['id'])){
    header("Location: index.php");
    exit();
}

$id_paiement = $_GET['id'];

$stmt = $pdo->prepare("SELECT p.*,
                        c.type_contrat, c.id_client,
                        b.type_bien, b.ville, b.adresse,
                        cl.nom as nom_client, cl.email as email_client, cl.telephone as tel_client,
                        a.nom as nom_agent
                        FROM paiements p
                        JOIN contrats c ON p.id_contrat = c.id_contrat
                        JOIN biens b ON c.id_bien = b.id_bien
                        JOIN utilisateurs cl ON c.id_client = cl.id_utilisateur
                        JOIN utilisateurs a ON c.id_agent = a.id_utilisateur
                        WHERE p.id_paiement = :id AND p.statut = 'valide'");
$stmt->execute([':id' => $id_paiement]);

if($stmt->rowCount() == 0){
    header("Location: index.php?erreur=Paiement introuvable ou non validé !");
    exit();
}

$paiement = $stmt->fetch();

// Vérifier accès client
if($_SESSION['role'] == 'client' && $paiement['id_client'] != $_SESSION['id_utilisateur']){
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Recu — <?= $paiement['reference'] ?></title>
    <link rel="stylesheet" href="/golden_immo/assets/css/style.css">
    <link rel="stylesheet" href="/golden_immo/assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="recu-body">

<div class="recu-conteneur">

    <!-- Entete recu -->
    <div class="recu-entete">
        <div>
            <div class="recu-logo">Golden Immo</div>
            <div class="recu-slogan">Votre agence immobiliere de confiance</div>
            <div class="recu-adresse">Cotonou, Benin | +229 00 00 00 00</div>
        </div>
        <div class="recu-titre-bloc">
            <div class="recu-titre">RECU DE PAIEMENT</div>
            <div class="recu-reference"><?= $paiement['reference'] ?></div>
            <div class="recu-date">
                Le <?= date('d/m/Y', strtotime($paiement['date_paiement'])) ?>
            </div>
        </div>
    </div>

    <hr class="recu-separateur">

    <!-- Infos client et bien -->
    <div class="recu-grille">
        <div>
            <div class="recu-section-titre">Client</div>
            <div class="recu-info"><?= $paiement['nom_client'] ?></div>
            <div class="recu-info"><?= $paiement['email_client'] ?></div>
            <div class="recu-info"><?= $paiement['tel_client'] ?></div>
        </div>
        <div>
            <div class="recu-section-titre">Bien concerné</div>
            <div class="recu-info"><?= $paiement['type_bien'] ?></div>
            <div class="recu-info"><?= $paiement['adresse'] ?>, <?= $paiement['ville'] ?></div>
            <div class="recu-info">
                <span class="bien-badge <?= $paiement['type_contrat'] == 'location' ? 'badge-location' : 'badge-vente' ?>">
                    <?= ucfirst($paiement['type_contrat']) ?>
                </span>
            </div>
        </div>
    </div>

    <hr class="recu-separateur">

    <!-- Montant -->
    <div class="recu-montant-bloc">
        <div class="recu-montant-label">Montant recu</div>
        <div class="recu-montant">
            <?= number_format($paiement['montant'], 0, ',', ' ') ?> FCFA
        </div>
        <div class="recu-mode">
            Mode de paiement : <?= ucfirst($paiement['mode_paiement']) ?>
        </div>
    </div>

    <hr class="recu-separateur">

    <!-- Signature -->
    <div class="recu-signature">
        <div>
            <div class="recu-section-titre">Agent</div>
            <div class="recu-info"><?= $paiement['nom_agent'] ?></div>
            <div class="recu-signature-ligne">Signature</div>
        </div>
        <div class="recu-cachet">
            <div>CACHET</div>
            <div>Golden Immo</div>
        </div>
    </div>

    <!-- Bouton imprimer -->
    <div class="recu-actions">
        <button onclick="window.print()" class="bouton bouton-primaire">
            <i class="fa-solid fa-print"></i> Imprimer
        </button>
        <a href="index.php" class="bouton bouton-secondaire">
            <i class="fa-solid fa-arrow-left"></i> Retour
        </a>
    </div>

</div>

</body>
</html>