<?php
session_start();
$titre    = "Detail Paiement";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

if(!isset($_GET['id'])){
    header("Location: index.php");
    exit();
}

$id_paiement = $_GET['id'];

$stmt = $pdo->prepare("SELECT p.*,
                        c.type_contrat, c.id_client, c.id_bien,
                        b.type_bien, b.ville, b.adresse,
                        cl.nom as nom_client, cl.email as email_client,
                        a.nom as nom_agent
                        FROM paiements p
                        JOIN contrats c ON p.id_contrat = c.id_contrat
                        JOIN biens b ON c.id_bien = b.id_bien
                        JOIN utilisateurs cl ON c.id_client = cl.id_utilisateur
                        JOIN utilisateurs a ON c.id_agent = a.id_utilisateur
                        WHERE p.id_paiement = :id");
$stmt->execute([':id' => $id_paiement]);

if($stmt->rowCount() == 0){
    header("Location: index.php?erreur=Paiement introuvable !");
    exit();
}

$paiement = $stmt->fetch();

// Vérifier accès client
if($_SESSION['role'] == 'client' && $paiement['id_client'] != $_SESSION['id_utilisateur']){
    header("Location: index.php");
    exit();
}
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Detail Paiement</h1>
            <p class="page-sous-titre">Reference : <?= $paiement['reference'] ?></p>
        </div>
        <div class="entete-actions">
            <?php if($paiement['statut'] == 'en_attente' && ($_SESSION['role'] == 'agent' || $_SESSION['role'] == 'administrateur')): ?>
                <a href="valider.php?id=<?= $id_paiement ?>"
                   class="bouton bouton-succes">
                    <i class="fa-solid fa-check"></i> Valider
                </a>
                <a href="annuler.php?id=<?= $id_paiement ?>"
                   class="bouton bouton-danger"
                   onclick="return confirm('Annuler ce paiement ?')">
                    <i class="fa-solid fa-xmark"></i> Annuler
                </a>
            <?php endif; ?>
            <?php if($paiement['statut'] == 'valide'): ?>
                <a href="recu.php?id=<?= $id_paiement ?>"
                   class="bouton bouton-secondaire">
                    <i class="fa-solid fa-print"></i> Imprimer le recu
                </a>
            <?php endif; ?>
            <a href="index.php" class="bouton bouton-secondaire">
                <i class="fa-solid fa-arrow-left"></i> Retour
            </a>
        </div>
    </div>

    <div class="vue-grille">

        <!-- Colonne gauche -->
        <div>
            <div class="admin-section">
                <h3 class="admin-section-titre">
                    <i class="fa-solid fa-money-bill-wave"></i> Informations paiement
                </h3>
                <div class="info-liste">
                    <div class="info-item">
                        <div class="info-label">Reference</div>
                        <div class="info-valeur"><?= $paiement['reference'] ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Statut</div>
                        <div class="info-valeur">
                            <span class="statut-badge statut-<?= $paiement['statut'] ?>">
                                <?= ucfirst(str_replace('_', ' ', $paiement['statut'])) ?>
                            </span>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Montant</div>
                        <div class="info-valeur paiement-montant">
                            <?= number_format($paiement['montant'], 0, ',', ' ') ?> FCFA
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Mode de paiement</div>
                        <div class="info-valeur"><?= ucfirst($paiement['mode_paiement']) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Date</div>
                        <div class="info-valeur">
                            <?= date('d/m/Y', strtotime($paiement['date_paiement'])) ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Type contrat</div>
                        <div class="info-valeur">
                            <span class="bien-badge <?= $paiement['type_contrat'] == 'location' ? 'badge-location' : 'badge-vente' ?>">
                                <?= ucfirst($paiement['type_contrat']) ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Colonne droite -->
        <div>
            <div class="admin-section">
                <h3 class="admin-section-titre">
                    <i class="fa-solid fa-user"></i> Client
                </h3>
                <div class="info-liste">
                    <div class="info-item">
                        <div class="info-label">Nom</div>
                        <div class="info-valeur"><?= $paiement['nom_client'] ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Email</div>
                        <div class="info-valeur"><?= $paiement['email_client'] ?></div>
                    </div>
                </div>
            </div>

            <div class="admin-section">
                <h3 class="admin-section-titre">
                    <i class="fa-solid fa-house"></i> Bien
                </h3>
                <div class="info-liste">
                    <div class="info-item">
                        <div class="info-label">Type</div>
                        <div class="info-valeur"><?= $paiement['type_bien'] ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Adresse</div>
                        <div class="info-valeur">
                            <?= $paiement['adresse'] ?>, <?= $paiement['ville'] ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Agent</div>
                        <div class="info-valeur"><?= $paiement['nom_agent'] ?></div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<?php require_once '../../includes/admin/footer.php'; ?>