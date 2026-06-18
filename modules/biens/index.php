<?php
session_start();
$titre    = "Gestion des Biens";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

// Vérifier le rôle
if($_SESSION['role'] != 'agent' && $_SESSION['role'] != 'manager' && $_SESSION['role'] != 'administrateur' && $_SESSION['role'] != 'proprietaire'){
    header("Location: /golden_immo/dashboard.php");
    exit();
}

// Récupérer les biens selon le rôle
if($_SESSION['role'] == 'proprietaire'){
    // Propriétaire voit uniquement ses biens
    $stmt = $pdo->prepare("SELECT b.*, u.nom as nom_proprietaire 
                           FROM biens b 
                           JOIN utilisateurs u ON b.id_proprietaire = u.id_utilisateur
                           WHERE b.id_proprietaire = :id
                           ORDER BY b.created_at DESC");
    $stmt->execute([':id' => $_SESSION['id_utilisateur']]);
}else{
    // Agent, Manager, Admin voient tous les biens
    $stmt = $pdo->query("SELECT b.*, u.nom as nom_proprietaire 
                         FROM biens b 
                         JOIN utilisateurs u ON b.id_proprietaire = u.id_utilisateur
                         ORDER BY b.created_at DESC");
}
$biens = $stmt->fetchAll();
?>

<div class="admin-contenu">

    <!-- Entête page -->
    <div class="page-entete">
        <div>
            <h1 class="page-titre"><i class="fa-solid fa-house"></i> Gestion des Biens</h1>
            <p class="page-sous-titre">
                <?= count($biens) ?> bien(s) enregistré(s)
            </p>
        </div>
        <?php if($_SESSION['role'] == 'agent' || $_SESSION['role'] == 'administrateur'): ?>
            <a href="create.php" class="bouton bouton-primaire">+ Ajouter un bien</a>
        <?php endif; ?>
    </div>

    <!-- Messages -->
    <?php if(isset($_GET['succes'])): ?>
        <div class="alerte alerte-succes"><?= $_GET['succes'] ?></div>
    <?php endif; ?>

    <?php if(isset($_GET['erreur'])): ?>
        <div class="alerte alerte-danger"><?= $_GET['erreur'] ?></div>
    <?php endif; ?>

    <!-- Stats rapides -->
    <div class="stats-grille" style="margin-bottom:25px;">

        <div class="stat-card succes">
            <div class="stat-card-icone"><i class="fa-solid fa-check"></i></div>
            <div class="stat-card-info">
                <?php
                    if($_SESSION['role'] == 'proprietaire'){
                        $s = $pdo->prepare("SELECT COUNT(*) as total FROM biens WHERE statut = 'disponible' AND id_proprietaire = :id");
                        $s->execute([':id' => $_SESSION['id_utilisateur']]);
                    }else{
                        $s = $pdo->query("SELECT COUNT(*) as total FROM biens WHERE statut = 'disponible'");
                    }
                    $t = $s->fetch();
                ?>
                <div class="stat-card-nombre"><?= $t['total'] ?></div>
                <div class="stat-card-label">Disponibles</div>
            </div>
        </div>

        <div class="stat-card info">
            <div class="stat-card-icone"><i class="fa-solid fa-key"></i></div>
            <div class="stat-card-info">
                <?php
                    if($_SESSION['role'] == 'proprietaire'){
                        $s = $pdo->prepare("SELECT COUNT(*) as total FROM biens WHERE statut = 'loue' AND id_proprietaire = :id");
                        $s->execute([':id' => $_SESSION['id_utilisateur']]);
                    }else{
                        $s = $pdo->query("SELECT COUNT(*) as total FROM biens WHERE statut = 'loue'");
                    }
                    $t = $s->fetch();
                ?>
                <div class="stat-card-nombre"><?= $t['total'] ?></div>
                <div class="stat-card-label">Loués</div>
            </div>
        </div>

        <div class="stat-card primaire">
            <div class="stat-card-icone"><i class="fa-solid fa-house"></i></div>
            <div class="stat-card-info">
                <?php
                    if($_SESSION['role'] == 'proprietaire'){
                        $s = $pdo->prepare("SELECT COUNT(*) as total FROM biens WHERE statut = 'vendu' AND id_proprietaire = :id");
                        $s->execute([':id' => $_SESSION['id_utilisateur']]);
                    }else{
                        $s = $pdo->query("SELECT COUNT(*) as total FROM biens WHERE statut = 'vendu'");
                    }
                    $t = $s->fetch();
                ?>
                <div class="stat-card-nombre"><?= $t['total'] ?></div>
                <div class="stat-card-label">Vendus</div>
            </div>
        </div>

        <div class="stat-card warning">
            <div class="stat-card-icone"><i class="fa-solid fa-clock"></i></div>
            <div class="stat-card-info">
                <?php
                    if($_SESSION['role'] == 'proprietaire'){
                        $s = $pdo->prepare("SELECT COUNT(*) as total FROM biens WHERE statut = 'en_attente' AND id_proprietaire = :id");
                        $s->execute([':id' => $_SESSION['id_utilisateur']]);
                    }else{
                        $s = $pdo->query("SELECT COUNT(*) as total FROM biens WHERE statut = 'en_attente'");
                    }
                    $t = $s->fetch();
                ?>
                <div class="stat-card-nombre"><?= $t['total'] ?></div>
                <div class="stat-card-label">En attente</div>
            </div>
        </div>

    </div>

    <!-- Tableau des biens -->
    <div class="admin-section">
        <h3 class="admin-section-titre">Liste des biens</h3>

        <?php if(count($biens) > 0): ?>
            <table class="tableau">
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Type</th>
                        <th>Adresse</th>
                        <th>Superficie</th>
                        <th>Prix</th>
                        <th>Contrat</th>
                        <th>Statut</th>
                        <?php if($_SESSION['role'] != 'proprietaire'): ?>
                            <th>Propriétaire</th>
                        <?php endif; ?>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($biens as $bien): ?>

                        <?php
                            // Récupérer photo principale
                            $stmt_photo = $pdo->prepare("SELECT nom_fichier FROM photos_bien WHERE id_bien = :id AND est_principale = 1 LIMIT 1");
                            $stmt_photo->execute([':id' => $bien['id_bien']]);
                            $photo = $stmt_photo->fetch();
                        ?>

                        <tr>
                            <!-- Photo -->
                            <td>
                                <?php if($photo): ?>
                                    <img src="/golden_immo/assets/images/biens/<?= $photo['nom_fichier'] ?>"
                                         style="width:60px; height:45px; object-fit:cover; border-radius:5px;">
                                <?php else: ?>
                                    <div style="width:60px; height:45px; background:var(--clair);
                                                border-radius:5px; display:flex; align-items:center;
                                                justify-content:center; font-size:20px;"><i class="fa-solid fa-house"></i></div>
                                <?php endif; ?>
                            </td>

                            <td><strong><?= $bien['type_bien'] ?></strong></td>
                            <td><i class="fa-solid fa-location-dot"></i> <?= $bien['ville'] ?></td>
                            <td><?= $bien['superficie'] ?> m²</td>
                            <td>
                                <strong><?= number_format($bien['prix'], 0, ',', ' ') ?></strong> FCFA
                                <?= $bien['type_contrat'] == 'location' ? '<br><small>/mois</small>' : '' ?>
                            </td>
                            <td>
                                <span class="bien-badge <?= $bien['type_contrat'] == 'location' ? 'badge-location' : 'badge-vente' ?>">
                                    <?= $bien['type_contrat'] == 'location' ? '<i class="fa-solid fa-key"></i> Location' : '<i class="fa-solid fa-house"></i> Vente' ?>
                                </span>
                            </td>
                            <td>
                                <span class="statut-badge statut-<?= $bien['statut'] ?>">
                                    <?= ucfirst(str_replace('_', ' ', $bien['statut'])) ?>
                                </span>
                            </td>

                            <?php if($_SESSION['role'] != 'proprietaire'): ?>
                                <td><?= $bien['nom_proprietaire'] ?></td>
                            <?php endif; ?>

                            <td style="white-space:nowrap;">
                                <!-- Voir -->
                                <a href="/golden_immo/bien-detail.php?id=<?= $bien['id_bien'] ?>"
                                   class="bouton bouton-info"
                                   style="font-size:12px; padding:5px 10px;">
                                    <i class="fa-solid fa-eye"></i> Voir
                                </a>

                                <!-- Modifier (agent et admin seulement) -->
                                <?php if($_SESSION['role'] == 'agent' || $_SESSION['role'] == 'administrateur'): ?>
                                    <a href="edit.php?id=<?= $bien['id_bien'] ?>"
                                       class="bouton bouton-primaire"
                                       style="font-size:12px; padding:5px 10px;">
                                        <i class="fa-solid fa-pen-to-square"></i> Modifier
                                    </a>

                                    <a href="delete.php?id=<?= $bien['id_bien'] ?>"
                                       class="bouton bouton-danger"
                                       style="font-size:12px; padding:5px 10px;"
                                       onclick="return confirm('Voulez-vous vraiment supprimer ce bien ?')">
                                        <i class="fa-solid fa-trash"></i> Supprimer
                                    </a>
                                <?php endif; ?>

                                <!-- Valider (agent valide les biens en attente) -->
                                <?php if($bien['statut'] == 'en_attente' && $_SESSION['role'] == 'agent'): ?>
                                    <a href="valider.php?id=<?= $bien['id_bien'] ?>"
                                       class="bouton bouton-succes"
                                       style="font-size:12px; padding:5px 10px;">
                                        <i class="fa-solid fa-check"></i> Valider
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

        <?php else: ?>
            <div class="alerte alerte-info">
                <?php if($_SESSION['role'] == 'proprietaire'): ?>
                    Vous n'avez aucun bien enregistré pour le moment.
                <?php else: ?>
                    Aucun bien enregistré. <a href="create.php">Ajouter le premier bien</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </div>

</div>

<?php require_once '../../includes/admin/footer.php'; ?>