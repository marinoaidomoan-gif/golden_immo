<?php
session_start();
$titre    = "Gestion des Utilisateurs";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

if($_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

$stmt         = $pdo->query("SELECT * FROM utilisateurs ORDER BY role, nom");
$utilisateurs = $stmt->fetchAll();
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Gestion des Utilisateurs</h1>
            <p class="page-sous-titre"><?= count($utilisateurs) ?> utilisateur(s) enregistré(s)</p>
        </div>
        <a href="create.php" class="bouton bouton-primaire">
            <i class="fa-solid fa-plus"></i> Ajouter un utilisateur
        </a>
    </div>

    <?php if(isset($_GET['succes'])): ?>
        <div class="alerte alerte-succes"><?= $_GET['succes'] ?></div>
    <?php endif; ?>

    <?php if(isset($_GET['erreur'])): ?>
        <div class="alerte alerte-danger"><?= $_GET['erreur'] ?></div>
    <?php endif; ?>

    <!-- Stats par role -->
    <div class="stats-grille">
        <?php
            $roles = [
                'administrateur' => ['label' => 'Admins',        'classe' => 'danger'],
                'manager'        => ['label' => 'Managers',      'classe' => 'warning'],
                'agent'          => ['label' => 'Agents',        'classe' => 'primaire'],
                'proprietaire'   => ['label' => 'Proprietaires', 'classe' => 'info'],
                'client'         => ['label' => 'Clients',       'classe' => 'succes'],
            ];
            foreach($roles as $role => $info):
                $s = $pdo->prepare("SELECT COUNT(*) as total FROM utilisateurs WHERE role = :role");
                $s->execute([':role' => $role]);
                $t = $s->fetch();
        ?>
            <div class="stat-card <?= $info['classe'] ?>">
                <div class="stat-card-icone">
                    <i class="fa-solid fa-user"></i>
                </div>
                <div class="stat-card-info">
                    <div class="stat-card-nombre"><?= $t['total'] ?></div>
                    <div class="stat-card-label"><?= $info['label'] ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="admin-section">
        <h3 class="admin-section-titre">Liste des utilisateurs</h3>

        <?php if(count($utilisateurs) > 0): ?>
            <table class="tableau">
                <thead>
                    <tr>
                        <th>Utilisateur</th>
                        <th>Email</th>
                        <th>Telephone</th>
                        <th>Role</th>
                        <th>Date inscription</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($utilisateurs as $user): ?>
                        <tr>
                            <td>
                                <div class="journal-utilisateur">
                                    <div class="sidebar-avatar"
                                         style="width:35px; height:35px; font-size:14px;">
                                        <?= strtoupper(substr($user['nom'], 0, 1)) ?>
                                    </div>
                                    <strong><?= $user['nom'] ?></strong>
                                </div>
                            </td>
                            <td><?= $user['email'] ?></td>
                            <td><?= $user['telephone'] ? $user['telephone'] : 'N/A' ?></td>
                            <td>
                                <span class="role-badge role-<?= $user['role'] ?>">
                                    <?= ucfirst($user['role']) ?>
                                </span>
                            </td>
                            <td><?= date('d/m/Y', strtotime($user['date_inscription'])) ?></td>
                            <td class="actions-cellule">
                                <a href="edit.php?id=<?= $user['id_utilisateur'] ?>"
                                   class="bouton bouton-primaire bouton-sm">
                                    <i class="fa-solid fa-pen"></i> Modifier
                                </a>
                                <?php if($user['id_utilisateur'] != $_SESSION['id_utilisateur']): ?>
                                    <a href="delete.php?id=<?= $user['id_utilisateur'] ?>"
                                       class="bouton bouton-danger bouton-sm"
                                       onclick="return confirm('Supprimer cet utilisateur ?')">
                                        <i class="fa-solid fa-trash"></i> Supprimer
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php else: ?>
            <div class="alerte alerte-info">Aucun utilisateur enregistré.</div>
        <?php endif; ?>

    </div>
</div>

<?php require_once '../../includes/admin/footer.php'; ?>