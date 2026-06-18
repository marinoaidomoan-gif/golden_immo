<?php
session_start();
require_once '../config/database.php';

// Si déjà connecté → rediriger
if(isset($_SESSION['id_utilisateur'])){
    header("Location: ../dashboard.php");
    exit();
}

$email        = "";
$erreur       = "";

if(isset($_POST['btn']) && $_POST['btn'] == "Connexion"){
    $email        = $_POST['email'];
    $mot_de_passe = $_POST['mot_de_passe'];

    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = :email");
    $stmt->execute([':email' => $email]);

    if($stmt->rowCount() != 0){
        $user = $stmt->fetch();

        if(password_verify($mot_de_passe, $user['mot_de_passe'])){
            $_SESSION['id_utilisateur'] = $user['id_utilisateur'];
            $_SESSION['nom']            = $user['nom'];
            $_SESSION['role']           = $user['role'];

            header("Location: ../dashboard.php");
            exit();
        }else{
            $erreur = "Mot de passe incorrect !";
        }
    }else{
        $erreur = "Aucun compte trouvé avec cet email !";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Golden Immo — Connexion</title>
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
                Bienvenue sur votre espace immobilier
            </h2>
            <p class="auth-panneau-texte">
                Gérez vos biens, vos clients et vos contrats
                en toute simplicité depuis votre tableau de bord.
            </p>
            <div class="auth-panneau-stats">
                <div class="auth-stat">
                    <div class="auth-stat-nombre">
                        <?php
                            $s = $pdo->query("SELECT COUNT(*) as total FROM biens WHERE statut = 'disponible'");
                            echo $s->fetch()['total'];
                        ?>
                    </div>
                    <div class="auth-stat-label">Biens disponibles</div>
                </div>
                <div class="auth-stat">
                    <div class="auth-stat-nombre">
                        <?php
                            $s = $pdo->query("SELECT COUNT(*) as total FROM utilisateurs WHERE role = 'client'");
                            echo $s->fetch()['total'];
                        ?>
                    </div>
                    <div class="auth-stat-label">Clients satisfaits</div>
                </div>
                <div class="auth-stat">
                    <div class="auth-stat-nombre">
                        <?php
                            $s = $pdo->query("SELECT COUNT(*) as total FROM contrats WHERE statut = 'signe'");
                            echo $s->fetch()['total'];
                        ?>
                    </div>
                    <div class="auth-stat-label">Contrats signés</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Panneau droit : Formulaire -->
    <div class="auth-panneau-droit">
        <div class="auth-formulaire-conteneur">

            <div class="auth-formulaire-entete">
                <h1 class="auth-formulaire-titre">Connexion</h1>
                <p class="auth-formulaire-sous-titre">
                    Connectez-vous à votre espace Golden Immo
                </p>
            </div>

            <?php if($erreur != ""): ?>
                <div class="alerte alerte-danger">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= $erreur ?>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST" class="auth-form">

                <div class="champ-groupe">
                    <label class="auth-label">
                        <i class="fa-solid fa-envelope"></i> Email
                    </label>
                    <input type="email" name="email"
                           class="auth-input"
                           placeholder="votre@email.com"
                           value="<?= $email ?>"
                           required>
                </div>

                <div class="champ-groupe">
                    <label class="auth-label">
                        <i class="fa-solid fa-lock"></i> Mot de passe
                    </label>
                    <div class="auth-input-groupe">
                        <input type="password" name="mot_de_passe"
                               class="auth-input"
                               placeholder="••••••••"
                               id="input-pwd"
                               required>
                        <button type="button" class="auth-voir-pwd"
                                onclick="togglePwd('input-pwd', this)">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                </div>

                <input type="submit" name="btn" value="Connexion"
                       class="bouton bouton-primaire bouton-plein auth-bouton">

            </form>

            <div class="auth-liens">
                <span>Pas encore de compte ?</span>
                <a href="register.php" class="auth-lien">S'inscrire</a>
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