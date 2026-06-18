<?php
session_start();
$titre    = "Demande de Visite";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

// Réservé aux clients
if($_SESSION['role'] != 'client'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

if(!isset($_GET['id_bien'])){
    header("Location: /golden_immo/biens.php");
    exit();
}

$id_bien = $_GET['id_bien'];

// Récupérer le bien
$stmt = $pdo->prepare("SELECT * FROM biens WHERE id_bien = :id AND statut = 'disponible'");
$stmt->execute([':id' => $id_bien]);

if($stmt->rowCount() == 0){
    header("Location: /golden_immo/biens.php");
    exit();
}

$bien   = $stmt->fetch();
$erreur = "";

if(isset($_POST['btn']) && $_POST['btn'] == "Envoyer"){

    $message = $_POST['message'];
    $date    = date('Y-m-d');

    $stmt = $pdo->prepare("INSERT INTO demandes_visite (date_demande, message, statut, id_client, id_bien)
                           VALUES (:date, :message, 'en_attente', :id_client, :id_bien)");
    $stmt->execute([
        ':date'      => $date,
        ':message'   => $message,
        ':id_client' => $_SESSION['id_utilisateur'],
        ':id_bien'   => $id_bien
    ]);

    // Journal
    $stmt_log = $pdo->prepare("INSERT INTO journal_activite (action_ja, details, id_utilisateur)
                               VALUES (:action, :details, :id)");
    $stmt_log->execute([
        ':action'  => "Demande de visite bien ID: " . $id_bien,
        ':details' => "Client ID: " . $_SESSION['id_utilisateur'],
        ':id'      => $_SESSION['id_utilisateur']
    ]);

    header("Location: index.php?succes=Demande de visite envoyée avec succès !");
    exit();
}
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Demande de Visite</h1>
            <p class="page-sous-titre">Faites une demande pour visiter ce bien</p>
        </div>
        <a href="/golden_immo/bien-detail.php?id=<?= $id_bien ?>" class="bouton bouton-secondaire">
            <i class="fa-solid fa-arrow-left"></i> Retour
        </a>
    </div>

    <?php if($erreur != ""): ?>
        <div class="alerte alerte-danger"><?= $erreur ?></div>
    <?php endif; ?>

    <div class="vue-grille">

        <!-- Infos bien -->
        <div class="admin-section">
            <h3 class="admin-section-titre">
                <i class="fa-solid fa-house"></i> Bien concerné
            </h3>
            <div class="info-liste">
                <div class="info-item">
                    <div class="info-label">Type</div>
                    <div class="info-valeur"><?= $bien['type_bien'] ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Adresse</div>
                    <div class="info-valeur"><?= $bien['adresse'] ?>, <?= $bien['ville'] ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Prix</div>
                    <div class="info-valeur">
                        <?= number_format($bien['prix'], 0, ',', ' ') ?> FCFA
                        <?= $bien['type_contrat'] == 'location' ? '/mois' : '' ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Formulaire demande -->
        <div class="admin-section">
            <h3 class="admin-section-titre">
                <i class="fa-solid fa-pen"></i> Votre demande
            </h3>
            <form action="demande.php?id_bien=<?= $id_bien ?>" method="POST">

                <div class="champ-groupe">
                    <label>Message (optionnel)</label>
                    <textarea name="message" rows="5"
                              placeholder="Précisez vos disponibilités ou posez vos questions..."></textarea>
                </div>

                <div class="form-boutons">
                    <input type="submit" name="btn" value="Envoyer"
                           class="bouton bouton-primaire">
                </div>

            </form>
        </div>

    </div>
</div>

<?php require_once '../../includes/admin/footer.php'; ?>