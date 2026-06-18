<?php
session_start();
$base_url = "/golden_immo/";
$titre    = "Accueil";
require_once 'config/database.php';
require_once 'includes/header.php';
require_once 'includes/navbar.php';

// Récupérer les 6 derniers biens disponibles
$stmt  = $pdo->query("SELECT * FROM biens WHERE statut = 'disponible' ORDER BY created_at DESC LIMIT 6");
$biens = $stmt->fetchAll();

// Récupérer les biens en location
$stmt_location  = $pdo->query("SELECT COUNT(*) as total FROM biens WHERE statut = 'disponible' AND type_contrat = 'location'");
$total_location = $stmt_location->fetch()['total'];

// Récupérer les biens en vente
$stmt_vente  = $pdo->query("SELECT COUNT(*) as total FROM biens WHERE statut = 'disponible' AND type_contrat = 'vente'");
$total_vente = $stmt_vente->fetch()['total'];
?>

<!-- ===== SECTION HERO ===== -->
<section class="hero">
    <div class="conteneur">
        <h1 class="hero-titre">Golden Immo</h1>
        <p class="hero-sous-titre">
            Votre agence immobilière de confiance à Cotonou
            <br>Achat, Vente & Location de biens immobiliers
        </p>
        <div class="hero-boutons">
            <a href="biens.php" class="bouton bouton-primaire">Voir nos biens</a>
            <a href="#contact" class="bouton bouton-contour">Nous contacter</a>
        </div>
    </div>
</section>

<!-- ===== SECTION À PROPOS ===== -->
<section class="section section-clair" id="apropos">
    <div class="conteneur">
        <h2 class="section-titre">À Propos de Nous</h2>
        <div class="separateur"></div>

        <div class="apropos-grille">

            <!-- Texte -->
            <div class="apropos-texte">
                <h3>Qui sommes-nous ?</h3>
                <p>
                    Golden Immo est une agence immobilière basée à Cotonou, au Bénin.
                    Depuis notre création, nous accompagnons nos clients dans tous leurs
                    projets immobiliers avec professionnalisme et transparence.
                </p>
                <p>
                    Notre équipe d'agents expérimentés est à votre disposition pour
                    vous aider à trouver le bien idéal, que ce soit pour une location
                    ou un achat.
                </p>
                <a href="#contact" class="bouton bouton-primaire">Nous contacter</a>
            </div>

            <!-- Stats -->
            <div>
                <div class="apropos-stats">
                    <div class="stat-carte">
                        <div class="stat-nombre">
                            <?php
                                $stmt = $pdo->query("SELECT COUNT(*) as total FROM biens");
                                echo $stmt->fetch()['total'];
                            ?>
                        </div>
                        <div class="stat-label">Biens gérés</div>
                    </div>
                    <div class="stat-carte">
                        <div class="stat-nombre">
                            <?php
                                $stmt = $pdo->query("SELECT COUNT(*) as total FROM utilisateurs WHERE role = 'client'");
                                echo $stmt->fetch()['total'];
                            ?>
                        </div>
                        <div class="stat-label">Clients satisfaits</div>
                    </div>
                    <div class="stat-carte">
                        <div class="stat-nombre">
                            <?php
                                $stmt = $pdo->query("SELECT COUNT(*) as total FROM contrats WHERE statut = 'valide'");
                                echo $stmt->fetch()['total'];
                            ?>
                        </div>
                        <div class="stat-label">Contrats signés</div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- ===== SECTION SERVICES ===== -->
<section class="section section-gris" id="services">
    <div class="conteneur">
        <h2 class="section-titre">Nos Services</h2>
        <p class="section-sous-titre">Ce que nous proposons à nos clients</p>
        <div class="separateur"></div>

        <div class="services-grille">

            <div class="service-carte">
                <div class="service-icone"><i class="fa-solid fa-house"></i></div>
                <h3 class="service-titre">Vente Immobilière</h3>
                <p class="service-description">
                    Nous vous accompagnons dans l'achat et la vente
                    de biens immobiliers au meilleur prix du marché.
                </p>
            </div>

            <div class="service-carte">
                <div class="service-icone"><i class="fa-solid fa-key"></i></div>
                <h3 class="service-titre">Location</h3>
                <p class="service-description">
                    Des biens à louer adaptés à tous les budgets,
                    avec un suivi personnalisé de votre dossier.
                </p>
            </div>

            <div class="service-carte">
                <div class="service-icone"><i class="fa-solid fa-clipboard-list"></i></div>
                <h3 class="service-titre">Gestion de Dossiers</h3>
                <p class="service-description">
                    Un suivi complet et transparent de votre dossier
                    client de A à Z jusqu'à la signature du contrat.
                </p>
            </div>

        </div>
    </div>
</section>

<!-- ===== SECTION BIENS ===== -->
<section class="section section-clair" id="biens">
    <div class="conteneur">
        <h2 class="section-titre">Nos Biens Disponibles</h2>
        <p class="section-sous-titre">Trouvez le bien qui vous correspond</p>
        <div class="separateur"></div>

        <!-- Filtres -->
        <div class="biens-filtres">
            <button class="filtre-btn actif" onclick="filtrerBiens('tous', this)">
                Tous
            </button>
            <button class="filtre-btn" onclick="filtrerBiens('location', this)">
                <i class="fa-solid fa-key"></i> Location
            </button>
            <button class="filtre-btn" onclick="filtrerBiens('vente', this)">
                <i class="fa-solid fa-house"></i> Vente
            </button>
        </div>

        <!-- Liste des biens -->
        <?php if(count($biens) > 0): ?>
            <div class="biens-grille" id="biens-grille">
                <?php foreach($biens as $bien): ?>
                    <div class="bien-carte" data-type="<?= $bien['type_contrat'] ?>">

                        <!-- Image ou icône -->
                        <div class="bien-image">
                            <?php
                                $stmt_photo = $pdo->prepare("SELECT nom_fichier FROM photos_bien WHERE id_bien = :id AND est_principale = 1 LIMIT 1");
                                $stmt_photo->execute([':id' => $bien['id_bien']]);
                                $photo = $stmt_photo->fetch();
                            ?>
                            <?php if($photo): ?>
                                <img src="/golden_immo/assets/images/biens/<?= $photo['nom_fichier'] ?>"
                                    alt="<?= $bien['type_bien'] ?>"
                                    style="width:100%; height:100%; object-fit:cover;">
                            <?php else: ?>
                                <i class="fa-solid fa-house"></i>
                            <?php endif; ?>
                        </div>

                        <div class="bien-corps">
                            <!-- Badge type -->
                            <span class="bien-badge <?= $bien['type_contrat'] == 'location' ? 'badge-location' : 'badge-vente' ?>">
                                <?= $bien['type_contrat'] == 'location' ? '<i class="fa-solid fa-key"></i> Location' : '<i class="fa-solid fa-house"></i> Vente' ?>
                            </span>

                            <h3 class="bien-titre"><?= $bien['type_bien'] ?></h3>
                            <p class="bien-ville"><i class="fa-solid fa-location-dot"></i> <?= $bien['ville'] ?></p>

                            <div class="bien-infos">
                                <span><i class="fa-solid fa-ruler"></i> <?= $bien['superficie'] ?> m²</span>
                                <span><i class="fa-solid fa-map-marker-alt"></i> <?= $bien['code_postal'] ?></span>
                            </div>

                            <p class="bien-prix">
                                <?= number_format($bien['prix'], 0, ',', ' ') ?> FCFA
                            </p>

                            <a href="bien-detail.php?id=<?= $bien['id_bien'] ?>"
                               class="bouton bouton-primaire bouton-plein">
                                Voir le détail
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Bouton voir tous -->
            <div style="text-align:center; margin-top:40px;">
                <a href="biens.php" class="bouton bouton-contour">
                    Voir tous nos biens →
                </a>
            </div>

        <?php else: ?>
            <div class="alerte alerte-info">
                Aucun bien disponible pour le moment. Revenez bientôt !
            </div>
        <?php endif; ?>

    </div>
</section>

<!-- ===== SECTION FAQ ===== -->
<section class="section section-gris" id="faq">
    <div class="conteneur">
        <h2 class="section-titre">Questions Fréquentes</h2>
        <p class="section-sous-titre">Tout ce que vous devez savoir</p>
        <div class="separateur"></div>

        <div class="faq-liste">

            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    Comment faire une demande de visite ?
                    <span class="faq-icone">+</span>
                </button>
                <div class="faq-reponse">
                    Pour faire une demande de visite, créez un compte gratuit sur notre
                    site, consultez nos biens disponibles et cliquez sur
                    "Demander une visite". Notre équipe vous contactera sous 24h.
                </div>
            </div>

            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    Quels documents faut-il pour louer un bien ?
                    <span class="faq-icone">+</span>
                </button>
                <div class="faq-reponse">
                    Pour louer un bien, vous aurez besoin de : une pièce d'identité
                    valide, un justificatif de revenus, et un justificatif de domicile.
                    Notre agent vous guidera dans la constitution de votre dossier.
                </div>
            </div>

            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    Comment soumettre mon bien à l'agence ?
                    <span class="faq-icone">+</span>
                </button>
                <div class="faq-reponse">
                    Créez un compte Propriétaire, connectez-vous et accédez à
                    "Soumettre un bien". Remplissez le formulaire avec les détails
                    de votre bien. Notre équipe validera votre soumission sous 48h.
                </div>
            </div>

            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    Quels sont les frais d'agence ?
                    <span class="faq-icone">+</span>
                </button>
                <div class="faq-reponse">
                    Nos frais d'agence varient selon le type de transaction.
                    Pour une location, ils représentent généralement un mois de loyer.
                    Pour une vente, contactez-nous directement pour un devis personnalisé.
                </div>
            </div>

            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    Comment suivre mon dossier ?
                    <span class="faq-icone">+</span>
                </button>
                <div class="faq-reponse">
                    Une fois connecté à votre espace client, accédez à "Mon Dossier"
                    depuis votre tableau de bord. Vous pourrez suivre l'avancement
                    de votre dossier en temps réel.
                </div>
            </div>

        </div>
    </div>
</section>

<!-- ===== SECTION CONTACT ===== -->
<section class="section section-clair" id="contact">
    <div class="conteneur">
        <h2 class="section-titre">Contactez-nous</h2>
        <p class="section-sous-titre">Notre équipe vous répond rapidement</p>
        <div class="separateur"></div>

        <div class="contact-grille">

            <!-- Infos de contact -->
            <div class="contact-infos">
                <h3>Golden Immo</h3>

                <div class="contact-info-item">
                    <span class="contact-info-icone"><i class="fa-solid fa-location-dot"></i></span>
                    <span>Cotonou, Bénin</span>
                </div>
                <div class="contact-info-item">
                    <span class="contact-info-icone"><i class="fa-solid fa-phone"></i></span>
                    <span>+229 00 00 00 00</span>
                </div>
                <div class="contact-info-item">
                    <span class="contact-info-icone"><i class="fa-solid fa-envelope"></i></span>
                    <span>contact@goldenimmo.com</span>
                </div>
                <div class="contact-info-item">
                    <span class="contact-info-icone"><i class="fa-solid fa-clock"></i></span>
                    <span>Lundi - Samedi : 8h00 - 18h00</span>
                </div>
            </div>

            <!-- Formulaire -->
            <div class="formulaire-contact">
                <?php
                $msg_contact  = "";
                $err_contact  = "";

                if(isset($_POST['btn']) && $_POST['btn'] == "Envoyer"){
                    $nom_contact     = $_POST['nom_contact'];
                    $email_contact   = $_POST['email_contact'];
                    $message_contact = $_POST['message_contact'];

                    if($nom_contact == "" || $email_contact == "" || $message_contact == ""){
                        $err_contact = "Veuillez remplir tous les champs !";
                    }else{
                        // Ici on pourra envoyer un email ou sauvegarder en BD
                        $msg_contact = "Votre message a bien été envoyé ! Nous vous répondrons sous 24h.";
                    }
                }

                // Pré-remplir si connecté
                $nom_contact   = isset($_SESSION['nom'])  ? $_SESSION['nom']  : "";
                $email_contact = isset($_SESSION['email']) ? $_SESSION['email'] : "";
                ?>

                <?php if($err_contact != ""): ?>
                    <div class="alerte alerte-danger"><?= $err_contact ?></div>
                <?php endif; ?>

                <?php if($msg_contact != ""): ?>
                    <div class="alerte alerte-succes"><?= $msg_contact ?></div>
                <?php endif; ?>

                <form action="index.php#contact" method="POST">

                    <div class="champ-groupe">
                        <label>Nom complet</label>
                        <input type="text" name="nom_contact"
                               value="<?= $nom_contact ?>"
                               placeholder="Ex: Madjib Soon"
                               <?= isset($_SESSION['id_utilisateur']) && $_SESSION['role'] == 'client' ? 'readonly' : '' ?>>
                    </div>

                    <div class="champ-groupe">
                        <label>Email</label>
                        <input type="email" name="email_contact"
                               value="<?= $email_contact ?>"
                               placeholder="votre@email.com"
                               <?= isset($_SESSION['id_utilisateur']) && $_SESSION['role'] == 'client' ? 'readonly' : '' ?>>
                    </div>

                    <div class="champ-groupe">
                        <label>Message</label>
                        <textarea name="message_contact"
                                  placeholder="Votre message ici..."></textarea>
                    </div>

                    <input type="submit" name="btn" value="Envoyer"
                           class="bouton bouton-primaire bouton-plein">

                </form>
            </div>

        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>