<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

// Accès strictement réservé à l'administrateur
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$message = '';
$erreur  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $id    = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $erreur = 'Jeton de sécurité invalide.';
    } elseif ($id === false || $id === null || $id <= 0) {
        $erreur = 'Identifiant de citation invalide.';
    } else {
        // Récupérer l'image avant suppression pour nettoyer les fichiers uploadés
        $stmtSelect = $pdo_citations->prepare('SELECT image FROM citations WHERE id = :id');
        $stmtSelect->execute([':id' => $id]);
        $citation = $stmtSelect->fetch();

        if ($citation) {
            $stmtDelete = $pdo_citations->prepare('DELETE FROM citations WHERE id = :id');
            $stmtDelete->execute([':id' => $id]);

            // Ne supprimer le fichier sur disque que s'il s'agit d'un upload personnalisé
            if (strpos($citation['image'], 'img/upload_') === 0) {
                $cheminComplet = __DIR__ . '/' . $citation['image'];
                if (is_file($cheminComplet)) {
                    unlink($cheminComplet);
                }
            }

            $message = 'La citation n°' . $id . ' a bien été supprimée.';
        } else {
            $erreur = 'Citation introuvable.';
        }
    }
}

$stmt = $pdo_citations->query('SELECT id, auteur, texte, image FROM citations ORDER BY id DESC');
$citations = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modération — Dictionnaire de Citations</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="page-form">
    <header class="navbar">
        <a href="index.php" class="brand">Dictionnaire de Citations</a>
        <nav class="nav-links">
            <a href="index.php" class="btn btn-outline">Retour au carrousel</a>
            <a href="ajout.php" class="btn btn-primary">+ Ajouter</a>
            <span class="user-badge">
                <?= e($_SESSION['login']) ?> (<?= e($_SESSION['role']) ?>)
            </span>
            <a href="logout.php" class="btn btn-outline">Déconnexion</a>
        </nav>
    </header>

    <main class="container container-wide">
        <section class="form-card">
            <h1>Modération des citations</h1>
            <p class="subtitle">Espace administrateur — supprimez les citations indésirables.</p>

            <?php if ($message !== ''): ?>
                <div class="alert alert-success"><?= e($message) ?></div>
            <?php endif; ?>

            <?php if ($erreur !== ''): ?>
                <div class="alert alert-error"><?= e($erreur) ?></div>
            <?php endif; ?>

            <?php if (empty($citations)): ?>
                <p>Aucune citation présente dans la base de données.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Auteur</th>
                                <th>Citation</th>
                                <th>Image</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($citations as $citation): ?>
                                <tr>
                                    <td><?= (int) $citation['id'] ?></td>
                                    <td><strong><?= e($citation['auteur']) ?></strong></td>
                                    <td><?= e($citation['texte']) ?></td>
                                    <td><?= e($citation['image']) ?></td>
                                    <td>
                                        <form
                                            method="post"
                                            action="supprimer.php"
                                            onsubmit="return confirm('Supprimer définitivement cette citation ?');"
                                        >
                                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="id" value="<?= (int) $citation['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>