<?php
session_start();
$titre    = "Rapport Financier";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

if($_SESSION['role'] != 'manager' && $_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

// Periode par défaut : mois en cours
$mois  = isset($_GET['mois'])  ? $_GET['mois']  : date('m');
$annee = isset($_GET['annee']) ? $_GET['annee'] : date('Y');
$periode = date('F Y', mktime(0, 0, 0, $mois, 1, $annee));

// Total paiements du mois
$stmt_total = $pdo->prepare("SELECT SUM(montant) as total FROM paiements
                              WHERE statut = 'valide'
                              AND MONTH(date_paiement) = :mois
                              AND YEAR(date_paiement) = :annee");
$stmt_total->execute([':mois' => $mois, ':annee' => $annee]);
$row = $stmt_total->fetch();
$total_paiements = $row['total'] ? $row['total'] : 0;

// Total locations
$stmt_loc = $pdo->prepare("SELECT SUM(p.montant) as total FROM paiements p
                            JOIN contrats c ON p.id_contrat = c.id_contrat
                            WHERE p.statut = 'valide'
                            AND c.type_contrat = 'location'
                            AND MONTH(p.date_paiement) = :mois
                            AND YEAR(p.date_paiement) = :annee");
$stmt_loc->execute([':mois' => $mois, ':annee' => $annee]);
$row = $stmt_loc->fetch();
$total_locations = $row['total'] ? $row['total'] : 0;

// Total ventes
$stmt_ven = $pdo->prepare("SELECT SUM(p.montant) as total FROM paiements p
                            JOIN contrats c ON p.id_contrat = c.id_contrat
                            WHERE p.statut = 'valide'
                            AND c.type_contrat = 'vente'
                            AND MONTH(p.date_paiement) = :mois
                            AND YEAR(p.date_paiement) = :annee");
$stmt_ven->execute([':mois' => $mois, ':annee' => $annee]);
$row = $stmt_ven->fetch();
$total_ventes = $row['total'] ? $row['total'] : 0;

// Nombre de contrats signés ce mois
$stmt_contrats = $pdo->prepare("SELECT COUNT(*) as total FROM contrats
                                 WHERE MONTH(date_creation) = :mois
                                 AND YEAR(date_creation) = :annee");
$stmt_contrats->execute([':mois' => $mois, ':annee' => $annee]);
$nb_contrats = $stmt_contrats->fetch()['total'];

// Nombre de visites ce mois
$stmt_visites = $pdo->prepare("SELECT COUNT(*) as total FROM visites
                                WHERE MONTH(date_heure) = :mois
                                AND YEAR(date_heure) = :annee");
$stmt_visites->execute([':mois' => $mois, ':annee' => $annee]);
$nb_visites = $stmt_visites->fetch()['total'];

// Nombre de nouveaux clients ce mois
$stmt_clients = $pdo->prepare("SELECT COUNT(*) as total FROM utilisateurs
                                WHERE role = 'client'
                                AND MONTH(date_inscription) = :mois
                                AND YEAR(date_inscription) = :annee");
$stmt_clients->execute([':mois' => $mois, ':annee' => $annee]);
$nb_clients = $stmt_clients->fetch()['total'];

// Liste des paiements du mois
$stmt_paiements = $pdo->prepare("SELECT p.*, cl.nom as nom_client,
                                  b.type_bien, b.ville, c.type_contrat
                                  FROM paiements p
                                  JOIN contrats c ON p.id_contrat = c.id_contrat
                                  JOIN utilisateurs cl ON c.id_client = cl.id_utilisateur
                                  JOIN biens b ON c.id_bien = b.id_bien
                                  WHERE p.statut = 'valide'
                                  AND MONTH(p.date_paiement) = :mois
                                  AND YEAR(p.date_paiement) = :annee
                                  ORDER BY p.date_paiement DESC");
$stmt_paiements->execute([':mois' => $mois, ':annee' => $annee]);
$paiements = $stmt_paiements->fetchAll();

// Sauvegarder le rapport si demandé
if(isset($_POST['btn']) && $_POST['btn'] == "Sauvegarder"){

    $contenu = "Rapport financier - " . $periode . "\n";
    $contenu .= "Total encaissé: " . number_format($total_paiements, 0, ',', ' ') . " FCFA\n";
    $contenu .= "Locations: " . number_format($total_locations, 0, ',', ' ') . " FCFA\n";
    $contenu .= "Ventes: " . number_format($total_ventes, 0, ',', ' ') . " FCFA\n";
    $contenu .= "Contrats: " . $nb_contrats . "\n";
    $contenu .= "Visites: " . $nb_visites . "\n";
    $contenu .= "Nouveaux clients: " . $nb_clients;

    $stmt = $pdo->prepare("INSERT INTO rapports (periode, date_generation, contenu, id_manager)
                           VALUES (:periode, :date, :contenu, :id_manager)");
    $stmt->execute([
        ':periode'    => $periode,
        ':date'       => date('Y-m-d'),
        ':contenu'    => $contenu,
        ':id_manager' => $_SESSION['id_utilisateur']
    ]);

    // Journal
    $stmt_log = $pdo->prepare("INSERT INTO journal_activite (action_ja, details, id_utilisateur)
                               VALUES (:action, :details, :id)");
    $stmt_log->execute([
        ':action'  => "Generation rapport financier : " . $periode,
        ':details' => "Manager ID: " . $_SESSION['id_utilisateur'],
        ':id'      => $_SESSION['id_utilisateur']
    ]);

    header("Location: index.php?succes=Rapport sauvegardé avec succès !");
    exit();
}
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Rapport Financier</h1>
            <p class="page-sous-titre">Analyse financière par période</p>
        </div>
        <a href="index.php" class="bouton bouton-secondaire">
            <i class="fa-solid fa-arrow-left"></i> Retour
        </a>
    </div>

    <!-- Filtre periode -->
    <div class="admin-section">
        <form action="financier.php" method="GET" class="rapport-filtre">
            <div class="champ-groupe">
                <label>Mois</label>
                <select name="mois">
                    <?php for($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $mois == $m ? 'selected' : '' ?>>
                            <?= date('F', mktime(0, 0, 0, $m, 1)) ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="champ-groupe">
                <label>Annee</label>
                <select name="annee">
                    <?php for($a = date('Y'); $a >= date('Y') - 5; $a--): ?>
                        <option value="<?= $a ?>" <?= $annee == $a ? 'selected' : '' ?>>
                            <?= $a ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="champ-groupe rapport-filtre-btn">
                <label>&nbsp;</label>
                <button type="submit" class="bouton bouton-primaire">
                    <i class="fa-solid fa-filter"></i> Filtrer
                </button>
            </div>
        </form>
    </div>

    <!-- Titre periode -->
    <div class="rapport-periode-titre">
        <i class="fa-solid fa-calendar"></i>
        Rapport du mois de <?= $periode ?>
    </div>

    <!-- Stats financières -->
    <div class="stats-grille">

        <div class="stat-card primaire">
            <div class="stat-card-icone">
                <i class="fa-solid fa-money-bill-wave"></i>
            </div>
            <div class="stat-card-info">
                <div class="stat-card-nombre">
                    <?= number_format($total_paiements, 0, ',', ' ') ?>
                </div>
                <div class="stat-card-label">Total encaissé (FCFA)</div>
            </div>
        </div>

        <div class="stat-card info">
            <div class="stat-card-icone">
                <i class="fa-solid fa-key"></i>
            </div>
            <div class="stat-card-info">
                <div class="stat-card-nombre">
                    <?= number_format($total_locations, 0, ',', ' ') ?>
                </div>
                <div class="stat-card-label">Locations (FCFA)</div>
            </div>
        </div>

        <div class="stat-card succes">
            <div class="stat-card-icone">
                <i class="fa-solid fa-house"></i>
            </div>
            <div class="stat-card-info">
                <div class="stat-card-nombre">
                    <?= number_format($total_ventes, 0, ',', ' ') ?>
                </div>
                <div class="stat-card-label">Ventes (FCFA)</div>
            </div>
        </div>

        <div class="stat-card warning">
            <div class="stat-card-icone">
                <i class="fa-solid fa-file-contract"></i>
            </div>
            <div class="stat-card-info">
                <div class="stat-card-nombre"><?= $nb_contrats ?></div>
                <div class="stat-card-label">Contrats</div>
            </div>
        </div>

        <div class="stat-card info">
            <div class="stat-card-icone">
                <i class="fa-solid fa-calendar-days"></i>
            </div>
            <div class="stat-card-info">
                <div class="stat-card-nombre"><?= $nb_visites ?></div>
                <div class="stat-card-label">Visites</div>
            </div>
        </div>

        <div class="stat-card succes">
            <div class="stat-card-icone">
                <i class="fa-solid fa-user-plus"></i>
            </div>
            <div class="stat-card-info">
                <div class="stat-card-nombre"><?= $nb_clients ?></div>
                <div class="stat-card-label">Nouveaux clients</div>
            </div>
        </div>

    </div>

    <!-- Liste paiements -->
    <div class="admin-section">
        <h3 class="admin-section-titre">
            <i class="fa-solid fa-list"></i> Paiements du mois
        </h3>

        <?php if(count($paiements) > 0): ?>
            <table class="tableau">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Client</th>
                        <th>Bien</th>
                        <th>Type</th>
                        <th>Montant</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($paiements as $paiement): ?>
                        <tr>
                            <td><?= $paiement['reference'] ?></td>
                            <td><?= $paiement['nom_client'] ?></td>
                            <td><?= $paiement['type_bien'] ?> — <?= $paiement['ville'] ?></td>
                            <td>
                                <span class="bien-badge <?= $paiement['type_contrat'] == 'location' ? 'badge-location' : 'badge-vente' ?>">
                                    <?= ucfirst($paiement['type_contrat']) ?>
                                </span>
                            </td>
                            <td>
                                <strong><?= number_format($paiement['montant'], 0, ',', ' ') ?></strong>
                                FCFA
                            </td>
                            <td><?= date('d/m/Y', strtotime($paiement['date_paiement'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="tableau-total">
                        <td colspan="4"><strong>Total</strong></td>
                        <td colspan="2">
                            <strong><?= number_format($total_paiements, 0, ',', ' ') ?> FCFA</strong>
                        </td>
                    </tr>
                </tfoot>
            </table>

        <?php else: ?>
            <div class="alerte alerte-info">
                Aucun paiement validé pour cette période.
            </div>
        <?php endif; ?>
    </div>

    <!-- Bouton sauvegarder -->
    <div class="admin-section">
        <form action="financier.php?mois=<?= $mois ?>&annee=<?= $annee ?>" method="POST">
            <p>Sauvegarder ce rapport pour le consulter ultérieurement.</p>
            <div class="form-boutons">
                <input type="submit" name="btn" value="Sauvegarder"
                       class="bouton bouton-primaire">
                <a href="export.php?mois=<?= $mois ?>&annee=<?= $annee ?>"
                   class="bouton bouton-secondaire">
                    <i class="fa-solid fa-file-pdf"></i> Exporter PDF
                </a>
            </div>
        </form>
    </div>

</div>

<?php require_once '../../includes/admin/footer.php'; ?>