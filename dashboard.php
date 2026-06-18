<?php
session_start();
$titre = "Tableau de bord";
require_once 'config/database.php';
require_once 'includes/auth_check.php';
require_once 'includes/admin/header.php';
require_once 'includes/admin/sidebar.php';
?>

<div class="admin-contenu">

    <?php if($_SESSION['role'] == 'agent'): ?>
    <!-- ================================ -->
    <!-- DASHBOARD AGENT -->
    <!-- ================================ -->

        <div class="page-entete">
            <div>
                <h1 class="page-titre">Tableau de bord</h1>
                <p class="page-sous-titre">Bienvenue <?= $_SESSION['nom'] ?> — Agent Immobilier</p>
            </div>
        </div>

        <!-- Stats -->
        <div class="stats-grille">

            <div class="stat-card primaire">
                <div class="stat-card-icone"><i class="fa-solid fa-house"></i></div>
                <div class="stat-card-info">
                    <?php
                        $stmt = $pdo->query("SELECT COUNT(*) as total FROM biens");
                        $total = $stmt->fetch();
                    ?>
                    <div class="stat-card-nombre"><?= $total['total'] ?></div>
                    <div class="stat-card-label">Biens gérés</div>
                    <a href="modules/biens/index.php" class="stat-card-lien">Gérer →</a>
                </div>
            </div>

            <div class="stat-card info">
                <div class="stat-card-icone"><i class="fa-solid fa-user"></i></div>
                <div class="stat-card-info">
                    <?php
                        $stmt = $pdo->query("SELECT COUNT(*) as total FROM utilisateurs WHERE role = 'client'");
                        $total = $stmt->fetch();
                    ?>
                    <div class="stat-card-nombre"><?= $total['total'] ?></div>
                    <div class="stat-card-label">Clients</div>
                    <a href="modules/clients/index.php" class="stat-card-lien">Gérer →</a>
                </div>
            </div>

            <div class="stat-card succes">
                <div class="stat-card-icone"><i class="fa-solid fa-calendar-days"></i></div>
                <div class="stat-card-info">
                    <?php
                        $stmt = $pdo->query("SELECT COUNT(*) as total FROM visites WHERE statut = 'planifiee'");
                        $total = $stmt->fetch();
                    ?>
                    <div class="stat-card-nombre"><?= $total['total'] ?></div>
                    <div class="stat-card-label">Visites planifiées</div>
                    <a href="modules/visites/index.php" class="stat-card-lien">Voir →</a>
                </div>
            </div>

            <div class="stat-card danger">
                <div class="stat-card-icone"><i class="fa-solid fa-file-contract"></i></div>
                <div class="stat-card-info">
                    <?php
                        $stmt = $pdo->query("SELECT COUNT(*) as total FROM contrats WHERE statut = 'brouillon'");
                        $total = $stmt->fetch();
                    ?>
                    <div class="stat-card-nombre"><?= $total['total'] ?></div>
                    <div class="stat-card-label">Contrats en cours</div>
                    <a href="modules/contrats/index.php" class="stat-card-lien">Gérer →</a>
                </div>
            </div>

        </div>

        <!-- Derniers biens ajoutés -->
        <div class="admin-section">
            <h3 class="admin-section-titre"><i class="fa-solid fa-house"></i> Derniers biens ajoutés</h3>
            <?php
                $stmt  = $pdo->query("SELECT * FROM biens ORDER BY created_at DESC LIMIT 5");
                $biens = $stmt->fetchAll();
            ?>
            <?php if(count($biens) > 0): ?>
                <table class="tableau">
                    <thead>
                        <tr>
                            <th>Type</th>
                            <th>Ville</th>
                            <th>Prix</th>
                            <th>Contrat</th>
                            <th>Statut</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($biens as $bien): ?>
                            <tr>
                                <td><?= $bien['type_bien'] ?></td>
                                <td><i class="fa-solid fa-location-dot"></i> <?= $bien['ville'] ?></td>
                                <td><?= number_format($bien['prix'], 0, ',', ' ') ?> FCFA</td>
                                <td>
                                    <span class="bien-badge <?= $bien['type_contrat'] == 'location' ? 'badge-location' : 'badge-vente' ?>">
                                        <?= $bien['type_contrat'] == 'location' ? 'Location' : 'Vente' ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="statut-badge statut-<?= $bien['statut'] ?>">
                                        <?= ucfirst($bien['statut']) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="modules/biens/edit.php?id=<?= $bien['id_bien'] ?>"
                                       class="bouton bouton-primaire" style="font-size:12px; padding:5px 10px;">
                                        Modifier
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="alerte alerte-info">Aucun bien enregistré.</div>
            <?php endif; ?>
        </div>

        <!-- Dernières visites -->
        <div class="admin-section">
            <h3 class="admin-section-titre"><i class="fa-solid fa-calendar-days"></i> Prochaines visites</h3>
            <?php
                $stmt   = $pdo->query("SELECT v.*, u.nom as nom_client, b.type_bien, b.ville
                                       FROM visites v
                                       JOIN utilisateurs u ON v.id_client = u.id_utilisateur
                                       JOIN biens b ON v.id_bien = b.id_bien
                                       WHERE v.statut = 'planifiee'
                                       ORDER BY v.date_heure ASC LIMIT 5");
                $visites = $stmt->fetchAll();
            ?>
            <?php if(count($visites) > 0): ?>
                <table class="tableau">
                    <thead>
                        <tr>
                            <th>Client</th>
                            <th>Bien</th>
                            <th>Date & Heure</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($visites as $visite): ?>
                            <tr>
                                <td><i class="fa-solid fa-user"></i> <?= $visite['nom_client'] ?></td>
                                <td><i class="fa-solid fa-house"></i> <?= $visite['type_bien'] ?> — <?= $visite['ville'] ?></td>
                                <td><i class="fa-solid fa-calendar-days"></i> <?= date('d/m/Y H:i', strtotime($visite['date_heure'])) ?></td>
                                <td>
                                    <span class="statut-badge statut-disponible">
                                        Planifiée
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="alerte alerte-info">Aucune visite planifiée.</div>
            <?php endif; ?>
        </div>

    <?php elseif($_SESSION['role'] == 'manager'): ?>
    <!-- ================================ -->
    <!-- DASHBOARD MANAGER -->
    <!-- ================================ -->

        <div class="page-entete">
            <div>
                <h1 class="page-titre">Tableau de bord</h1>
                <p class="page-sous-titre">Bienvenue <?= $_SESSION['nom'] ?> — Manager</p>
            </div>
        </div>

        <div class="stats-grille">

            <div class="stat-card warning">
                <div class="stat-card-icone"><i class="fa-solid fa-file-contract"></i></div>
                <div class="stat-card-info">
                    <?php
                        $stmt = $pdo->query("SELECT COUNT(*) as total FROM contrats WHERE statut = 'signe'");
                        $total = $stmt->fetch();
                    ?>
                    <div class="stat-card-nombre"><?= $total['total'] ?></div>
                    <div class="stat-card-label">Contrats à valider</div>
                    <a href="modules/contrats/index.php" class="stat-card-lien">Voir →</a>
                </div>
            </div>

            <div class="stat-card succes">
                <div class="stat-card-icone"><i class="fa-solid fa-check"></i></div>
                <div class="stat-card-info">
                    <?php
                        $stmt = $pdo->query("SELECT COUNT(*) as total FROM contrats WHERE statut = 'valide'");
                        $total = $stmt->fetch();
                    ?>
                    <div class="stat-card-nombre"><?= $total['total'] ?></div>
                    <div class="stat-card-label">Contrats validés</div>
                    <a href="modules/contrats/index.php" class="stat-card-lien">Voir →</a>
                </div>
            </div>

            <div class="stat-card info">
                <div class="stat-card-icone"><i class="fa-solid fa-credit-card"></i></div>
                <div class="stat-card-info">
                    <?php
                        $stmt = $pdo->query("SELECT COUNT(*) as total FROM transactions");
                        $total = $stmt->fetch();
                    ?>
                    <div class="stat-card-nombre"><?= $total['total'] ?></div>
                    <div class="stat-card-label">Transactions</div>
                    <a href="modules/rapports/transactions.php" class="stat-card-lien">Voir →</a>
                </div>
            </div>

            <div class="stat-card primaire">
                <div class="stat-card-icone"><i class="fa-solid fa-chart-bar"></i></div>
                <div class="stat-card-info">
                    <?php
                        $stmt = $pdo->query("SELECT COUNT(*) as total FROM rapports");
                        $total = $stmt->fetch();
                    ?>
                    <div class="stat-card-nombre"><?= $total['total'] ?></div>
                    <div class="stat-card-label">Rapports générés</div>
                    <a href="modules/rapports/index.php" class="stat-card-lien">Voir →</a>
                </div>
            </div>

        </div>

    <?php elseif($_SESSION['role'] == 'client'): ?>
    <!-- ================================ -->
    <!-- DASHBOARD CLIENT -->
    <!-- ================================ -->

        <div class="page-entete">
            <div>
                <h1 class="page-titre">Mon Espace</h1>
                <p class="page-sous-titre">Bienvenue <?= $_SESSION['nom'] ?> !</p>
            </div>
            <a href="/golden_immo/biens.php" class="bouton bouton-primaire">
                <i class="fa-solid fa-magnifying-glass"></i> Chercher un bien
            </a>
        </div>

        <div class="stats-grille">

            <div class="stat-card info">
                <div class="stat-card-icone"><i class="fa-solid fa-folder"></i></div>
                <div class="stat-card-info">
                    <?php
                        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM dossiers WHERE id_client = :id");
                        $stmt->execute([':id' => $_SESSION['id_utilisateur']]);
                        $total = $stmt->fetch();
                    ?>
                    <div class="stat-card-nombre"><?= $total['total'] ?></div>
                    <div class="stat-card-label">Mon Dossier</div>
                    <a href="modules/dossiers/index.php" class="stat-card-lien">Consulter →</a>
                </div>
            </div>

            <div class="stat-card primaire">
                <div class="stat-card-icone"><i class="fa-solid fa-calendar-days"></i></div>
                <div class="stat-card-info">
                    <?php
                        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM visites WHERE id_client = :id");
                        $stmt->execute([':id' => $_SESSION['id_utilisateur']]);
                        $total = $stmt->fetch();
                    ?>
                    <div class="stat-card-nombre"><?= $total['total'] ?></div>
                    <div class="stat-card-label">Mes Visites</div>
                    <a href="modules/visites/index.php" class="stat-card-lien">Voir →</a>
                </div>
            </div>

            <div class="stat-card succes">
                <div class="stat-card-icone"><i class="fa-solid fa-file-contract"></i></div>
                <div class="stat-card-info">
                    <?php
                        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM contrats WHERE id_client = :id");
                        $stmt->execute([':id' => $_SESSION['id_utilisateur']]);
                        $total = $stmt->fetch();
                    ?>
                    <div class="stat-card-nombre"><?= $total['total'] ?></div>
                    <div class="stat-card-label">Mes Contrats</div>
                    <a href="modules/contrats/index.php" class="stat-card-lien">Voir →</a>
                </div>
            </div>

            <div class="stat-card warning">
                <div class="stat-card-icone"><i class="fa-solid fa-money-bill-wave"></i></div>
                <div class="stat-card-info">
                    <?php
                        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM paiements p
                                               JOIN contrats c ON p.id_contrat = c.id_contrat
                                               WHERE c.id_client = :id");
                        $stmt->execute([':id' => $_SESSION['id_utilisateur']]);
                        $total = $stmt->fetch();
                    ?>
                    <div class="stat-card-nombre"><?= $total['total'] ?></div>
                    <div class="stat-card-label">Mes Paiements</div>
                    <a href="modules/paiements/index.php" class="stat-card-lien">Voir →</a>
                </div>
            </div>

        </div>

    <?php elseif($_SESSION['role'] == 'proprietaire'): ?>
    <!-- ================================ -->
    <!-- DASHBOARD PROPRIETAIRE -->
    <!-- ================================ -->

        <div class="page-entete">
            <div>
                <h1 class="page-titre">Mon Espace</h1>
                <p class="page-sous-titre">Bienvenue <?= $_SESSION['nom'] ?> — Propriétaire</p>
            </div>
        </div>

        <div class="stats-grille">

            <div class="stat-card primaire">
                <div class="stat-card-icone"><i class="fa-solid fa-house"></i></div>
                <div class="stat-card-info">
                    <?php
                        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM biens WHERE id_proprietaire = :id");
                        $stmt->execute([':id' => $_SESSION['id_utilisateur']]);
                        $total = $stmt->fetch();
                    ?>
                    <div class="stat-card-nombre"><?= $total['total'] ?></div>
                    <div class="stat-card-label">Mes Biens</div>
                    <a href="modules/biens/index.php" class="stat-card-lien">Consulter →</a>
                </div>
            </div>

            <div class="stat-card succes">
                <div class="stat-card-icone"><i class="fa-solid fa-money-bill-wave"></i></div>
                <div class="stat-card-info">
                    <?php
                        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM paiements p
                                               JOIN contrats c ON p.id_contrat = c.id_contrat
                                               JOIN biens b ON c.id_bien = b.id_bien
                                               WHERE b.id_proprietaire = :id");
                        $stmt->execute([':id' => $_SESSION['id_utilisateur']]);
                        $total = $stmt->fetch();
                    ?>
                    <div class="stat-card-nombre"><?= $total['total'] ?></div>
                    <div class="stat-card-label">Paiements Reçus</div>
                    <a href="modules/paiements/index.php" class="stat-card-lien">Voir →</a>
                </div>
            </div>

            <div class="stat-card info">
                <div class="stat-card-icone"><i class="fa-solid fa-check"></i></div>
                <div class="stat-card-info">
                    <?php
                        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM biens WHERE id_proprietaire = :id AND statut = 'disponible'");
                        $stmt->execute([':id' => $_SESSION['id_utilisateur']]);
                        $total = $stmt->fetch();
                    ?>
                    <div class="stat-card-nombre"><?= $total['total'] ?></div>
                    <div class="stat-card-label">Biens disponibles</div>
                    <a href="modules/biens/index.php" class="stat-card-lien">Voir →</a>
                </div>
            </div>

            <div class="stat-card danger">
                <div class="stat-card-icone"><i class="fa-solid fa-clock"></i></div>
                <div class="stat-card-info">
                    <?php
                        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM biens WHERE id_proprietaire = :id AND statut = 'en_attente'");
                        $stmt->execute([':id' => $_SESSION['id_utilisateur']]);
                        $total = $stmt->fetch();
                    ?>
                    <div class="stat-card-nombre"><?= $total['total'] ?></div>
                    <div class="stat-card-label">En attente validation</div>
                    <a href="modules/biens/index.php" class="stat-card-lien">Voir →</a>
                </div>
            </div>

        </div>

    <?php elseif($_SESSION['role'] == 'administrateur'): ?>
    <!-- ================================ -->
    <!-- DASHBOARD ADMINISTRATEUR -->
    <!-- ================================ -->

        <div class="page-entete">
            <div>
                <h1 class="page-titre">Tableau de bord</h1>
                <p class="page-sous-titre">Bienvenue <?= $_SESSION['nom'] ?> — Administrateur</p>
            </div>
        </div>

        <div class="stats-grille">

            <div class="stat-card primaire">
                <div class="stat-card-icone"><i class="fa-solid fa-users"></i></div>
                <div class="stat-card-info">
                    <?php
                        $stmt = $pdo->query("SELECT COUNT(*) as total FROM utilisateurs");
                        $total = $stmt->fetch();
                    ?>
                    <div class="stat-card-nombre"><?= $total['total'] ?></div>
                    <div class="stat-card-label">Utilisateurs</div>
                    <a href="modules/utilisateurs/index.php" class="stat-card-lien">Gérer →</a>
                </div>
            </div>

            <div class="stat-card info">
                <div class="stat-card-icone"><i class="fa-solid fa-house"></i></div>
                <div class="stat-card-info">
                    <?php
                        $stmt = $pdo->query("SELECT COUNT(*) as total FROM biens");
                        $total = $stmt->fetch();
                    ?>
                    <div class="stat-card-nombre"><?= $total['total'] ?></div>
                    <div class="stat-card-label">Biens total</div>
                    <a href="modules/biens/index.php" class="stat-card-lien">Voir →</a>
                </div>
            </div>

            <div class="stat-card succes">
                <div class="stat-card-icone"><i class="fa-solid fa-file-contract"></i></div>
                <div class="stat-card-info">
                    <?php
                        $stmt = $pdo->query("SELECT COUNT(*) as total FROM contrats");
                        $total = $stmt->fetch();
                    ?>
                    <div class="stat-card-nombre"><?= $total['total'] ?></div>
                    <div class="stat-card-label">Contrats total</div>
                    <a href="modules/contrats/index.php" class="stat-card-lien">Voir →</a>
                </div>
            </div>

            <div class="stat-card danger">
                <div class="stat-card-icone"><i class="fa-solid fa-clipboard-list"></i></div>
                <div class="stat-card-info">
                    <?php
                        $stmt = $pdo->query("SELECT COUNT(*) as total FROM journal_activite");
                        $total = $stmt->fetch();
                    ?>
                    <div class="stat-card-nombre"><?= $total['total'] ?></div>
                    <div class="stat-card-label">Actions journalisées</div>
                    <a href="modules/journal/index.php" class="stat-card-lien">Voir →</a>
                </div>
            </div>

        </div>

    <?php endif; ?>

</div><!-- fin admin-contenu -->

<?php require_once 'includes/admin/footer.php'; ?>