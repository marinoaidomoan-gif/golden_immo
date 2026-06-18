<?php
session_start();
$titre    = "Gestion des Visites";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

// Récupérer les visites selon le rôle
if($_SESSION['role'] == 'client'){
    $stmt = $pdo->prepare("SELECT v.*, b.type_bien, b.ville, b.adresse,
                           u.nom as nom_agent
                           FROM visites v
                           JOIN biens b ON v.id_bien = b.id_bien
                           JOIN utilisateurs u ON v.id_agent = u.id_utilisateur
                           WHERE v.id_client = :id
                           ORDER BY v.date_heure DESC");
    $stmt->execute([':id' => $_SESSION['id_utilisateur']]);

}elseif($_SESSION['role'] == 'agent'){
    $stmt = $pdo->prepare("SELECT v.*, b.type_bien, b.ville, b.adresse,
                           c.nom as nom_client, u.nom as nom_agent
                           FROM visites v
                           JOIN biens b ON v.id_bien = b.id_bien
                           JOIN utilisateurs c ON v.id_client = c.id_utilisateur
                           JOIN utilisateurs u ON v.id_agent = u.id_utilisateur
                           WHERE v.id_agent = :id
                           ORDER BY v.date_heure DESC");
    $stmt->execute([':id' => $_SESSION['id_utilisateur']]);

}else{
    $stmt = $pdo->query("SELECT v.*, b.type_bien, b.ville, b.adresse,
                         c.nom as nom_client, u.nom as nom_agent
                         FROM visites v
                         JOIN biens b ON v.id_bien = b.id_bien
                         JOIN utilisateurs c ON v.id_client = c.id_utilisateur
                         JOIN utilisateurs u ON v.id_agent = u.id_utilisateur
                         ORDER BY v.date_heure DESC");
}

$visites = $stmt->fetchAll();
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Gestion des Visites</h1>
            <p class="page-sous-titre"><?= count($visites) ?> visite(s) enregistrée(s)</p>
        </div>
        <?php if($_SESSION['role'] == 'agent' || $_SESSION['role'] == 'administrateur'): ?>
            <a href="planifier.php" class="bouton bouton-primaire">
                <i class="fa-solid fa-plus"></i> Planifier une visite
            </a>
        <?php endif; ?>
    </div>

    <?php if(isset($_GET['succes'])): ?>
        <div class="alerte alerte-succes"><?= $_GET['succes'] ?></div>
    <?php endif; ?>

    <?php if(isset($_GET['erreur'])): ?>
        <div class="alerte alerte-danger"><?= $_GET['erreur'] ?></div>
    <?php endif; ?>

    <!-- Stats rapides -->
    <div class="stats-grille">
        <?php
            $statuts = [
                'planifiee'  => ['label' => 'Planifiées',  'classe' => 'warning'],
                'confirmee'  => ['label' => 'Confirmées',  'classe' => 'succes'],
                'effectuee'  => ['label' => 'Effectuées',  'classe' => 'info'],
                'annulee'    => ['label' => 'Annulées',    'classe' => 'danger'],
            ];
            foreach($statuts as $statut => $info):
                if($_SESSION['role'] == 'client'){
                    $s = $pdo->prepare("SELECT COUNT(*) as total FROM visites WHERE statut = :statut AND id_client = :id");
                    $s->execute([':statut' => $statut, ':id' => $_SESSION['id_utilisateur']]);
                }elseif($_SESSION['role'] == 'agent'){
                    $s = $pdo->prepare("SELECT COUNT(*) as total FROM visites WHERE statut = :statut AND id_agent = :id");
                    $s->execute([':statut' => $statut, ':id' => $_SESSION['id_utilisateur']]);
                }else{
                    $s = $pdo->prepare("SELECT COUNT(*) as total FROM visites WHERE statut = :statut");
                    $s->execute([':statut' => $statut]);
                }
                $t = $s->fetch();
        ?>
            <div class="stat-card <?= $info['classe'] ?>">
                <div class="stat-card-icone">
                    <i class="fa-solid fa-calendar-days"></i>
                </div>
                <div class="stat-card-info">
                    <div class="stat-card-nombre"><?= $t['total'] ?></div>
                    <div class="stat-card-label"><?= $info['label'] ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="admin-section">
        <h3 class="admin-section-titre">Liste des visites</h3>

        <?php if(count($visites) > 0): ?>
            <table class="tableau">
                <thead>
                    <tr>
                        <?php if($_SESSION['role'] != 'client'): ?>
                            <th>Client</th>
                        <?php endif; ?>
                        <th>Bien</th>
                        <th>Date et Heure</th>
                        <th>Duree</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($visites as $visite): ?>
                        <tr>
                            <?php if($_SESSION['role'] != 'client'): ?>
                                <td><?= $visite['nom_client'] ?></td>
                            <?php endif; ?>
                            <td>
                                <strong><?= $visite['type_bien'] ?></strong>
                                <br>
                                <small><?= $visite['ville'] ?></small>
                            </td>
                            <td><?= date('d/m/Y H:i', strtotime($visite['date_heure'])) ?></td>
                            <td><?= $visite['duree_minutes'] ?> min</td>
                            <td>
                                <span class="statut-badge statut-<?= $visite['statut'] ?>">
                                    <?= ucfirst($visite['statut']) ?>
                                </span>
                            </td>
                            <td class="actions-cellule">
                                <a href="view.php?id=<?= $visite['id_visite'] ?>"
                                   class="bouton bouton-info bouton-sm">
                                    <i class="fa-solid fa-eye"></i> Voir
                                </a>
                                <?php if($_SESSION['role'] == 'agent' || $_SESSION['role'] == 'administrateur'): ?>
                                    <?php if($visite['statut'] == 'planifiee'): ?>
                                        <a href="confirmer.php?id=<?= $visite['id_visite'] ?>"
                                           class="bouton bouton-succes bouton-sm">
                                            <i class="fa-solid fa-check"></i> Confirmer
                                        </a>
                                        <a href="annuler.php?id=<?= $visite['id_visite'] ?>"
                                           class="bouton bouton-danger bouton-sm"
                                           onclick="return confirm('Annuler cette visite ?')">
                                            <i class="fa-solid fa-xmark"></i> Annuler
                                        </a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php else: ?>
            <div class="alerte alerte-info">Aucune visite enregistrée.</div>
        <?php endif; ?>

    </div>
</div>

<?php require_once '../../includes/admin/footer.php'; ?>