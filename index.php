<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$stmt = $pdo_citations->query('SELECT id, auteur, texte, image FROM citations ORDER BY id ASC');
$citations = $stmt->fetchAll();

$estConnecte = isset($_SESSION['login']);
$estAdmin    = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dictionnaire de citations littéraires</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="navbar">
        <a href="index.php" class="brand">Dictionnaire de Citations</a>
        <nav class="nav-links">
            <a href="ajout.php" class="btn btn-primary">+ Ajouter une citation</a>
            <?php if ($estAdmin): ?>
                <a href="supprimer.php" class="btn btn-danger">Modération</a>
            <?php endif; ?>
            <?php if ($estConnecte): ?>
                <span class="user-badge">
                    <?= e($_SESSION['login']) ?> (<?= e($_SESSION['role']) ?>)
                </span>
                <a href="logout.php" class="btn btn-outline">Déconnexion</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-outline">Connexion</a>
            <?php endif; ?>
        </nav>
    </header>

    <main class="carousel-wrapper">
        <?php if (empty($citations)): ?>
            <div class="empty-state">
                <h1>Aucune citation enregistrée</h1>
                <p>Ajoutez la première citation pour lancer le carrousel.</p>
                <a href="ajout.php" class="btn btn-primary">Ajouter une citation</a>
            </div>
        <?php else: ?>
            <section class="carousel" id="citation-carousel" aria-label="Carrousel de citations">
                <div class="slides-container">
                    <?php foreach ($citations as $index => $citation): ?>
                        <?php $estActive = ($index === 0); ?>
                        <article
                            class="slide<?= $estActive ? ' active' : '' ?>"
                            style="background-image: url('<?= e($citation['image']) ?>');"
                            aria-hidden="<?= $estActive ? 'false' : 'true' ?>"
                        >
                            <div class="slide-overlay">
                                <div class="quote-card">
                                    <blockquote class="quote-text">
                                        &laquo;&nbsp;<?= e($citation['texte']) ?>&nbsp;&raquo;
                                    </blockquote>
                                    <cite class="quote-author">— <?= e($citation['auteur']) ?></cite>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <?php if (count($citations) > 1): ?>
                    <button type="button" class="carousel-btn prev" id="btn-prev" aria-label="Citation précédente">&#10094;</button>
                    <button type="button" class="carousel-btn next" id="btn-next" aria-label="Citation suivante">&#10095;</button>

                    <div class="carousel-dots" id="carousel-dots" role="tablist" aria-label="Choisir une citation">
                        <?php foreach ($citations as $index => $citation): ?>
                            <button
                                type="button"
                                class="dot<?= $index === 0 ? ' active' : '' ?>"
                                data-index="<?= $index ?>"
                                aria-label="Afficher la citation <?= $index + 1 ?>"
                            ></button>
                        <?php endforeach; ?>
                    </div>

                    <div class="progress-track" aria-hidden="true">
                        <div class="progress-bar" id="progress-bar"></div>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </main>

    <script src="js/script.js"></script>
</body>
</html>