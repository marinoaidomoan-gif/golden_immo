<?php
session_start();
$titre    = "Gestion des Dossiers";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

// Récupérer les dossiers selon le rôle
if($_SESSION['role'] == 'client'){
    $stmt = $pdo->prepare("SELECT d.*, u.nom as nom_agent FROM dossiers d
                           JOIN utilisateurs u ON d.id_agent = u.id_utilisateur
                           WHERE d.id_client = :id
                           ORDER BY d.date_ouverture DESC");
    $stmt->execute([':id' => $_SESSION['id_utilisateur']]);

}elseif($_SESSION['role'] == 'agent'){
    $stmt = $pdo->prepare("SELECT d.*, u.nom as nom_agent, c.nom as nom_client
                           FROM dossiers d
                           JOIN utilisateurs u ON d.id_agent = u.id_utilisateur
                           JOIN utilisateurs c ON d.id_client = c.id_utilisateur
                           WHERE d.id_agent = :id
                           ORDER BY d.date_ouverture DESC");
    $stmt->execute([':id' => $_SESSION['id_utilisateur']]);

}else{
    $stmt = $pdo->query("SELECT d.*, u.nom as nom_agent, c.nom as nom_client
                         FROM dossiers d
                         JOIN utilisateurs u ON d.id_agent = u.id_utilisateur
                         JOIN utilisateurs c ON d.id_client = c.id_utilisateur
                         ORDER BY d.date_ouverture DESC");
}

$dossiers = $stmt->fetchAll();
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Gestion des Dossiers</h1>
            <p class="page-sous-titre"><?= count($dossiers) ?> dossier(s) enregistré(s)</p>
        </div>
        <?php if($_SESSION['role'] == 'agent' || $_SESSION['role'] == 'administrateur'): ?>
            <a href="create.php" class="bouton bouton-primaire">
                <i class="fa-solid fa-plus"></i> Ouvrir un dossier
            </a>
        <?php endif; ?>
    </div>

    <?php if(isset($_GET['succes'])): ?>
        <div class="alerte alerte-succes"><?= $_GET['succes'] ?></div>
    <?php endif; ?>

    <?php if(isset($_GET['erreur'])): ?>
        <div class="alerte alerte-danger"><?= $_GET['erreur'] ?></div>
    <?php endif; ?>

    <div class="admin-section">
        <h3 class="admin-section-titre">Liste des dossiers</h3>

        <?php if(count($dossiers) > 0): ?>
            <table class="tableau">
                <thead>
                    <tr>
                        <th>Numero</th>
                        <?php if($_SESSION['role'] != 'client'): ?>
                            <th>Client</th>
                        <?php endif; ?>
                        <th>Agent</th>
                        <th>Date ouverture</th>
                        <th>Notes</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($dossiers as $dossier): ?>
                        <?php
                            // Compter les notes
                            $stmt_notes = $pdo->prepare("SELECT COUNT(*) as total FROM notes_dossier WHERE id_dossier = :id");
                            $stmt_notes->execute([':id' => $dossier['id_dossier']]);
                            $nb_notes = $stmt_notes->fetch()['total'];
                        ?>
                        <tr>
                            <td><strong>DOS-<?= str_pad($dossier['id_dossier'], 4, '0', STR_PAD_LEFT) ?></strong></td>
                            <?php if($_SESSION['role'] != 'client'): ?>
                                <td><?= $dossier['nom_client'] ?></td>
                            <?php endif; ?>
                            <td><?= $dossier['nom_agent'] ?></td>
                            <td><?= date('d/m/Y', strtotime($dossier['date_ouverture'])) ?></td>
                            <td>
                                <span class="compteur-badge"><?= $nb_notes ?></span>
                            </td>
                            <td>
                                <a href="view.php?id=<?= $dossier['id_dossier'] ?>"
                                   class="bouton bouton-info"
                                   style="font-size:12px; padding:5px 10px;">
                                    <i class="fa-solid fa-eye"></i> Voir
                                </a>
                                <?php if($_SESSION['role'] == 'agent' || $_SESSION['role'] == 'administrateur'): ?>
                                    <a href="delete.php?id=<?= $dossier['id_dossier'] ?>"
                                       class="bouton bouton-danger"
                                       style="font-size:12px; padding:5px 10px;"
                                       onclick="return confirm('Voulez-vous vraiment supprimer ce dossier ?')">
                                        <i class="fa-solid fa-trash"></i> Supprimer
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php else: ?>
            <div class="alerte alerte-info">
                Aucun dossier enregistré.
                <?php if($_SESSION['role'] == 'agent'): ?>
                    <a href="create.php">Ouvrir le premier dossier</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php require_once '../../includes/admin/footer.php'; ?>