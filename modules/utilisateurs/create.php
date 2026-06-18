<?php
session_start();
$titre    = "Ajouter un Utilisateur";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

if($_SESSION['role'] != 'administrateur'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

$nom       = "";
$email     = "";
$telephone = "";
$adresse   = "";
$role      = "";
$erreur    = "";

if(isset($_POST['btn']) && $_POST['btn'] == "Ajouter"){

    $nom       = $_POST['nom'];
    $email     = $_POST['email'];
    $telephone = $_POST['telephone'];
    $adresse   = $_POST['adresse'];
    $role      = $_POST['role'];
    $pwd       = $_POST['mot_de_passe'];
    $matricule = $_POST['matricule'] ?? '';

    if($nom == "" || $email == "" || $role == "" || $pwd == ""){
        $erreur = "Veuillez remplir tous les champs obligatoires !";

    }else{

        $stmt = $pdo->prepare("SELECT id_utilisateur FROM utilisateurs WHERE email = :email");
        $stmt->execute([':email' => $email]);

        if($stmt->rowCount() != 0){
            $erreur = "Cet email est déjà utilisé !";

        }else{

            $pwd_hash = password_hash($pwd, PASSWORD_DEFAULT);
            $date     = date('Y-m-d');

            $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom, email, mot_de_passe, telephone, adresse, role, date_inscription)
                                   VALUES (:nom, :email, :mot_de_passe, :telephone, :adresse, :role, :date)");
            $stmt->execute([
                ':nom'          => $nom,
                ':email'        => $email,
                ':mot_de_passe' => $pwd_hash,
                ':telephone'    => $telephone,
                ':adresse'      => $adresse,
                ':role'         => $role,
                ':date'         => $date
            ]);

            $id_utilisateur = $pdo->lastInsertId();

            // Si agent → créer dans agents_immobiliers
            if($role == 'agent' && $matricule != ''){
                $stmt = $pdo->prepare("INSERT INTO agents_immobiliers (id_agent, matricule, date_embauche)
                                       VALUES (:id, :matricule, :date)");
                $stmt->execute([
                    ':id'        => $id_utilisateur,
                    ':matricule' => $matricule,
                    ':date'      => $date
                ]);
            }

            // Journal
            $stmt_log = $pdo->prepare("INSERT INTO journal_activite (action_ja, details, id_utilisateur)
                                       VALUES (:action, :details, :id)");
            $stmt_log->execute([
                ':action'  => "Creation utilisateur : " . $nom,
                ':details' => "Role: " . $role . " | Email: " . $email,
                ':id'      => $_SESSION['id_utilisateur']
            ]);

            header("Location: index.php?succes=Utilisateur ajouté avec succès !");
            exit();
        }
    }
}
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Ajouter un Utilisateur</h1>
            <p class="page-sous-titre">Créer un nouveau compte utilisateur</p>
        </div>
        <a href="index.php" class="bouton bouton-secondaire">
            <i class="fa-solid fa-arrow-left"></i> Retour
        </a>
    </div>

    <?php if($erreur != ""): ?>
        <div class="alerte alerte-danger"><?= $erreur ?></div>
    <?php endif; ?>

    <div class="admin-section">
        <form action="create.php" method="POST" id="form-utilisateur">

            <h3 class="admin-section-titre">Informations personnelles</h3>
            <div class="form-grille">

                <div class="champ-groupe">
                    <label>Nom complet *</label>
                    <input type="text" name="nom"
                           placeholder="Ex: Jean Dupont"
                           value="<?= $nom ?>">
                </div>

                <div class="champ-groupe">
                    <label>Email *</label>
                    <input type="email" name="email"
                           placeholder="Ex: jean@email.com"
                           value="<?= $email ?>">
                </div>

                <div class="champ-groupe">
                    <label>Telephone</label>
                    <input type="text" name="telephone"
                           placeholder="Ex: +229 00 00 00 00"
                           value="<?= $telephone ?>">
                </div>

                <div class="champ-groupe">
                    <label>Adresse</label>
                    <input type="text" name="adresse"
                           placeholder="Ex: Cotonou, Bénin"
                           value="<?= $adresse ?>">
                </div>

                <div class="champ-groupe">
                    <label>Role *</label>
                    <select name="role" id="select-role" onchange="afficherMatricule()">
                        <option value="">-- Choisir un role --</option>
                        <option value="administrateur" <?= $role == 'administrateur' ? 'selected' : '' ?>>Administrateur</option>
                        <option value="manager"        <?= $role == 'manager'        ? 'selected' : '' ?>>Manager</option>
                        <option value="agent"          <?= $role == 'agent'          ? 'selected' : '' ?>>Agent Immobilier</option>
                        <option value="proprietaire"   <?= $role == 'proprietaire'   ? 'selected' : '' ?>>Propriétaire</option>
                        <option value="client"         <?= $role == 'client'         ? 'selected' : '' ?>>Client</option>
                    </select>
                </div>

                <div class="champ-groupe">
                    <label>Mot de passe *</label>
                    <input type="password" name="mot_de_passe"
                           placeholder="Minimum 6 caractères">
                </div>

            </div>

            <!-- Champ matricule pour agent -->
            <div id="champ-matricule" class="champs-contrat">
                <h3 class="admin-section-titre">Informations Agent</h3>
                <div class="form-grille">
                    <div class="champ-groupe">
                        <label>Matricule</label>
                        <input type="text" name="matricule"
                               placeholder="Ex: AGT-002">
                    </div>
                </div>
            </div>

            <div class="form-boutons">
                <input type="submit" name="btn" value="Ajouter"
                       class="bouton bouton-primaire">
                <a href="index.php" class="bouton bouton-secondaire">Annuler</a>
            </div>

        </form>
    </div>

</div>

<script>
function afficherMatricule() {
    var role      = document.getElementById('select-role').value;
    var matricule = document.getElementById('champ-matricule');
    matricule.style.display = role === 'agent' ? 'block' : 'none';
}
document.getElementById('champ-matricule').style.display = 'none';
</script>

<?php require_once '../../includes/admin/footer.php'; ?>