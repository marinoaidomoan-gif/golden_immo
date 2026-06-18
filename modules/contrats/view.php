<?php
session_start();
$titre    = "Detail Contrat";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

if(!isset($_GET['id'])){
    header("Location: index.php");
    exit();
}

$id_contrat = $_GET['id'];

// Récupérer le contrat
$stmt = $pdo->prepare("SELECT c.*,
                        b.type_bien, b.ville, b.adresse, b.prix, b.superficie,
                        cl.nom as nom_client, cl.email as email_client, cl.telephone as tel_client,
                        a.nom as nom_agent
                        FROM contrats c
                        JOIN biens b ON c.id_bien = b.id_bien
                        JOIN utilisateurs cl ON c.id_client = cl.id_utilisateur
                        JOIN utilisateurs a ON c.id_agent = a.id_utilisateur
                        WHERE c.id_contrat = :id");
$stmt->execute([':id' => $id_contrat]);

if($stmt->rowCount() == 0){
    header("Location: index.php?erreur=Contrat introuvable !");
    exit();
}

$contrat = $stmt->fetch();

// Vérifier accès client
if($_SESSION['role'] == 'client' && $contrat['id_client'] != $_SESSION['id_utilisateur']){
    header("Location: index.php");
    exit();
}

// Récupérer les détails location ou vente
$details = null;
if($contrat['type_contrat'] == 'location'){
    $stmt_details = $pdo->prepare("SELECT * FROM locations WHERE id_contrat = :id");
    $stmt_details->execute([':id' => $id_contrat]);
    $details = $stmt_details->fetch();
}else{
    $stmt_details = $pdo->prepare("SELECT * FROM ventes WHERE id_contrat = :id");
    $stmt_details->execute([':id' => $id_contrat]);
    $details = $stmt_details->fetch();
}

// Récupérer les paiements
$stmt_paiements = $pdo->prepare("SELECT * FROM paiements WHERE id_contrat = :id ORDER BY date_paiement DESC");
$stmt_paiements->execute([':id' => $id_contrat]);
$paiements = $stmt_paiements->fetchAll();

$succes = isset($_GET['succes']) ? $_GET['succes'] : "";
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">
                Contrat CON-<?= str_pad($contrat['id_contrat'], 4, '0', STR_PAD_LEFT) ?>
            </h1>
            <p class="page-sous-titre">
                Créé le <?= date('d/m/Y', strtotime($contrat['date_creation'])) ?>
            </p>
        </div>
        <div class="entete-actions">
            <?php if($contrat['statut'] == 'brouillon' && $_SESSION['role'] == 'manager'): ?>
                <a href="valider.php?id=<?= $id_contrat ?>"
                class="bouton bouton-succes">
                    <i class="fa-solid fa-check"></i> Valider
                </a>
            <?php endif; ?>
            <?php if($contrat['statut'] == 'valide' && $_SESSION['role'] == 'client'): ?>
                <a href="signer.php?id=<?= $id_contrat ?>"
                class="bouton bouton-primaire">
                    <i class="fa-solid fa-pen-to-square"></i> Signer
                </a>
            <?php endif; ?>
            <?php if($contrat['statut'] == 'signe' && ($_SESSION['role'] == 'agent' || $_SESSION['role'] == 'manager')): ?>
                <a href="resilier.php?id=<?= $id_contrat ?>"
                   class="bouton bouton-danger"
                   onclick="return confirm('Résilier ce contrat ?')">
                    <i class="fa-solid fa-ban"></i> Résilier
                </a>
            <?php endif; ?>
            <a href="index.php" class="bouton bouton-secondaire">
                <i class="fa-solid fa-arrow-left"></i> Retour
            </a>
        </div>
    </div>

    <?php if($succes != ""): ?>
        <div class="alerte alerte-succes"><?= $succes ?></div>
    <?php endif; ?>

    <div class="vue-grille">

        <!-- Colonne gauche -->
        <div>

            <!-- Infos contrat -->
            <div class="admin-section">
                <h3 class="admin-section-titre">
                    <i class="fa-solid fa-file-contract"></i> Informations contrat
                </h3>
                <div class="info-liste">
                    <div class="info-item">
                        <div class="info-label">Statut</div>
                        <div class="info-valeur">
                            <span class="statut-badge statut-<?= $contrat['statut'] ?>">
                                <?= ucfirst($contrat['statut']) ?>
                            </span>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Type</div>
                        <div class="info-valeur">
                            <span class="bien-badge <?= $contrat['type_contrat'] == 'location' ? 'badge-location' : 'badge-vente' ?>">
                                <?= ucfirst($contrat['type_contrat']) ?>
                            </span>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Date creation</div>
                        <div class="info-valeur"><?= date('d/m/Y', strtotime($contrat['date_creation'])) ?></div>
                    </div>
                    <?php if($contrat['date_signature']): ?>
                        <div class="info-item">
                            <div class="info-label">Date signature</div>
                            <div class="info-valeur"><?= date('d/m/Y', strtotime($contrat['date_signature'])) ?></div>
                        </div>
                    <?php endif; ?>
                    <div class="info-item">
                        <div class="info-label">Agent</div>
                        <div class="info-valeur"><?= $contrat['nom_agent'] ?></div>
                    </div>
                </div>
            </div>

            <!-- Details location/vente -->
            <?php if($details): ?>
                <div class="admin-section">
                    <h3 class="admin-section-titre">
                        <i class="fa-solid fa-money-bill"></i> Details
                        <?= $contrat['type_contrat'] == 'location' ? 'Location' : 'Vente' ?>
                    </h3>
                    <div class="info-liste">
                    <?php if($contrat['type_contrat'] == 'location'): ?>
                        <div class="info-item">
                            <div class="info-label">Date de debut</div>
                            <div class="info-valeur">
                                <?= date('d/m/Y', strtotime($details['date_debut'])) ?>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Date de fin</div>
                            <div class="info-valeur">
                                <?= $details['date_fin'] ? date('d/m/Y', strtotime($details['date_fin'])) : 'Non definie' ?>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Duree</div>
                            <div class="info-valeur">
                                <?php
                                    if($details['date_fin']){
                                        $debut = new DateTime($details['date_debut']);
                                        $fin   = new DateTime($details['date_fin']);
                                        $diff  = $debut->diff($fin);
                                        echo $diff->m + ($diff->y * 12) . " mois";
                                    }else{
                                        echo "Indeterminee";
                                    }
                                ?>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Loyer mensuel</div>
                            <div class="info-valeur">
                                <?= number_format($details['loyer_mensuel'], 0, ',', ' ') ?> FCFA
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Caution</div>
                            <div class="info-valeur">
                                <?= number_format($details['caution'], 0, ',', ' ') ?> FCFA
                            </div>
                        </div>
                    <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

        </div>

        <!-- Colonne droite -->
        <div>

            <!-- Infos client -->
            <?php if($_SESSION['role'] != 'client'): ?>
                <div class="admin-section">
                    <h3 class="admin-section-titre">
                        <i class="fa-solid fa-user"></i> Client
                    </h3>
                    <div class="info-liste">
                        <div class="info-item">
                            <div class="info-label">Nom</div>
                            <div class="info-valeur"><?= $contrat['nom_client'] ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Email</div>
                            <div class="info-valeur"><?= $contrat['email_client'] ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Telephone</div>
                            <div class="info-valeur">
                                <?= $contrat['tel_client'] ? $contrat['tel_client'] : 'Non renseigné' ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Bien -->
            <div class="admin-section">
                <h3 class="admin-section-titre">
                    <i class="fa-solid fa-house"></i> Bien
                </h3>
                <div class="info-liste">
                    <div class="info-item">
                        <div class="info-label">Type</div>
                        <div class="info-valeur"><?= $contrat['type_bien'] ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Adresse</div>
                        <div class="info-valeur"><?= $contrat['adresse'] ?>, <?= $contrat['ville'] ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Superficie</div>
                        <div class="info-valeur"><?= $contrat['superficie'] ?> m²</div>
                    </div>
                </div>
                <a href="/golden_immo/bien-detail.php?id=<?= $contrat['id_bien'] ?>"
                   class="bouton bouton-info">
                    <i class="fa-solid fa-eye"></i> Voir le bien
                </a>
            </div>

            <!-- Paiements -->
            <div class="admin-section">
                <h3 class="admin-section-titre">
                    <i class="fa-solid fa-money-bill-wave"></i> Paiements
                    <span class="compteur-badge"><?= count($paiements) ?></span>
                </h3>
                <?php if(count($paiements) > 0): ?>
                    <table class="tableau">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Montant</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($paiements as $paiement): ?>
                                <tr>
                                    <td><?= date('d/m/Y', strtotime($paiement['date_paiement'])) ?></td>
                                    <td><?= number_format($paiement['montant'], 0, ',', ' ') ?> FCFA</td>
                                    <td>
                                        <span class="statut-badge statut-<?= $paiement['statut'] ?>">
                                            <?= ucfirst($paiement['statut']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="alerte alerte-info">Aucun paiement enregistré.</div>
                <?php endif; ?>

                <?php if($contrat['statut'] == 'signe' && $_SESSION['role'] == 'agent'): ?>
                    <a href="/golden_immo/modules/paiements/create.php?id_contrat=<?= $id_contrat ?>"
                       class="bouton bouton-primaire"
                       style="margin-top:15px;">
                        <i class="fa-solid fa-plus"></i> Enregistrer un paiement
                    </a>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<?php require_once '../../includes/admin/footer.php'; ?>