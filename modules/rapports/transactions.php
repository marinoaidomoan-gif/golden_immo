<?php
session_start();
$titre    = "Transactions";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

if($_SESSION['role'] != 'manager' && $_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

$stmt = $pdo->query("SELECT t.*, b.type_bien, b.ville, p.reference, p.mode_paiement
                     FROM transactions t
                     JOIN biens b ON t.id_bien = b.id_bien
                     LEFT JOIN paiements p ON t.id_paiement = p.id_paiement
                     ORDER BY t.date_transaction DESC");
$transactions = $stmt->fetchAll();

// Total général
$stmt_total = $pdo->query("SELECT SUM(montant) as total FROM transactions");
$total = $stmt_total->fetch()['total'] ?? 0;
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Transactions</h1>
            <p class="page-sous-titre"><?= count($transactions) ?> transaction(s) au total</p>
        </div>
    </div>

    <!-- Stats -->
    <div class="stats-grille">

        <div class="stat-card primaire">
            <div class="stat-card-icone">
                <i class="fa-solid fa-money-bill-wave"></i>
            </div>
            <div class="stat-card-info">
                <div class="stat-card-nombre">
                    <?= number_format($total, 0, ',', ' ') ?>
                </div>
                <div class="stat-card-label">Total transactions (FCFA)</div>
            </div>
        </div>

        <div class="stat-card info">
            <div class="stat-card-icone">
                <i class="fa-solid fa-key"></i>
            </div>
            <div class="stat-card-info">
                <?php
                    $s = $pdo->query("SELECT COUNT(*) as total FROM transactions WHERE type_transaction = 'loyer'");
                    $t = $s->fetch();
                ?>
                <div class="stat-card-nombre"><?= $t['total'] ?></div>
                <div class="stat-card-label">Loyers</div>
            </div>
        </div>

        <div class="stat-card succes">
            <div class="stat-card-icone">
                <i class="fa-solid fa-house"></i>
            </div>
            <div class="stat-card-info">
                <?php
                    $s = $pdo->query("SELECT COUNT(*) as total FROM transactions WHERE type_transaction = 'achat'");
                    $t = $s->fetch();
                ?>
                <div class="stat-card-nombre"><?= $t['total'] ?></div>
                <div class="stat-card-label">Achats</div>
            </div>
        </div>

        <div class="stat-card warning">
            <div class="stat-card-icone">
                <i class="fa-solid fa-receipt"></i>
            </div>
            <div class="stat-card-info">
                <div class="stat-card-nombre"><?= count($transactions) ?></div>
                <div class="stat-card-label">Total transactions</div>
            </div>
        </div>

    </div>

    <div class="admin-section">
        <h3 class="admin-section-titre">Liste des transactions</h3>

        <?php if(count($transactions) > 0): ?>
            <table class="tableau">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Bien</th>
                        <th>Type</th>
                        <th>Montant</th>
                        <th>Reference</th>
                        <th>Mode</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($transactions as $transaction): ?>
                        <tr>
                            <td>TRA-<?= str_pad($transaction['id_transaction'], 4, '0', STR_PAD_LEFT) ?></td>
                            <td>
                                <?= $transaction['type_bien'] ?>
                                <br>
                                <small><?= $transaction['ville'] ?></small>
                            </td>
                            <td>
                                <span class="bien-badge <?= $transaction['type_transaction'] == 'loyer' ? 'badge-location' : 'badge-vente' ?>">
                                    <?= ucfirst($transaction['type_transaction']) ?>
                                </span>
                            </td>
                            <td>
                                <strong><?= number_format($transaction['montant'], 0, ',', ' ') ?></strong>
                                FCFA
                            </td>
                            <td><?= $transaction['reference'] ?? 'N/A' ?></td>
                            <td><?= ucfirst($transaction['mode_paiement'] ?? 'N/A') ?></td>
                            <td><?= date('d/m/Y', strtotime($transaction['date_transaction'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="tableau-total">
                        <td colspan="3"><strong>Total général</strong></td>
                        <td colspan="4">
                            <strong><?= number_format($total, 0, ',', ' ') ?> FCFA</strong>
                        </td>
                    </tr>
                </tfoot>
            </table>

        <?php else: ?>
            <div class="alerte alerte-info">Aucune transaction enregistrée.</div>
        <?php endif; ?>

    </div>
</div>

<?php require_once '../../includes/admin/footer.php'; ?>