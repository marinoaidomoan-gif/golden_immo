<?php
session_start();
$titre    = "Détail Client";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

// Vérifier le rôle
if($_SESSION['role'] != 'agent' && $_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

// Vérifier que l'id est passé
if(!isset($_GET['id'])){
    header("Location: index.php");
    exit();
}

$id_client = $_GET['id'];

// Récupérer le client
$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id_utilisateur = :id AND role = 'client'");
$stmt->execute([':id' => $id_client]);

if($stmt->rowCount() == 0){
    header("Location: index.php?erreur=Client introuvable !");
    exit();
}

$client = $stmt->fetch();

// Récupérer le dossier du client
$stmt_dossier = $pdo->prepare("SELECT d.*, u.nom as nom_agent FROM dossiers d
                                JOIN utilisateurs u ON d.id_agent = u.id_utilisateur
                                WHERE d.id_client = :id");
$stmt_dossier->execute([':id' => $id_client]);
$dossier = $stmt_dossier->fetch();

// Récupérer les visites du client
$stmt_visites = $pdo->prepare("SELECT v.*, b.type_bien, b.ville FROM visites v
                                JOIN biens b ON v.id_bien = b.id_bien
                                WHERE v.id_client = :id
                                ORDER BY v.date_heure DESC");
$stmt_visites->execute([':id' => $id_client]);
$visites = $stmt_visites->fetchAll();

// Récupérer les contrats du client
$stmt_contrats = $pdo->prepare("SELECT c.*, b.type_bien, b.ville FROM contrats c
                                 JOIN biens b ON c.id_bien = b.id_bien
                                 WHERE c.id_client = :id
                                 ORDER BY c.date_creation DESC");
$stmt_contrats->execute([':id' => $id_client]);
$contrats = $stmt_contrats->fetchAll();
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Détail Client</h1>
            <p class="page-sous-titre">Informations complètes du client</p>
        </div>
        <div class="entete-actions">
            <a href="edit.php?id=<?= $id_client ?>" class="bouton bouton-primaire">
                <i class="fa-solid fa-pen"></i> Modifier
            </a>
            <a href="index.php" class="bouton bouton-secondaire">
                <i class="fa-solid fa-arrow-left"></i> Retour
            </a>
        </div>
    </div>

    <!-- Infos client -->
    <div class="vue-grille">

        <!-- Colonne gauche -->
        <div>
            <div class="admin-section">
                <h3 class="admin-section-titre">
                    <i class="fa-solid fa-user"></i> Informations personnelles
                </h3>

                <div class="client-avatar-bloc">
                    <div class="client-avatar">
                        <?= strtoupper(substr($client['nom'], 0, 1)) ?>
                    </div>
                    <div>
                        <div class="client-nom"><?= $client['nom'] ?></div>
                        <div class="client-role">Client</div>
                    </div>
                </div>

                <div class="info-liste">
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fa-solid fa-envelope"></i> Email
                        </div>
                        <div class="info-valeur"><?= $client['email'] ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fa-solid fa-phone"></i> Telephone
                        </div>
                        <div class="info-valeur">
                            <?= $client['telephone'] ? $client['telephone'] : 'Non renseigné' ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fa-solid fa-location-dot"></i> Adresse
                        </div>
                        <div class="info-valeur">
                            <?= $client['adresse'] ? $client['adresse'] : 'Non renseignée' ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fa-solid fa-calendar"></i> Inscrit le
                        </div>
                        <div class="info-valeur">
                            <?= date('d/m/Y', strtotime($client['date_inscription'])) ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Dossier -->
            <div class="admin-section">
                <h3 class="admin-section-titre">
                    <i class="fa-solid fa-folder"></i> Dossier Client
                </h3>

                <?php if($dossier): ?>
                    <div class="info-liste">
                        <div class="info-item">
                            <div class="info-label">Agent responsable</div>
                            <div class="info-valeur"><?= $dossier['nom_agent'] ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Date ouverture</div>
                            <div class="info-valeur">
                                <?= date('d/m/Y', strtotime($dossier['date_ouverture'])) ?>
                            </div>
                        </div>
                    </div>
                    <a href="/golden_immo/modules/dossiers/view.php?id=<?= $dossier['id_dossier'] ?>"
                       class="bouton bouton-info">
                        <i class="fa-solid fa-eye"></i> Voir le dossier
                    </a>
                <?php else: ?>
                    <div class="alerte alerte-info">Aucun dossier ouvert pour ce client.</div>
                    <a href="/golden_immo/modules/dossiers/create.php?id_client=<?= $id_client ?>"
                       class="bouton bouton-primaire">
                        <i class="fa-solid fa-plus"></i> Ouvrir un dossier
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Colonne droite -->
        <div>

            <!-- Visites -->
            <div class="admin-section">
                <h3 class="admin-section-titre">
                    <i class="fa-solid fa-calendar-days"></i> Visites
                    <span class="compteur-badge"><?= count($visites) ?></span>
                </h3>

                <?php if(count($visites) > 0): ?>
                    <table class="tableau">
                        <thead>
                            <tr>
                                <th>Bien</th>
                                <th>Date</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($visites as $visite): ?>
                                <tr>
                                    <td><?= $visite['type_bien'] ?> — <?= $visite['ville'] ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($visite['date_heure'])) ?></td>
                                    <td>
                                        <span class="statut-badge statut-<?= $visite['statut'] ?>">
                                            <?= ucfirst($visite['statut']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="alerte alerte-info">Aucune visite effectuée.</div>
                <?php endif; ?>
            </div>

            <!-- Contrats -->
            <div class="admin-section">
                <h3 class="admin-section-titre">
                    <i class="fa-solid fa-file-contract"></i> Contrats
                    <span class="compteur-badge"><?= count($contrats) ?></span>
                </h3>

                <?php if(count($contrats) > 0): ?>
                    <table class="tableau">
                        <thead>
                            <tr>
                                <th>Bien</th>
                                <th>Type</th>
                                <th>Date</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($contrats as $contrat): ?>
                                <tr>
                                    <td><?= $contrat['type_bien'] ?> — <?= $contrat['ville'] ?></td>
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
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="alerte alerte-info">Aucun contrat signé.</div>
                <?php endif; ?>
            </div>

        </div>
    </div>

</div>

<?php require_once '../../includes/admin/footer.php'; ?>