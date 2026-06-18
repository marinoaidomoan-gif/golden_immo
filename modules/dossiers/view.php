<?php
session_start();
$titre    = "Détail Dossier";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

if(!isset($_GET['id'])){
    header("Location: index.php");
    exit();
}

$id_dossier = $_GET['id'];

// Récupérer le dossier
$stmt = $pdo->prepare("SELECT d.*, 
                        c.nom as nom_client, c.email as email_client, c.telephone as tel_client,
                        a.nom as nom_agent
                        FROM dossiers d
                        JOIN utilisateurs c ON d.id_client = c.id_utilisateur
                        JOIN utilisateurs a ON d.id_agent = a.id_utilisateur
                        WHERE d.id_dossier = :id");
$stmt->execute([':id' => $id_dossier]);

if($stmt->rowCount() == 0){
    header("Location: index.php?erreur=Dossier introuvable !");
    exit();
}

$dossier = $stmt->fetch();

// Vérifier accès client
if($_SESSION['role'] == 'client' && $dossier['id_client'] != $_SESSION['id_utilisateur']){
    header("Location: index.php");
    exit();
}

// Récupérer les notes
$stmt_notes = $pdo->prepare("SELECT * FROM notes_dossier WHERE id_dossier = :id ORDER BY date_note DESC");
$stmt_notes->execute([':id' => $id_dossier]);
$notes = $stmt_notes->fetchAll();

$erreur = "";
$succes = isset($_GET['succes']) ? $_GET['succes'] : "";

// Ajouter une note
if(isset($_POST['btn']) && $_POST['btn'] == "Ajouter"){

    $note = $_POST['note'];

    if($note == ""){
        $erreur = "La note ne peut pas être vide !";
    }else{

        $stmt = $pdo->prepare("INSERT INTO notes_dossier (id_dossier, note) VALUES (:id_dossier, :note)");
        $stmt->execute([':id_dossier' => $id_dossier, ':note' => $note]);

        // Journal
        $stmt_log = $pdo->prepare("INSERT INTO journal_activite (action_ja, details, id_utilisateur)
                                   VALUES (:action, :details, :id)");
        $stmt_log->execute([
            ':action'  => "Ajout note dossier ID: " . $id_dossier,
            ':details' => substr($note, 0, 100),
            ':id'      => $_SESSION['id_utilisateur']
        ]);

        header("Location: view.php?id=" . $id_dossier . "&succes=Note ajoutée avec succès !");
        exit();
    }
}
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">
                Dossier DOS-<?= str_pad($dossier['id_dossier'], 4, '0', STR_PAD_LEFT) ?>
            </h1>
            <p class="page-sous-titre">Ouvert le <?= date('d/m/Y', strtotime($dossier['date_ouverture'])) ?></p>
        </div>
        <a href="index.php" class="bouton bouton-secondaire">
            <i class="fa-solid fa-arrow-left"></i> Retour
        </a>
    </div>

    <?php if($succes != ""): ?>
        <div class="alerte alerte-succes"><?= $succes ?></div>
    <?php endif; ?>

    <?php if($erreur != ""): ?>
        <div class="alerte alerte-danger"><?= $erreur ?></div>
    <?php endif; ?>

    <div class="vue-grille">

        <!-- Colonne gauche : Infos -->
        <div>
            <div class="admin-section">
                <h3 class="admin-section-titre">
                    <i class="fa-solid fa-folder"></i> Informations
                </h3>

                <div class="info-liste">
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fa-solid fa-user"></i> Client
                        </div>
                        <div class="info-valeur"><?= $dossier['nom_client'] ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fa-solid fa-envelope"></i> Email
                        </div>
                        <div class="info-valeur"><?= $dossier['email_client'] ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fa-solid fa-phone"></i> Telephone
                        </div>
                        <div class="info-valeur">
                            <?= $dossier['tel_client'] ? $dossier['tel_client'] : 'Non renseigné' ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fa-solid fa-user-tie"></i> Agent responsable
                        </div>
                        <div class="info-valeur"><?= $dossier['nom_agent'] ?></div>
                    </div>
                </div>
            </div>

            <!-- Ajouter une note -->
            <?php if($_SESSION['role'] == 'agent' || $_SESSION['role'] == 'administrateur'): ?>
                <div class="admin-section">
                    <h3 class="admin-section-titre">
                        <i class="fa-solid fa-pen"></i> Ajouter une note
                    </h3>
                    <form action="view.php?id=<?= $id_dossier ?>" method="POST">
                        <div class="champ-groupe">
                            <label>Note</label>
                            <textarea name="note" rows="4"
                                      placeholder="Saisissez votre note ici..."></textarea>
                        </div>
                        <div class="form-boutons">
                            <input type="submit" name="btn" value="Ajouter"
                                   class="bouton bouton-primaire">
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        </div>

        <!-- Colonne droite : Notes -->
        <div>
            <div class="admin-section">
                <h3 class="admin-section-titre">
                    <i class="fa-solid fa-notes-medical"></i> Historique des notes
                    <span class="compteur-badge"><?= count($notes) ?></span>
                </h3>

                <?php if(count($notes) > 0): ?>
                    <div class="notes-liste">
                        <?php foreach($notes as $note): ?>
                            <div class="note-item">
                                <div class="note-entete">
                                    <span class="note-date">
                                        <i class="fa-solid fa-clock"></i>
                                        <?= date('d/m/Y H:i', strtotime($note['date_note'])) ?>
                                    </span>
                                    <?php if($_SESSION['role'] == 'agent' || $_SESSION['role'] == 'administrateur'): ?>
                                        <a href="supprimer_note.php?id=<?= $note['id_note'] ?>&id_dossier=<?= $id_dossier ?>"
                                           class="note-supprimer"
                                           onclick="return confirm('Supprimer cette note ?')">
                                            <i class="fa-solid fa-trash"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                                <div class="note-contenu"><?= nl2br($note['note']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                <?php else: ?>
                    <div class="alerte alerte-info">Aucune note pour ce dossier.</div>
                <?php endif; ?>

            </div>
        </div>

    </div>
</div>

<?php require_once '../../includes/admin/footer.php'; ?>