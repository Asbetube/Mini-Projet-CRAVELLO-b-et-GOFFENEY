<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$estConnecte = isset($_SESSION['login']);
$estAdmin    = (isset($_SESSION['role']) && $_SESSION['role'] === 'admin');

$fondsDisponibles = [
    'img/fond1.jpg' => 'Ciel étoilé (fond1.jpg)',
    'img/fond2.jpg' => 'Bibliothèque ancienne (fond2.jpg)',
    'img/fond3.jpg' => 'Désert au crépuscule (fond3.jpg)',
];

$erreurs      = [];
$succes       = false;
$auteur       = '';
$texte        = '';
$imageChoisie = 'img/fond1.jpg';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $erreurs[] = 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
    }

    $auteur       = trim((string) ($_POST['auteur'] ?? ''));
    $texte        = trim((string) ($_POST['texte'] ?? ''));
    $imageChoisie = (string) ($_POST['image_preset'] ?? 'img/fond1.jpg');

    if ($auteur === '' || mb_strlen($auteur) > 100) {
        $erreurs[] = 'Le nom de l\'auteur est obligatoire (100 caractères maximum).';
    }

    if ($texte === '' || mb_strlen($texte) > 1000) {
        $erreurs[] = 'Le texte de la citation est obligatoire (1 000 caractères maximum).';
    }

    $cheminImage = $imageChoisie;

    // Gestion optionnelle d'une image personnalisée (vérification réelle du type MIME)
    if (isset($_FILES['image_upload']) && $_FILES['image_upload']['error'] !== UPLOAD_ERR_NO_FILE) {
        $fichier = $_FILES['image_upload'];

        if ($fichier['error'] !== UPLOAD_ERR_OK) {
            $erreurs[] = 'Erreur lors du transfert de l\'image.';
        } elseif ($fichier['size'] > 2 * 1024 * 1024) {
            $erreurs[] = 'L\'image ne doit pas dépasser 2 Mo.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime  = $finfo->file($fichier['tmp_name']);
            $mimesAutorises = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ];

            if (!isset($mimesAutorises[$mime])) {
                $erreurs[] = 'Format d\'image non autorisé (JPG, PNG ou WebP uniquement).';
            } else {
                $nomFichier  = 'upload_' . bin2hex(random_bytes(8)) . '.' . $mimesAutorises[$mime];
                $destination = __DIR__ . '/img/' . $nomFichier;

                if (move_uploaded_file($fichier['tmp_name'], $destination)) {
                    $cheminImage = 'img/' . $nomFichier;
                } else {
                    $erreurs[] = 'Impossible d\'enregistrer l\'image sur le serveur.';
                }
            }
        }
    } elseif (!array_key_exists($cheminImage, $fondsDisponibles)) {
        $erreurs[] = 'Veuillez sélectionner une image de fond valide.';
    }

    if (empty($erreurs)) {
        $stmt = $pdo_citations->prepare(
            'INSERT INTO citations (auteur, texte, image) VALUES (:auteur, :texte, :image)'
        );
        $stmt->execute([
            ':auteur' => $auteur,
            ':texte'  => $texte,
            ':image'  => $cheminImage,
        ]);

        $succes       = true;
        $auteur       = '';
        $texte        = '';
        $imageChoisie = 'img/fond1.jpg';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter une citation — Dictionnaire de Citations</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="page-form">
    <header class="navbar">
        <a href="index.php" class="brand">Dictionnaire de Citations</a>
        <nav class="nav-links">
            <a href="index.php" class="btn btn-outline">Retour au carrousel</a>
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

    <main class="container">
        <section class="form-card">
            <h1>Ajouter une citation</h1>
            <p class="subtitle">Enrichissez le dictionnaire avec une nouvelle citation littéraire.</p>

            <?php if ($succes): ?>
                <div class="alert alert-success">
                    Citation ajoutée avec succès !
                    <a href="index.php" class="alert-link">Voir dans le carrousel</a>
                </div>
            <?php endif; ?>

            <?php if (!empty($erreurs)): ?>
                <div class="alert alert-error">
                    <ul>
                        <?php foreach ($erreurs as $erreur): ?>
                            <li><?= e($erreur) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="ajout.php" enctype="multipart/form-data" class="styled-form">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

                <div class="form-group">
                    <label for="auteur">Auteur</label>
                    <input
                        type="text"
                        id="auteur"
                        name="auteur"
                        maxlength="100"
                        required
                        placeholder="Ex. : Charles Baudelaire"
                        value="<?= e($auteur) ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="texte">Citation</label>
                    <textarea
                        id="texte"
                        name="texte"
                        rows="4"
                        maxlength="1000"
                        required
                        placeholder="Saisissez le texte de la citation..."
                    ><?= e($texte) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="image_preset">Image de fond prédéfinie</label>
                    <select id="image_preset" name="image_preset">
                        <?php foreach ($fondsDisponibles as $chemin => $libelle): ?>
                            <option value="<?= e($chemin) ?>" <?= $imageChoisie === $chemin ? 'selected' : '' ?>>
                                <?= e($libelle) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="image_upload">Ou importer votre propre fond (optionnel — JPG, PNG, WebP, max 2 Mo)</label>
                    <input
                        type="file"
                        id="image_upload"
                        name="image_upload"
                        accept="image/jpeg,image/png,image/webp"
                    >
                </div>

                <button type="submit" class="btn btn-primary btn-block">Enregistrer la citation</button>
            </form>
        </section>
    </main>
</body>
</html>