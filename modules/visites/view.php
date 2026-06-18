<?php
session_start();
$titre    = "Détail Visite";
require_once '../../config/database.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/admin/header.php';
require_once '../../includes/admin/sidebar.php';

if(!isset($_GET['id'])){
    header("Location: index.php");
    exit();
}

$id_visite = $_GET['id'];

$stmt = $pdo->prepare("SELECT v.*,
                        b.type_bien, b.ville, b.adresse, b.prix, b.type_contrat,
                        c.nom as nom_client, c.email as email_client, c.telephone as tel_client,
                        a.nom as nom_agent
                        FROM visites v
                        JOIN biens b ON v.id_bien = b.id_bien
                        JOIN utilisateurs c ON v.id_client = c.id_utilisateur
                        JOIN utilisateurs a ON v.id_agent = a.id_utilisateur
                        WHERE v.id_visite = :id");
$stmt->execute([':id' => $id_visite]);

if($stmt->rowCount() == 0){
    header("Location: index.php?erreur=Visite introuvable !");
    exit();
}

$visite = $stmt->fetch();

// Vérifier accès client
if($_SESSION['role'] == 'client' && $visite['id_client'] != $_SESSION['id_utilisateur']){
    header("Location: index.php");
    exit();
}
?>

<div class="admin-contenu">

    <div class="page-entete">
        <div>
            <h1 class="page-titre">Détail de la Visite</h1>
            <p class="page-sous-titre">
                <?= date('d/m/Y H:i', strtotime($visite['date_heure'])) ?>
            </p>
        </div>
        <div class="entete-actions">
            <?php if($_SESSION['role'] == 'agent' && $visite['statut'] == 'planifiee'): ?>
                <a href="confirmer.php?id=<?= $id_visite ?>"
                   class="bouton bouton-succes">
                    <i class="fa-solid fa-check"></i> Confirmer
                </a>
                <a href="annuler.php?id=<?= $id_visite ?>"
                   class="bouton bouton-danger"
                   onclick="return confirm('Annuler cette visite ?')">
                    <i class="fa-solid fa-xmark"></i> Annuler
                </a>
            <?php endif; ?>
            <a href="index.php" class="bouton bouton-secondaire">
                <i class="fa-solid fa-arrow-left"></i> Retour
            </a>
        </div>
    </div>

    <div class="vue-grille">

        <!-- Colonne gauche -->
        <div>
            <div class="admin-section">
                <h3 class="admin-section-titre">
                    <i class="fa-solid fa-calendar-days"></i> Informations visite
                </h3>
                <div class="info-liste">
                    <div class="info-item">
                        <div class="info-label">Statut</div>
                        <div class="info-valeur">
                            <span class="statut-badge statut-<?= $visite['statut'] ?>">
                                <?= ucfirst($visite['statut']) ?>
                            </span>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fa-solid fa-clock"></i> Date et Heure
                        </div>
                        <div class="info-valeur">
                            <?= date('d/m/Y H:i', strtotime($visite['date_heure'])) ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fa-solid fa-hourglass"></i> Durée
                        </div>
                        <div class="info-valeur"><?= $visite['duree_minutes'] ?> minutes</div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fa-solid fa-user-tie"></i> Agent
                        </div>
                        <div class="info-valeur"><?= $visite['nom_agent'] ?></div>
                    </div>
                    <?php if($visite['commentaire']): ?>
                        <div class="info-item">
                            <div class="info-label">Commentaire</div>
                            <div class="info-valeur"><?= $visite['commentaire'] ?></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Infos client -->
            <?php if($_SESSION['role'] != 'client'): ?>
                <div class="admin-section">
                    <h3 class="admin-section-titre">
                        <i class="fa-solid fa-user"></i> Client
                    </h3>
                    <div class="info-liste">
                        <div class="info-item">
                            <div class="info-label">Nom</div>
                            <div class="info-valeur"><?= $visite['nom_client'] ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Email</div>
                            <div class="info-valeur"><?= $visite['email_client'] ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Telephone</div>
                            <div class="info-valeur">
                                <?= $visite['tel_client'] ? $visite['tel_client'] : 'Non renseigné' ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Colonne droite : Bien -->
        <div>
            <div class="admin-section">
                <h3 class="admin-section-titre">
                    <i class="fa-solid fa-house"></i> Bien visité
                </h3>
                <div class="info-liste">
                    <div class="info-item">
                        <div class="info-label">Type</div>
                        <div class="info-valeur"><?= $visite['type_bien'] ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fa-solid fa-location-dot"></i> Adresse
                        </div>
                        <div class="info-valeur"><?= $visite['adresse'] ?>, <?= $visite['ville'] ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Prix</div>
                        <div class="info-valeur">
                            <?= number_format($visite['prix'], 0, ',', ' ') ?> FCFA
                            <?= $visite['type_contrat'] == 'location' ? '/mois' : '' ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Type contrat</div>
                        <div class="info-valeur">
                            <span class="bien-badge <?= $visite['type_contrat'] == 'location' ? 'badge-location' : 'badge-vente' ?>">
                                <?= ucfirst($visite['type_contrat']) ?>
                            </span>
                        </div>
                    </div>
                </div>
                <a href="/golden_immo/bien-detail.php?id=<?= $visite['id_bien'] ?>"
                   class="bouton bouton-info">
                    <i class="fa-solid fa-eye"></i> Voir le bien
                </a>
            </div>
        </div>

    </div>
</div>

<?php require_once '../../includes/admin/footer.php'; ?>