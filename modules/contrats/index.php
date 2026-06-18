<?php
session_start();
$titre    = "Gestion des Contrats";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

// Récupérer les contrats selon le rôle
if($_SESSION['role'] == 'client'){
    $stmt = $pdo->prepare("SELECT c.*, b.type_bien, b.ville, u.nom as nom_agent
                           FROM contrats c
                           JOIN biens b ON c.id_bien = b.id_bien
                           JOIN utilisateurs u ON c.id_agent = u.id_utilisateur
                           WHERE c.id_client = :id
                           ORDER BY c.date_creation DESC");
    $stmt->execute([':id' => $_SESSION['id_utilisateur']]);

}elseif($_SESSION['role'] == 'agent'){
    $stmt = $pdo->prepare("SELECT c.*, b.type_bien, b.ville,
                           cl.nom as nom_client, u.nom as nom_agent
                           FROM contrats c
                           JOIN biens b ON c.id_bien = b.id_bien
                           JOIN utilisateurs cl ON c.id_client = cl.id_utilisateur
                           JOIN utilisateurs u ON c.id_agent = u.id_utilisateur
                           WHERE c.id_agent = :id
                           ORDER BY c.date_creation DESC");
    $stmt->execute([':id' => $_SESSION['id_utilisateur']]);

}else{
    $stmt = $pdo->query("SELECT c.*, b.type_bien, b.ville,
                         cl.nom as nom_client, u.nom as nom_agent
                         FROM contrats c
                         JOIN biens b ON c.id_bien = b.id_bien
                         JOIN utilisateurs cl ON c.id_client = cl.id_utilisateur
                         JOIN utilisateurs u ON c.id_agent = u.id_utilisateur
                         ORDER BY c.date_creation DESC");
}

$contrats = $stmt->fetchAll();
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Gestion des Contrats</h1>
            <p class="page-sous-titre"><?= count($contrats) ?> contrat(s) enregistré(s)</p>
        </div>
        <?php if($_SESSION['role'] == 'agent' || $_SESSION['role'] == 'administrateur'): ?>
            <a href="create.php" class="bouton bouton-primaire">
                <i class="fa-solid fa-plus"></i> Etablir un contrat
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
                'brouillon' => ['label' => 'Brouillons',  'classe' => 'warning'],
                'signe'     => ['label' => 'Signes',      'classe' => 'info'],
                'valide'    => ['label' => 'Valides',     'classe' => 'succes'],
                'resilie'   => ['label' => 'Resilies',    'classe' => 'danger'],
            ];
            foreach($statuts as $statut => $info):
                if($_SESSION['role'] == 'client'){
                    $s = $pdo->prepare("SELECT COUNT(*) as total FROM contrats WHERE statut = :statut AND id_client = :id");
                    $s->execute([':statut' => $statut, ':id' => $_SESSION['id_utilisateur']]);
                }elseif($_SESSION['role'] == 'agent'){
                    $s = $pdo->prepare("SELECT COUNT(*) as total FROM contrats WHERE statut = :statut AND id_agent = :id");
                    $s->execute([':statut' => $statut, ':id' => $_SESSION['id_utilisateur']]);
                }else{
                    $s = $pdo->prepare("SELECT COUNT(*) as total FROM contrats WHERE statut = :statut");
                    $s->execute([':statut' => $statut]);
                }
                $t = $s->fetch();
        ?>
            <div class="stat-card <?= $info['classe'] ?>">
                <div class="stat-card-icone">
                    <i class="fa-solid fa-file-contract"></i>
                </div>
                <div class="stat-card-info">
                    <div class="stat-card-nombre"><?= $t['total'] ?></div>
                    <div class="stat-card-label"><?= $info['label'] ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="admin-section">
        <h3 class="admin-section-titre">Liste des contrats</h3>

        <?php if(count($contrats) > 0): ?>
            <table class="tableau">
                <thead>
                    <tr>
                        <th>Numero</th>
                        <?php if($_SESSION['role'] != 'client'): ?>
                            <th>Client</th>
                        <?php endif; ?>
                        <th>Bien</th>
                        <th>Type</th>
                        <th>Date creation</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($contrats as $contrat): ?>
                        <tr>
                            <td>
                                <strong>CON-<?= str_pad($contrat['id_contrat'], 4, '0', STR_PAD_LEFT) ?></strong>
                            </td>
                            <?php if($_SESSION['role'] != 'client'): ?>
                                <td><?= $contrat['nom_client'] ?></td>
                            <?php endif; ?>
                            <td>
                                <?= $contrat['type_bien'] ?>
                                <br>
                                <small><?= $contrat['ville'] ?></small>
                            </td>
                            <td>
                                <span class="bien-badge <?= $contrat['type_contrat'] == 'location' ? 'badge-location' : 'badge-vente' ?>">
                                    <?= ucfirst($contrat['type_contrat']) ?>
                                </span>
                            </td>
                            <td><?= date('d/m/Y', strtotime($contrat['date_creation'])) ?></td>
                            <td>
                                <span class="statut-badge statut-<?= $contrat['statut'] ?>">
                                    <?= ucfirst($contrat['statut']) ?>
                                </span>
                            </td>
                            <td class="actions-cellule">
                                <a href="view.php?id=<?= $contrat['id_contrat'] ?>"
                                   class="bouton bouton-info bouton-sm">
                                    <i class="fa-solid fa-eye"></i> Voir
                                </a>
                                <?php if($contrat['statut'] == 'brouillon' && $_SESSION['role'] == 'manager'): ?>
                                    <a href="valider.php?id=<?= $contrat['id_contrat'] ?>"
                                    class="bouton bouton-succes bouton-sm">
                                        <i class="fa-solid fa-check"></i> Valider
                                    </a>
                                <?php endif; ?>
                                <?php if($contrat['statut'] == 'valide' && $_SESSION['role'] == 'client'): ?>
                                    <a href="signer.php?id=<?= $contrat['id_contrat'] ?>"
                                    class="bouton bouton-primaire bouton-sm">
                                        <i class="fa-solid fa-pen-to-square"></i> Signer
                                    </a>
                                <?php endif; ?>
                                <?php if($contrat['statut'] == 'signe' && ($_SESSION['role'] == 'agent' || $_SESSION['role'] == 'manager')): ?>
                                    <a href="resilier.php?id=<?= $contrat['id_contrat'] ?>"
                                       class="bouton bouton-danger bouton-sm"
                                       onclick="return confirm('Voulez-vous vraiment résilier ce contrat ?')">
                                        <i class="fa-solid fa-ban"></i> Résilier
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php else: ?>
            <div class="alerte alerte-info">Aucun contrat enregistré.</div>
        <?php endif; ?>

    </div>
</div>

<?php require_once '../../includes/admin/footer.php'; ?>