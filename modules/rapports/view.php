<?php
session_start();
$titre    = "Detail Rapport";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

if($_SESSION['role'] != 'manager' && $_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

if(!isset($_GET['id'])){
    header("Location: index.php");
    exit();
}

$id_rapport = $_GET['id'];

$stmt = $pdo->prepare("SELECT r.*, u.nom as nom_manager FROM rapports r
                        JOIN utilisateurs u ON r.id_manager = u.id_utilisateur
                        WHERE r.id_rapport = :id");
$stmt->execute([':id' => $id_rapport]);

if($stmt->rowCount() == 0){
    header("Location: index.php?erreur=Rapport introuvable !");
    exit();
}

$rapport = $stmt->fetch();
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">
                Rapport RAP-<?= str_pad($rapport['id_rapport'], 4, '0', STR_PAD_LEFT) ?>
            </h1>
            <p class="page-sous-titre">Période : <?= $rapport['periode'] ?></p>
        </div>
        <div class="entete-actions">
            <button onclick="window.print()" class="bouton bouton-primaire">
                <i class="fa-solid fa-print"></i> Imprimer
            </button>
            <a href="index.php" class="bouton bouton-secondaire">
                <i class="fa-solid fa-arrow-left"></i> Retour
            </a>
        </div>
    </div>

    <!-- Rapport imprimable -->
    <div class="rapport-document" id="rapport-imprimer">

        <!-- En-tête rapport -->
        <div class="rapport-entete">
            <div>
                <div class="rapport-logo">Golden Immo</div>
                <div class="rapport-slogan">Votre agence immobilière de confiance</div>
                <div class="rapport-adresse">Cotonou, Bénin | +229 00 00 00 00</div>
            </div>
            <div class="rapport-titre-bloc">
                <div class="rapport-titre">RAPPORT FINANCIER</div>
                <div class="rapport-reference">
                    RAP-<?= str_pad($rapport['id_rapport'], 4, '0', STR_PAD_LEFT) ?>
                </div>
                <div class="rapport-date">
                    Généré le <?= date('d/m/Y', strtotime($rapport['date_generation'])) ?>
                </div>
            </div>
        </div>

        <hr class="rapport-separateur">

        <!-- Période et manager -->
        <div class="rapport-meta">
            <div class="rapport-meta-item">
                <div class="rapport-meta-label">Période</div>
                <div class="rapport-meta-valeur"><?= $rapport['periode'] ?></div>
            </div>
            <div class="rapport-meta-item">
                <div class="rapport-meta-label">Généré par</div>
                <div class="rapport-meta-valeur"><?= $rapport['nom_manager'] ?></div>
            </div>
            <div class="rapport-meta-item">
                <div class="rapport-meta-label">Date</div>
                <div class="rapport-meta-valeur">
                    <?= date('d/m/Y', strtotime($rapport['date_generation'])) ?>
                </div>
            </div>
        </div>

        <hr class="rapport-separateur">

        <!-- Contenu rapport -->
        <div class="rapport-contenu-bloc">
            <div class="rapport-contenu-titre">
                <i class="fa-solid fa-chart-bar"></i> Contenu du rapport
            </div>
            <div class="rapport-contenu-texte">
                <?= nl2br($rapport['contenu']) ?>
            </div>
        </div>

        <hr class="rapport-separateur">

        <!-- Signature -->
        <div class="rapport-signature">
            <div>
                <div class="rapport-meta-label">Responsable</div>
                <div class="rapport-meta-valeur"><?= $rapport['nom_manager'] ?></div>
                <div class="rapport-signature-ligne">Signature</div>
            </div>
            <div class="rapport-cachet">
                <div>CACHET</div>
                <div>Golden Immo</div>
            </div>
        </div>

    </div>

</div>

<?php require_once '../../includes/admin/footer.php'; ?>