<?php
session_start();
$titre    = "Etablir un Contrat";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

if($_SESSION['role'] != 'agent' && $_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

// Récupérer les clients
$stmt_clients = $pdo->query("SELECT id_utilisateur, nom FROM utilisateurs WHERE role = 'client' ORDER BY nom");
$clients      = $stmt_clients->fetchAll();

// Récupérer les biens disponibles
$stmt_biens = $pdo->query("SELECT id_bien, type_bien, ville, type_contrat, prix FROM biens WHERE statut = 'disponible' ORDER BY type_bien");
$biens      = $stmt_biens->fetchAll();

// Récupérer les dossiers
$stmt_dossiers = $pdo->query("SELECT d.id_dossier, u.nom as nom_client FROM dossiers d JOIN utilisateurs u ON d.id_client = u.id_utilisateur ORDER BY u.nom");
$dossiers      = $stmt_dossiers->fetchAll();

$erreur = "";

if(isset($_POST['btn']) && $_POST['btn'] == "Etablir"){

    $id_client    = $_POST['id_client'];
    $id_bien      = $_POST['id_bien'];
    $type_contrat = $_POST['type_contrat'];
    $id_dossier   = $_POST['id_dossier'] != "" ? $_POST['id_dossier'] : null;
    $date         = date('Y-m-d');

    if($id_client == "" || $id_bien == "" || $type_contrat == ""){
        $erreur = "Veuillez remplir tous les champs obligatoires !";

    }else{

        // Créer le contrat
        $stmt = $pdo->prepare("INSERT INTO contrats (type_contrat, date_creation, statut, id_client, id_bien, id_agent, id_dossier)
                               VALUES (:type_contrat, :date, 'brouillon', :id_client, :id_bien, :id_agent, :id_dossier)");
        $stmt->execute([
            ':type_contrat' => $type_contrat,
            ':date'         => $date,
            ':id_client'    => $id_client,
            ':id_bien'      => $id_bien,
            ':id_agent'     => $_SESSION['id_utilisateur'],
            ':id_dossier'   => $id_dossier
        ]);

        $id_contrat = $pdo->lastInsertId();

        // Créer location ou vente selon le type
        if($type_contrat == 'location'){
            $date_fin = $_POST['date_fin'] != "" ? $_POST['date_fin'] : null;

            $stmt = $pdo->prepare("INSERT INTO locations (id_contrat, date_debut, date_fin, loyer_mensuel, caution)
                                VALUES (:id_contrat, :date_debut, :date_fin, :loyer, :caution)");
            $stmt->execute([
                ':id_contrat'  => $id_contrat,
                ':date_debut'  => $_POST['date_debut'],
                ':date_fin'    => $date_fin,
                ':loyer'       => $_POST['loyer_mensuel'],
                ':caution'     => $_POST['caution']
            ]);
        }else{
            $stmt = $pdo->prepare("INSERT INTO ventes (id_contrat, prix_total, mode_paiement, nombre_versements)
                                   VALUES (:id_contrat, :prix, :mode, :versements)");
            $stmt->execute([
                ':id_contrat'  => $id_contrat,
                ':prix'        => $_POST['prix_total'],
                ':mode'        => $_POST['mode_paiement'],
                ':versements'  => $_POST['nombre_versements']
            ]);
        }

        // Journal
        $stmt_log = $pdo->prepare("INSERT INTO journal_activite (action_ja, details, id_utilisateur)
                                   VALUES (:action, :details, :id)");
        $stmt_log->execute([
            ':action'  => "Etablissement contrat ID: " . $id_contrat,
            ':details' => "Type: " . $type_contrat . " | Client ID: " . $id_client . " | Bien ID: " . $id_bien,
            ':id'      => $_SESSION['id_utilisateur']
        ]);

        header("Location: view.php?id=" . $id_contrat . "&succes=Contrat établi avec succès !");
        exit();
    }
}
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Etablir un Contrat</h1>
            <p class="page-sous-titre">Créer un nouveau contrat de location ou de vente</p>
        </div>
        <a href="index.php" class="bouton bouton-secondaire">
            <i class="fa-solid fa-arrow-left"></i> Retour
        </a>
    </div>

    <?php if($erreur != ""): ?>
        <div class="alerte alerte-danger"><?= $erreur ?></div>
    <?php endif; ?>

    <div class="admin-section">
        <form action="create.php" method="POST" id="form-contrat">

            <h3 class="admin-section-titre">Informations générales</h3>
            <div class="form-grille">

                <div class="champ-groupe">
                    <label>Client *</label>
                    <select name="id_client">
                        <option value="">-- Choisir un client --</option>
                        <?php foreach($clients as $client): ?>
                            <option value="<?= $client['id_utilisateur'] ?>">
                                <?= $client['nom'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="champ-groupe">
                    <label>Bien *</label>
                    <select name="id_bien">
                        <option value="">-- Choisir un bien --</option>
                        <?php foreach($biens as $bien): ?>
                            <option value="<?= $bien['id_bien'] ?>">
                                <?= $bien['type_bien'] ?> — <?= $bien['ville'] ?>
                                (<?= ucfirst($bien['type_contrat']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="champ-groupe">
                    <label>Type de contrat *</label>
                    <select name="type_contrat" id="type-contrat" onchange="afficherChamps()">
                        <option value="">-- Choisir --</option>
                        <option value="location">Location</option>
                        <option value="vente">Vente</option>
                    </select>
                </div>

                <div class="champ-groupe">
                    <label>Dossier lié</label>
                    <select name="id_dossier">
                        <option value="">-- Aucun dossier --</option>
                        <?php foreach($dossiers as $dossier): ?>
                            <option value="<?= $dossier['id_dossier'] ?>">
                                DOS-<?= str_pad($dossier['id_dossier'], 4, '0', STR_PAD_LEFT) ?>
                                — <?= $dossier['nom_client'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

            </div>

            <!-- Champs Location -->
            <div id="champs-location" class="champs-contrat">
                <h3 class="admin-section-titre">Details Location</h3>
                <div class="form-grille">
                    <div class="champ-groupe">
                        <label>Date de debut *</label>
                        <input type="date" name="date_debut" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="champ-groupe">
                        <label>Date de fin</label>
                        <input type="date" name="date_fin">
                    </div>
                    <div class="champ-groupe">
                        <label>Loyer mensuel (FCFA) *</label>
                        <input type="number" name="loyer_mensuel" placeholder="Ex: 150000">
                    </div>
                    <div class="champ-groupe">
                        <label>Caution (FCFA) *</label>
                        <input type="number" name="caution" placeholder="Ex: 300000">
                    </div>
                </div>
            </div>

            <!-- Champs Vente -->
            <div id="champs-vente" class="champs-contrat">
                <h3 class="admin-section-titre">Details Vente</h3>
                <div class="form-grille">
                    <div class="champ-groupe">
                        <label>Prix total (FCFA)</label>
                        <input type="number" name="prix_total" placeholder="Ex: 25000000">
                    </div>
                    <div class="champ-groupe">
                        <label>Mode de paiement</label>
                        <select name="mode_paiement">
                            <option value="">-- Choisir --</option>
                            <option value="comptant">Comptant</option>
                            <option value="versements">Versements</option>
                            <option value="credit">Credit bancaire</option>
                        </select>
                    </div>
                    <div class="champ-groupe">
                        <label>Nombre de versements</label>
                        <input type="number" name="nombre_versements" value="1" min="1">
                    </div>
                </div>
            </div>

            <div class="form-boutons">
                <input type="submit" name="btn" value="Etablir"
                       class="bouton bouton-primaire">
                <a href="index.php" class="bouton bouton-secondaire">Annuler</a>
            </div>

        </form>
    </div>

</div>

<script>
// Afficher les champs selon le type de contrat
function afficherChamps() {
    var type           = document.getElementById('type-contrat').value;
    var champsLocation = document.getElementById('champs-location');
    var champsVente    = document.getElementById('champs-vente');

    champsLocation.style.display = 'none';
    champsVente.style.display    = 'none';

    if(type === 'location'){
        champsLocation.style.display = 'block';
    }else if(type === 'vente'){
        champsVente.style.display = 'block';
    }
}

// Cacher les champs au chargement
document.getElementById('champs-location').style.display = 'none';
document.getElementById('champs-vente').style.display    = 'none';
</script>

<?php require_once '../../includes/admin/footer.php'; ?>