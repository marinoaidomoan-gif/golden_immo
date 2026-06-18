<?php
session_start();
$titre    = "Gestion des Paiements";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

// Récupérer les paiements selon le rôle
if($_SESSION['role'] == 'client'){
    $stmt = $pdo->prepare("SELECT p.*, c.type_contrat,
                           b.type_bien, b.ville
                           FROM paiements p
                           JOIN contrats c ON p.id_contrat = c.id_contrat
                           JOIN biens b ON c.id_bien = b.id_bien
                           WHERE c.id_client = :id
                           ORDER BY p.date_paiement DESC");
    $stmt->execute([':id' => $_SESSION['id_utilisateur']]);

}elseif($_SESSION['role'] == 'proprietaire'){
    $stmt = $pdo->prepare("SELECT p.*, c.type_contrat,
                           b.type_bien, b.ville,
                           cl.nom as nom_client
                           FROM paiements p
                           JOIN contrats c ON p.id_contrat = c.id_contrat
                           JOIN biens b ON c.id_bien = b.id_bien
                           JOIN utilisateurs cl ON c.id_client = cl.id_utilisateur
                           WHERE b.id_proprietaire = :id
                           ORDER BY p.date_paiement DESC");
    $stmt->execute([':id' => $_SESSION['id_utilisateur']]);

}elseif($_SESSION['role'] == 'agent'){
    $stmt = $pdo->prepare("SELECT p.*, c.type_contrat,
                           b.type_bien, b.ville,
                           cl.nom as nom_client
                           FROM paiements p
                           JOIN contrats c ON p.id_contrat = c.id_contrat
                           JOIN biens b ON c.id_bien = b.id_bien
                           JOIN utilisateurs cl ON c.id_client = cl.id_utilisateur
                           WHERE c.id_agent = :id
                           ORDER BY p.date_paiement DESC");
    $stmt->execute([':id' => $_SESSION['id_utilisateur']]);

}else{
    $stmt = $pdo->query("SELECT p.*, c.type_contrat,
                         b.type_bien, b.ville,
                         cl.nom as nom_client
                         FROM paiements p
                         JOIN contrats c ON p.id_contrat = c.id_contrat
                         JOIN biens b ON c.id_bien = b.id_bien
                         JOIN utilisateurs cl ON c.id_client = cl.id_utilisateur
                         ORDER BY p.date_paiement DESC");
}

$paiements = $stmt->fetchAll();

// Total des paiements validés
$total_valide = 0;
foreach($paiements as $p){
    if($p['statut'] == 'valide') $total_valide += $p['montant'];
}
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Gestion des Paiements</h1>
            <p class="page-sous-titre"><?= count($paiements) ?> paiement(s) enregistré(s)</p>
        </div>
        <?php if($_SESSION['role'] == 'agent' || $_SESSION['role'] == 'administrateur'): ?>
            <a href="create.php" class="bouton bouton-primaire">
                <i class="fa-solid fa-plus"></i> Enregistrer un paiement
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

        <div class="stat-card succes">
            <div class="stat-card-icone">
                <i class="fa-solid fa-check"></i>
            </div>
            <div class="stat-card-info">
                <?php
                    $nb = array_filter($paiements, function($p){ return $p['statut'] == 'valide'; });
                ?>
                <div class="stat-card-nombre"><?= count($nb) ?></div>
                <div class="stat-card-label">Valides</div>
            </div>
        </div>

        <div class="stat-card warning">
            <div class="stat-card-icone">
                <i class="fa-solid fa-clock"></i>
            </div>
            <div class="stat-card-info">
                <?php
                    $nb = array_filter($paiements, function($p){ return $p['statut'] == 'en_attente'; });
                ?>
                <div class="stat-card-nombre"><?= count($nb) ?></div>
                <div class="stat-card-label">En attente</div>
            </div>
        </div>

        <div class="stat-card danger">
            <div class="stat-card-icone">
                <i class="fa-solid fa-xmark"></i>
            </div>
            <div class="stat-card-info">
                <?php
                    $nb = array_filter($paiements, function($p){ return $p['statut'] == 'annule'; });
                ?>
                <div class="stat-card-nombre"><?= count($nb) ?></div>
                <div class="stat-card-label">Annules</div>
            </div>
        </div>

        <div class="stat-card primaire">
            <div class="stat-card-icone">
                <i class="fa-solid fa-money-bill-wave"></i>
            </div>
            <div class="stat-card-info">
                <div class="stat-card-nombre">
                    <?= number_format($total_valide, 0, ',', ' ') ?>
                </div>
                <div class="stat-card-label">Total FCFA encaissé</div>
            </div>
        </div>

    </div>

    <div class="admin-section">
        <h3 class="admin-section-titre">Liste des paiements</h3>

        <?php if(count($paiements) > 0): ?>
            <table class="tableau">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <?php if($_SESSION['role'] != 'client'): ?>
                            <th>Client</th>
                        <?php endif; ?>
                        <th>Bien</th>
                        <th>Montant</th>
                        <th>Mode</th>
                        <th>Date</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($paiements as $paiement): ?>
                        <tr>
                            <td><strong><?= $paiement['reference'] ?></strong></td>
                            <?php if($_SESSION['role'] != 'client'): ?>
                                <td><?= $paiement['nom_client'] ?></td>
                            <?php endif; ?>
                            <td>
                                <?= $paiement['type_bien'] ?>
                                <br>
                                <small><?= $paiement['ville'] ?></small>
                            </td>
                            <td>
                                <strong><?= number_format($paiement['montant'], 0, ',', ' ') ?></strong>
                                FCFA
                            </td>
                            <td><?= ucfirst($paiement['mode_paiement']) ?></td>
                            <td><?= date('d/m/Y', strtotime($paiement['date_paiement'])) ?></td>
                            <td>
                                <span class="statut-badge statut-<?= $paiement['statut'] ?>">
                                    <?= ucfirst(str_replace('_', ' ', $paiement['statut'])) ?>
                                </span>
                            </td>
                            <td class="actions-cellule">
                                <a href="view.php?id=<?= $paiement['id_paiement'] ?>"
                                   class="bouton bouton-info bouton-sm">
                                    <i class="fa-solid fa-eye"></i> Voir
                                </a>
                                <?php if($paiement['statut'] == 'en_attente' && ($_SESSION['role'] == 'agent' || $_SESSION['role'] == 'administrateur')): ?>
                                    <a href="valider.php?id=<?= $paiement['id_paiement'] ?>"
                                       class="bouton bouton-succes bouton-sm">
                                        <i class="fa-solid fa-check"></i> Valider
                                    </a>
                                    <a href="annuler.php?id=<?= $paiement['id_paiement'] ?>"
                                       class="bouton bouton-danger bouton-sm"
                                       onclick="return confirm('Annuler ce paiement ?')">
                                        <i class="fa-solid fa-xmark"></i> Annuler
                                    </a>
                                <?php endif; ?>
                                <?php if($paiement['statut'] == 'valide'): ?>
                                    <a href="recu.php?id=<?= $paiement['id_paiement'] ?>"
                                       class="bouton bouton-secondaire bouton-sm">
                                        <i class="fa-solid fa-print"></i> Recu
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php else: ?>
            <div class="alerte alerte-info">Aucun paiement enregistré.</div>
        <?php endif; ?>

    </div>
</div>

<?php require_once '../../includes/admin/footer.php'; ?>