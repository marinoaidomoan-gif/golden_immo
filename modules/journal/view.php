<?php
session_start();
$titre    = "Detail Action";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

if($_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

if(!isset($_GET['id'])){
    header("Location: index.php");
    exit();
}

$id_log = $_GET['id'];

$stmt = $pdo->prepare("SELECT j.*, u.nom as nom_utilisateur, u.email, u.role
                        FROM journal_activite j
                        JOIN utilisateurs u ON j.id_utilisateur = u.id_utilisateur
                        WHERE j.id_log = :id");
$stmt->execute([':id' => $id_log]);

if($stmt->rowCount() == 0){
    header("Location: index.php?erreur=Action introuvable !");
    exit();
}

$log = $stmt->fetch();
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Detail de l'Action</h1>
            <p class="page-sous-titre">
                <?= date('d/m/Y H:i:s', strtotime($log['date_heure'])) ?>
            </p>
        </div>
        <a href="index.php" class="bouton bouton-secondaire">
            <i class="fa-solid fa-arrow-left"></i> Retour
        </a>
    </div>

    <div class="vue-grille">

        <div class="admin-section">
            <h3 class="admin-section-titre">
                <i class="fa-solid fa-circle-info"></i> Informations
            </h3>
            <div class="info-liste">
                <div class="info-item">
                    <div class="info-label">Action</div>
                    <div class="info-valeur"><?= $log['action_ja'] ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Details</div>
                    <div class="info-valeur"><?= $log['details'] ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Date et Heure</div>
                    <div class="info-valeur">
                        <?= date('d/m/Y H:i:s', strtotime($log['date_heure'])) ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="admin-section">
            <h3 class="admin-section-titre">
                <i class="fa-solid fa-user"></i> Utilisateur
            </h3>
            <div class="client-avatar-bloc">
                <div class="client-avatar">
                    <?= strtoupper(substr($log['nom_utilisateur'], 0, 1)) ?>
                </div>
                <div>
                    <div class="client-nom"><?= $log['nom_utilisateur'] ?></div>
                    <div class="client-role"><?= ucfirst($log['role']) ?></div>
                </div>
            </div>
            <div class="info-liste">
                <div class="info-item">
                    <div class="info-label">Email</div>
                    <div class="info-valeur"><?= $log['email'] ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Role</div>
                    <div class="info-valeur">
                        <span class="role-badge role-<?= $log['role'] ?>">
                            <?= ucfirst($log['role']) ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<?php require_once '../../includes/admin/footer.php'; ?>