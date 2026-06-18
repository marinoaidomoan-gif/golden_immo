<?php
$nom  = $_SESSION['nom'];
$role = $_SESSION['role'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Golden Immo — <?= isset($titre) ? $titre : 'Dashboard' ?></title>
    <link rel="stylesheet" href="/golden_immo/assets/css/style.css">
    <link rel="stylesheet" href="/golden_immo/assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="admin-body">

<!-- HEADER ADMIN -->
<header class="admin-header">
    <div class="admin-header-gauche">
        <!-- Bouton toggle sidebar mobile -->
        <button class="sidebar-toggle" onclick="toggleSidebar()">☰</button>
        <a href="/golden_immo/dashboard.php" class="admin-logo">Golden Immo</a>
    </div>

    <div class="admin-header-droite">
        <!-- Nom et rôle -->
        <div class="admin-profil">
            <div class="admin-profil-avatar">
                <?= strtoupper(substr($nom, 0, 1)) ?>
            </div>
            <div>
                <div class="admin-profil-nom"><?= $nom ?></div>
                <div class="admin-profil-role"><?= ucfirst($role) ?></div>
            </div>
        </div>

        <!-- Déconnexion -->
        <a href="/golden_immo/auth/logout.php" class="bouton bouton-danger" style="font-size:13px; padding:8px 15px;">
            Déconnexion
        </a>
    </div>
</header>

<!-- LAYOUT ADMIN -->
<div class="admin-layout">