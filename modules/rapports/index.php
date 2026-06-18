<?php
session_start();
$titre    = "Rapports";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

if($_SESSION['role'] != 'manager' && $_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

$stmt    = $pdo->query("SELECT r.*, u.nom as nom_manager FROM rapports r
                         JOIN utilisateurs u ON r.id_manager = u.id_utilisateur
                         ORDER BY r.date_generation DESC");
$rapports = $stmt->fetchAll();
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Rapports</h1>
            <p class="page-sous-titre"><?= count($rapports) ?> rapport(s) généré(s)</p>
        </div>
        <a href="financier.php" class="bouton bouton-primaire">
            <i class="fa-solid fa-plus"></i> Générer un rapport
        </a>
    </div>

    <?php if(isset($_GET['succes'])): ?>
        <div class="alerte alerte-succes"><?= $_GET['succes'] ?></div>
    <?php endif; ?>

    <div class="admin-section">
        <h3 class="admin-section-titre">Liste des rapports</h3>

        <?php if(count($rapports) > 0): ?>
            <table class="tableau">
                <thead>
                    <tr>
                        <th>Numero</th>
                        <th>Periode</th>
                        <th>Genere par</th>
                        <th>Date generation</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($rapports as $rapport): ?>
                        <tr>
                            <td>
                                <strong>RAP-<?= str_pad($rapport['id_rapport'], 4, '0', STR_PAD_LEFT) ?></strong>
                            </td>
                            <td><?= $rapport['periode'] ?></td>
                            <td><?= $rapport['nom_manager'] ?></td>
                            <td><?= date('d/m/Y', strtotime($rapport['date_generation'])) ?></td>
                            <td class="actions-cellule">
                                <a href="view.php?id=<?= $rapport['id_rapport'] ?>"
                                   class="bouton bouton-info bouton-sm">
                                    <i class="fa-solid fa-eye"></i> Voir
                                </a>
                                <a href="export.php?id=<?= $rapport['id_rapport'] ?>"
                                   class="bouton bouton-secondaire bouton-sm">
                                    <i class="fa-solid fa-file-pdf"></i> Exporter
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php else: ?>
            <div class="alerte alerte-info">
                Aucun rapport généré.
                <a href="financier.php">Générer le premier rapport</a>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php require_once '../../includes/admin/footer.php'; ?>