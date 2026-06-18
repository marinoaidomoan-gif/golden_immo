<?php
session_start();
$titre    = "Journal d'Activite";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

if($_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

// Recuperer les filtres
$recherche   = isset($_GET['recherche'])  ? $_GET['recherche']  : '';
$filtre_role = isset($_GET['role'])       ? $_GET['role']       : '';
$filtre_date = isset($_GET['date'])       ? $_GET['date']       : '';

// Construction de la requete selon les filtres
$sql    = "SELECT j.*, u.nom as nom_utilisateur, u.role
           FROM journal_activite j
           JOIN utilisateurs u ON j.id_utilisateur = u.id_utilisateur
           WHERE 1=1";
$params = [];

if($recherche != ''){
    $sql .= " AND (j.action_ja LIKE :recherche OR j.details LIKE :recherche OR u.nom LIKE :recherche)";
    $params[':recherche'] = '%' . $recherche . '%';
}

if($filtre_role != ''){
    $sql .= " AND u.role = :role";
    $params[':role'] = $filtre_role;
}

if($filtre_date != ''){
    $sql .= " AND DATE(j.date_heure) = :date";
    $params[':date'] = $filtre_date;
}

$sql .= " ORDER BY j.date_heure DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Journal d'Activite</h1>
            <p class="page-sous-titre"><?= count($logs) ?> action(s) trouvee(s)</p>
        </div>
    </div>

    <?php if(isset($_GET['succes'])): ?>
        <div class="alerte alerte-succes"><?= $_GET['succes'] ?></div>
    <?php endif; ?>

    <!-- Filtres -->
    <div class="admin-section">
        <h3 class="admin-section-titre">
            <i class="fa-solid fa-filter"></i> Filtres
        </h3>
        <form action="index.php" method="GET">
            <div class="form-grille">

                <div class="champ-groupe">
                    <label>Recherche</label>
                    <input type="text" name="recherche"
                           placeholder="Action, details, utilisateur..."
                           value="<?= $recherche ?>">
                </div>

                <div class="champ-groupe">
                    <label>Role</label>
                    <select name="role">
                        <option value="">-- Tous les roles --</option>
                        <option value="administrateur" <?= $filtre_role == 'administrateur' ? 'selected' : '' ?>>Administrateur</option>
                        <option value="manager"        <?= $filtre_role == 'manager'        ? 'selected' : '' ?>>Manager</option>
                        <option value="agent"          <?= $filtre_role == 'agent'          ? 'selected' : '' ?>>Agent</option>
                        <option value="proprietaire"   <?= $filtre_role == 'proprietaire'   ? 'selected' : '' ?>>Proprietaire</option>
                        <option value="client"         <?= $filtre_role == 'client'         ? 'selected' : '' ?>>Client</option>
                    </select>
                </div>

                <div class="champ-groupe">
                    <label>Date</label>
                    <input type="date" name="date" value="<?= $filtre_date ?>">
                </div>

            </div>

            <div class="form-boutons">
                <button type="submit" class="bouton bouton-primaire">
                    <i class="fa-solid fa-magnifying-glass"></i> Filtrer
                </button>
                <a href="index.php" class="bouton bouton-secondaire">
                    <i class="fa-solid fa-xmark"></i> Reinitialiser
                </a>
            </div>

        </form>
    </div>

    <!-- Resultats -->
    <div class="admin-section">
        <h3 class="admin-section-titre">
            <i class="fa-solid fa-list-check"></i> Historique des actions
        </h3>

        <!-- Filtres actifs -->
        <?php if($recherche != '' || $filtre_role != '' || $filtre_date != ''): ?>
            <div class="filtres-actifs">
                <span>Filtres actifs :</span>
                <?php if($recherche != ''): ?>
                    <span class="filtre-tag">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <?= $recherche ?>
                        <a href="index.php?role=<?= $filtre_role ?>&date=<?= $filtre_date ?>">
                            <i class="fa-solid fa-xmark"></i>
                        </a>
                    </span>
                <?php endif; ?>
                <?php if($filtre_role != ''): ?>
                    <span class="filtre-tag">
                        <i class="fa-solid fa-user"></i>
                        <?= ucfirst($filtre_role) ?>
                        <a href="index.php?recherche=<?= $recherche ?>&date=<?= $filtre_date ?>">
                            <i class="fa-solid fa-xmark"></i>
                        </a>
                    </span>
                <?php endif; ?>
                <?php if($filtre_date != ''): ?>
                    <span class="filtre-tag">
                        <i class="fa-solid fa-calendar"></i>
                        <?= date('d/m/Y', strtotime($filtre_date)) ?>
                        <a href="index.php?recherche=<?= $recherche ?>&role=<?= $filtre_role ?>">
                            <i class="fa-solid fa-xmark"></i>
                        </a>
                    </span>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if(count($logs) > 0): ?>
            <table class="tableau">
                <thead>
                    <tr>
                        <th>Date et Heure</th>
                        <th>Utilisateur</th>
                        <th>Role</th>
                        <th>Action</th>
                        <th>Details</th>
                        <th>Voir</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($logs as $log): ?>
                        <tr>
                            <td>
                                <small>
                                    <?= date('d/m/Y H:i:s', strtotime($log['date_heure'])) ?>
                                </small>
                            </td>
                            <td>
                                <div class="journal-utilisateur">
                                    <div class="sidebar-avatar"
                                         style="width:30px; height:30px; font-size:12px;">
                                        <?= strtoupper(substr($log['nom_utilisateur'], 0, 1)) ?>
                                    </div>
                                    <?= $log['nom_utilisateur'] ?>
                                </div>
                            </td>
                            <td>
                                <span class="role-badge role-<?= $log['role'] ?>">
                                    <?= ucfirst($log['role']) ?>
                                </span>
                            </td>
                            <td><?= $log['action_ja'] ?></td>
                            <td>
                                <small class="journal-details">
                                    <?= $log['details'] ?>
                                </small>
                            </td>
                            <td>
                                <a href="view.php?id=<?= $log['id_log'] ?>"
                                   class="bouton bouton-info bouton-sm">
                                    <i class="fa-solid fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php else: ?>
            <div class="alerte alerte-info">
                Aucune action trouvee avec ces filtres.
                <a href="index.php">Voir toutes les actions</a>
            </div>
        <?php endif; ?>

    </div>
</div>

<?php require_once '../../includes/admin/footer.php'; ?>