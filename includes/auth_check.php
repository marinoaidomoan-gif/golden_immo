<?php
// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_utilisateur'])){
    header("Location: " . $base_url . "auth/login.php");
    exit();
}