<?php
session_start();
$titre    = "Planifier une Visite";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

// Réservé aux agents et admins
if($_SESSION['role'] != 'agent' && $_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

// Récupérer les demandes en attente
$stmt_demandes = $pdo->query("SELECT dv.*, c.nom as nom_client, b.type_bien, b.ville
                               FROM demandes_visite dv
                               JOIN utilisateurs c ON dv.id_client = c.id_utilisateur
                               JOIN biens b ON dv.id_bien = b.id_bien
                               WHERE dv.statut = 'en_attente'
                               ORDER BY dv.date_demande ASC");
$demandes = $stmt_demandes->fetchAll();

// Récupérer les clients
$stmt_clients = $pdo->query("SELECT id_utilisateur, nom FROM utilisateurs WHERE role = 'client' ORDER BY nom");
$clients      = $stmt_clients->fetchAll();

// Récupérer les biens disponibles
$stmt_biens = $pdo->query("SELECT id_bien, type_bien, ville FROM biens WHERE statut = 'disponible' ORDER BY type_bien");
$biens      = $stmt_biens->fetchAll();

$erreur = "";

if(isset($_POST['btn']) && $_POST['btn'] == "Planifier"){

    $id_client     = $_POST['id_client'];
    $id_bien       = $_POST['id_bien'];
    $date_heure    = $_POST['date_heure'];
    $duree_minutes = $_POST['duree_minutes'];
    $id_demande    = $_POST['id_demande'] != "" ? $_POST['id_demande'] : null;

    if($id_client == "" || $id_bien == "" || $date_heure == ""){
        $erreur = "Veuillez remplir tous les champs obligatoires !";

    }else{

        $stmt = $pdo->prepare("INSERT INTO visites (date_heure, duree_minutes, statut, id_demande, id_agent, id_client, id_bien)
                               VALUES (:date_heure, :duree, 'planifiee', :id_demande, :id_agent, :id_client, :id_bien)");
        $stmt->execute([
            ':date_heure'  => $date_heure,
            ':duree'       => $duree_minutes,
            ':id_demande'  => $id_demande,
            ':id_agent'    => $_SESSION['id_utilisateur'],
            ':id_client'   => $id_client,
            ':id_bien'     => $id_bien
        ]);

        // Mettre à jour le statut de la demande si liée
        if($id_demande){
            $stmt = $pdo->prepare("UPDATE demandes_visite SET statut = 'acceptee' WHERE id_demande = :id");
            $stmt->execute([':id' => $id_demande]);
        }

        // Journal
        $stmt_log = $pdo->prepare("INSERT INTO journal_activite (action_ja, details, id_utilisateur)
                                   VALUES (:action, :details, :id)");
        $stmt_log->execute([
            ':action'  => "Planification visite",
            ':details' => "Client ID: " . $id_client . " | Bien ID: " . $id_bien . " | Date: " . $date_heure,
            ':id'      => $_SESSION['id_utilisateur']
        ]);

        header("Location: index.php?succes=Visite planifiée avec succès !");
        exit();
    }
}
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Planifier une Visite</h1>
            <p class="page-sous-titre">Organisez une visite pour un client</p>
        </div>
        <a href="index.php" class="bouton bouton-secondaire">
            <i class="fa-solid fa-arrow-left"></i> Retour
        </a>
    </div>

    <?php if($erreur != ""): ?>
        <div class="alerte alerte-danger"><?= $erreur ?></div>
    <?php endif; ?>

    <!-- Demandes en attente -->
    <?php if(count($demandes) > 0): ?>
        <div class="admin-section">
            <h3 class="admin-section-titre">
                <i class="fa-solid fa-bell"></i> Demandes en attente
                <span class="compteur-badge"><?= count($demandes) ?></span>
            </h3>
            <table class="tableau">
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>Bien</th>
                        <th>Date demande</th>
                        <th>Message</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($demandes as $demande): ?>
                        <tr>
                            <td><?= $demande['nom_client'] ?></td>
                            <td><?= $demande['type_bien'] ?> — <?= $demande['ville'] ?></td>
                            <td><?= date('d/m/Y', strtotime($demande['date_demande'])) ?></td>
                            <td><?= $demande['message'] ? substr($demande['message'], 0, 50) . '...' : 'Aucun message' ?></td>
                            <td>
                                <a href="planifier.php?id_demande=<?= $demande['id_demande'] ?>&id_client=<?= $demande['id_client'] ?>&id_bien=<?= $demande['id_bien'] ?>"
                                   class="bouton bouton-primaire bouton-sm">
                                    <i class="fa-solid fa-calendar-plus"></i> Planifier
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <!-- Formulaire planification -->
    <div class="admin-section">
        <h3 class="admin-section-titre">
            <i class="fa-solid fa-calendar-plus"></i> Nouvelle visite
        </h3>
        <form action="planifier.php" method="POST">

            <input type="hidden" name="id_demande"
                   value="<?= isset($_GET['id_demande']) ? $_GET['id_demande'] : '' ?>">

            <div class="form-grille">

                <div class="champ-groupe">
                    <label>Client *</label>
                    <select name="id_client">
                        <option value="">-- Choisir un client --</option>
                        <?php foreach($clients as $client): ?>
                            <option value="<?= $client['id_utilisateur'] ?>"
                                <?= isset($_GET['id_client']) && $_GET['id_client'] == $client['id_utilisateur'] ? 'selected' : '' ?>>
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
                            <option value="<?= $bien['id_bien'] ?>"
                                <?= isset($_GET['id_bien']) && $_GET['id_bien'] == $bien['id_bien'] ? 'selected' : '' ?>>
                                <?= $bien['type_bien'] ?> — <?= $bien['ville'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="champ-groupe">
                    <label>Date et Heure *</label>
                    <input type="datetime-local" name="date_heure">
                </div>

                <div class="champ-groupe">
                    <label>Durée (minutes)</label>
                    <select name="duree_minutes">
                        <option value="30">30 minutes</option>
                        <option value="45">45 minutes</option>
                        <option value="60" selected>1 heure</option>
                        <option value="90">1h30</option>
                        <option value="120">2 heures</option>
                    </select>
                </div>

            </div>

            <div class="form-boutons">
                <input type="submit" name="btn" value="Planifier"
                       class="bouton bouton-primaire">
                <a href="index.php" class="bouton bouton-secondaire">Annuler</a>
            </div>

        </form>
    </div>

</div>

<?php require_once '../../includes/admin/footer.php'; ?>