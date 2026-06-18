<?php
session_start();
$titre    = "Gestion des Clients";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

// Vérifier le rôle
if($_SESSION['role'] != 'agent' && $_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

// Récupérer tous les clients
$stmt    = $pdo->query("SELECT * FROM utilisateurs WHERE role = 'client' ORDER BY date_inscription DESC");
$clients = $stmt->fetchAll();
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Gestion des Clients</h1>
            <p class="page-sous-titre"><?= count($clients) ?> client(s) enregistré(s)</p>
        </div>
        <a href="create.php" class="bouton bouton-primaire">
            <i class="fa-solid fa-plus"></i> Ajouter un client
        </a>
    </div>

    <?php if(isset($_GET['succes'])): ?>
        <div class="alerte alerte-succes"><?= $_GET['succes'] ?></div>
    <?php endif; ?>

    <?php if(isset($_GET['erreur'])): ?>
        <div class="alerte alerte-danger"><?= $_GET['erreur'] ?></div>
    <?php endif; ?>

    <div class="admin-section">
        <h3 class="admin-section-titre">Liste des clients</h3>

        <?php if(count($clients) > 0): ?>
            <table class="tableau">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Telephone</th>
                        <th>Adresse</th>
                        <th>Date inscription</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($clients as $client): ?>
                        <tr>
                            <td>
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <div class="sidebar-avatar" style="width:35px; height:35px; font-size:14px;">
                                        <?= strtoupper(substr($client['nom'], 0, 1)) ?>
                                    </div>
                                    <strong><?= $client['nom'] ?></strong>
                                </div>
                            </td>
                            <td><?= $client['email'] ?></td>
                            <td><?= $client['telephone'] ?></td>
                            <td><?= $client['adresse'] ?></td>
                            <td><?= date('d/m/Y', strtotime($client['date_inscription'])) ?></td>
                            <td style="white-space:nowrap;">
                                <a href="view.php?id=<?= $client['id_utilisateur'] ?>"
                                   class="bouton bouton-info"
                                   style="font-size:12px; padding:5px 10px;">
                                    <i class="fa-solid fa-eye"></i> Voir
                                </a>
                                <a href="edit.php?id=<?= $client['id_utilisateur'] ?>"
                                   class="bouton bouton-primaire"
                                   style="font-size:12px; padding:5px 10px;">
                                    <i class="fa-solid fa-pen"></i> Modifier
                                </a>
                                <a href="delete.php?id=<?= $client['id_utilisateur'] ?>"
                                   class="bouton bouton-danger"
                                   style="font-size:12px; padding:5px 10px;"
                                   onclick="return confirm('Voulez-vous vraiment supprimer ce client ?')">
                                    <i class="fa-solid fa-trash"></i> Supprimer
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php else: ?>
            <div class="alerte alerte-info">
                Aucun client enregistré.
                <a href="create.php">Ajouter le premier client</a>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php require_once '../../includes/admin/footer.php'; ?>