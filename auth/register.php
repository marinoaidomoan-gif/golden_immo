<?php
session_start();
require_once '../config/database.php';

if(isset($_SESSION['id_utilisateur'])){
    header("Location: ../dashboard.php");
    exit();
}

$nom       = "";
$email     = "";
$telephone = "";
$adresse   = "";
$erreur    = "";
$succes    = "";

if(isset($_POST['btn']) && $_POST['btn'] == "Inscription"){
    $nom       = $_POST['nom'];
    $email     = $_POST['email'];
    $telephone = $_POST['telephone'];
    $adresse   = $_POST['adresse'];
    $pwd       = $_POST['mot_de_passe'];
    $pwd2      = $_POST['mot_de_passe2'];

    if($pwd != $pwd2){
        $erreur = "Les mots de passe ne correspondent pas !";

    }else{
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = :email");
        $stmt->execute([':email' => $email]);

        if($stmt->rowCount() != 0){
            $erreur = "Cet email est déjà utilisé !";
        }else{
            $pwd_hash = password_hash($pwd, PASSWORD_DEFAULT);
            $date     = date('Y-m-d');

            $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom, email, mot_de_passe, telephone, adresse, role, date_inscription)
                                   VALUES (:nom, :email, :mot_de_passe, :telephone, :adresse, 'client', :date)");
            $stmt->execute([
                ':nom'          => $nom,
                ':email'        => $email,
                ':mot_de_passe' => $pwd_hash,
                ':telephone'    => $telephone,
                ':adresse'      => $adresse,
                ':date'         => $date
            ]);

            $succes = "Compte créé avec succès !";
            $nom = $email = $telephone = $adresse = "";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Golden Immo — Inscription</title>
    <link rel="stylesheet" href="/golden_immo/assets/css/style.css">
    <link rel="stylesheet" href="/golden_immo/assets/css/auth.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="auth-body">

<div class="auth-conteneur">

    <!-- Panneau gauche -->
    <div class="auth-panneau-gauche">
        <div class="auth-panneau-contenu">
            <div class="auth-panneau-logo">Golden Immo</div>
            <h2 class="auth-panneau-titre">
                Rejoignez Golden Immo
            </h2>
            <p class="auth-panneau-texte">
                Créez votre compte gratuitement et accédez
                à tous nos biens disponibles à la vente et à la location.
            </p>
            <div class="auth-avantages">
                <div class="auth-avantage">
                    <i class="fa-solid fa-check"></i>
                    Accès à tous nos biens disponibles
                </div>
                <div class="auth-avantage">
                    <i class="fa-solid fa-check"></i>
                    Demande de visite en ligne
                </div>
                <div class="auth-avantage">
                    <i class="fa-solid fa-check"></i>
                    Suivi de votre dossier en temps réel
                </div>
                <div class="auth-avantage">
                    <i class="fa-solid fa-check"></i>
                    Signature de contrat simplifiée
                </div>
            </div>
        </div>
    </div>

    <!-- Panneau droit : Formulaire -->
    <div class="auth-panneau-droit">
        <div class="auth-formulaire-conteneur">

            <div class="auth-formulaire-entete">
                <h1 class="auth-formulaire-titre">Inscription</h1>
                <p class="auth-formulaire-sous-titre">
                    Créez votre compte client gratuitement
                </p>
            </div>

            <?php if($erreur != ""): ?>
                <div class="alerte alerte-danger">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= $erreur ?>
                </div>
            <?php endif; ?>

            <?php if($succes != ""): ?>
                <div class="alerte alerte-succes">
                    <i class="fa-solid fa-circle-check"></i>
                    <?= $succes ?>
                    <a href="login.php" class="auth-lien">Se connecter</a>
                </div>
            <?php endif; ?>

            <form action="register.php" method="POST" class="auth-form">

                <div class="auth-form-grille">

                    <div class="champ-groupe">
                        <label class="auth-label">
                            <i class="fa-solid fa-user"></i> Nom complet *
                        </label>
                        <input type="text" name="nom"
                               class="auth-input"
                               placeholder="Ex: Jean Dupont"
                               value="<?= $nom ?>"
                               required>
                    </div>

                    <div class="champ-groupe">
                        <label class="auth-label">
                            <i class="fa-solid fa-envelope"></i> Email *
                        </label>
                        <input type="email" name="email"
                               class="auth-input"
                               placeholder="votre@email.com"
                               value="<?= $email ?>"
                               required>
                    </div>

                    <div class="champ-groupe">
                        <label class="auth-label">
                            <i class="fa-solid fa-phone"></i> Téléphone
                        </label>
                        <input type="text" name="telephone"
                               class="auth-input"
                               placeholder="Ex: +229 00 00 00 00"
                               value="<?= $telephone ?>">
                    </div>

                    <div class="champ-groupe">
                        <label class="auth-label">
                            <i class="fa-solid fa-location-dot"></i> Adresse
                        </label>
                        <input type="text" name="adresse"
                               class="auth-input"
                               placeholder="Ex: Cotonou, Bénin"
                               value="<?= $adresse ?>">
                    </div>

                    <div class="champ-groupe">
                        <label class="auth-label">
                            <i class="fa-solid fa-lock"></i> Mot de passe *
                        </label>
                        <div class="auth-input-groupe">
                            <input type="password" name="mot_de_passe"
                                   class="auth-input"
                                   placeholder="Minimum 6 caractères"
                                   id="input-pwd"
                                   required>
                            <button type="button" class="auth-voir-pwd"
                                    onclick="togglePwd('input-pwd', this)">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <div class="champ-groupe">
                        <label class="auth-label">
                            <i class="fa-solid fa-lock"></i> Confirmer le mot de passe *
                        </label>
                        <div class="auth-input-groupe">
                            <input type="password" name="mot_de_passe2"
                                   class="auth-input"
                                   placeholder="Répétez le mot de passe"
                                   id="input-pwd2"
                                   required>
                            <button type="button" class="auth-voir-pwd"
                                    onclick="togglePwd('input-pwd2', this)">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>

                </div>

                <input type="submit" name="btn" value="Inscription"
                       class="bouton bouton-primaire bouton-plein auth-bouton">

            </form>

            <div class="auth-liens">
                <span>Déjà un compte ?</span>
                <a href="login.php" class="auth-lien">Se connecter</a>
            </div>

            <div class="auth-retour">
                <a href="/golden_immo/index.php" class="auth-lien-retour">
                    <i class="fa-solid fa-arrow-left"></i> Retour au site
                </a>
            </div>

        </div>
    </div>

</div>

<script src="/golden_immo/assets/js/auth.js"></script>
</body>
</html>