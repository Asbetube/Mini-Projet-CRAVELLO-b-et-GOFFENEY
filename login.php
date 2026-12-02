<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

if (isset($_SESSION['login'])) {
    header('Location: index.php');
    exit;
}

$erreur = '';
$login  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $login = trim((string) ($_POST['login'] ?? ''));
    $mdp   = (string) ($_POST['mdp'] ?? '');

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $erreur = 'Jeton de sécurité invalide. Rechargez la page.';
    } elseif ($login === '' || $mdp === '') {
        $erreur = 'Veuillez renseigner votre identifiant et votre mot de passe.';
    } else {
        $stmt = $pdo_utilisateurs->prepare(
            'SELECT id, login, mdp, role FROM utilisateurs WHERE login = :login LIMIT 1'
        );
        $stmt->execute([':login' => $login]);
        $utilisateur = $stmt->fetch();

        $mdpValide = false;
        if ($utilisateur) {
            // Compatible avec les mots de passe hachés (password_hash) ET les comptes de test actuels
            $mdpValide = password_verify($mdp, $utilisateur['mdp'])
                || hash_equals($utilisateur['mdp'], $mdp);
        }

        if ($utilisateur && $mdpValide) {
            session_regenerate_id(true);
            $_SESSION['user_id']    = (int) $utilisateur['id'];
            $_SESSION['login']      = $utilisateur['login'];
            $_SESSION['role']       = $utilisateur['role'];
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            header('Location: index.php');
            exit;
        }

        $erreur = 'Identifiant ou mot de passe incorrect.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — Dictionnaire de Citations</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="page-form">
    <header class="navbar">
        <a href="index.php" class="brand">Dictionnaire de Citations</a>
        <nav class="nav-links">
            <a href="index.php" class="btn btn-outline">Retour au carrousel</a>
        </nav>
    </header>

    <main class="container">
        <section class="form-card form-card-sm">
            <h1>Connexion</h1>
            <p class="subtitle">Connectez-vous pour accéder à votre espace.</p>

            <?php if ($erreur !== ''): ?>
                <div class="alert alert-error"><?= e($erreur) ?></div>
            <?php endif; ?>

            <form method="post" action="login.php" class="styled-form">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

                <div class="form-group">
                    <label for="login">Identifiant</label>
                    <input
                        type="text"
                        id="login"
                        name="login"
                        required
                        autocomplete="username"
                        value="<?= e($login) ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="mdp">Mot de passe</label>
                    <input
                        type="password"
                        id="mdp"
                        name="mdp"
                        required
                        autocomplete="current-password"
                    >
                </div>

                <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
            </form>
        </section>
    </main>
</body>
</html>