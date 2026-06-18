<?php
//  Connexion à la base de données
	try {
		$pdo = new PDO('mysql:host=127.0.0.1;dbname=NOM_DE_TA_BASE', 'TON_USER', 'TON_MOT_DE_PASSE');
		$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
	} catch(PDOException $e) {
		// En cas d'erreur, afficher un message et arrêter le script
		die("Erreur de connexion à la base de données : " . $e->getMessage());
}
?>