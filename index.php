<?php
declare(strict_types=1);
session_start();

/* Fonctions communes */
function h(?string $value): string
{
    return htmlspecialchars(
        $value ?? '',
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

function isAdmin(): bool
{
    return ($_SESSION['user']['role'] ?? '') === 'admin';
}

function flash(string $message, string $kind = 'success'): void
{
    $_SESSION['flash'] = [$message, $kind];
}

function csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function requirePost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Méthode non autorisée.');
    }

    $token = (string) ($_POST['csrf'] ?? '');
    if (!hash_equals(csrf(), $token)) {
        http_response_code(403);
        exit('Session expirée. Rechargez la page.');
    }
}

/* Connexion à la base de données */
$config = require __DIR__ . '/config.php';
$database = $config['databases'][$config['target']] ?? null;

if (!$database) {
    http_response_code(500);
    exit('Configuration de base de données invalide.');
}

try {
    $pdo = new PDO(
        $database['dsn'],
        $database['user'],
        $database['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    error_log('Database connection failed: ' . $exception->getMessage());

    $mysqlCode = (int) ($exception->errorInfo[1] ?? $exception->getCode());
    switch ($mysqlCode) {
        case 1049:
            $message = 'La base dictionnaire_citations est introuvable. Importez schema.sql dans phpMyAdmin, puis rechargez cette page.';
            break;
        case 1045:
            $message = 'MySQL refuse les identifiants. Vérifiez les paramètres de connexion dans config.php.';
            break;
        case 2002:
        case 2003:
            $message = 'Le serveur MySQL ne répond pas. Démarrez MySQL et vérifiez l’hôte et le port dans config.php.';
            break;
        default:
            $message = strpos($exception->getMessage(), 'could not find driver') !== false
                ? 'Le pilote PHP PDO MySQL est désactivé. Activez pdo_mysql dans la configuration PHP.'
                : 'Connexion MySQL impossible. Consultez le journal PHP et vérifiez config.php.';
            break;
    }

    http_response_code(503);
    exit(h($message));
}

/* Traitement des formulaires */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost();
    $action = (string) ($_POST['action'] ?? '');

    switch ($action) {
        case 'login':
            $username = trim((string) ($_POST['username'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');

            $statement = $pdo->prepare(
                'SELECT id, username, password_hash, role FROM users WHERE username = ?'
            );
            $statement->execute([$username]);
            $user = $statement->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (int) $user['id'],
                    'username' => $user['username'],
                    'role' => $user['role'],
                ];
                flash('Connexion réussie.');
            } else {
                flash('Identifiant ou mot de passe incorrect.', 'error');
            }
            break;

        case 'register':
            if (!empty($_SESSION['user'])) {
                flash('Vous êtes déjà connecté.', 'error');
                break;
            }
            $username = trim((string) ($_POST['register_username'] ?? ''));
            $password = (string) ($_POST['register_password'] ?? '');
            $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');

            if (!preg_match('/^[\p{L}\p{N}_.-]{3,80}$/u', $username)) {
                flash('Choisissez un identifiant de 3 à 80 caractères (lettres, chiffres, point, tiret ou souligné).', 'error');
                break;
            }

            if (mb_strlen($password) < 8) {
                flash('Le mot de passe doit contenir au moins 8 caractères.', 'error');
                break;
            }

            if ($password !== $passwordConfirmation) {
                flash('Les deux mots de passe ne correspondent pas.', 'error');
                break;
            }

            try {
                $statement = $pdo->prepare(
                    'INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)'
                );
                $statement->execute([
                    $username,
                    password_hash($password, PASSWORD_DEFAULT),
                    'visitor',
                ]);

                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (int) $pdo->lastInsertId(),
                    'username' => $username,
                    'role' => 'visitor',
                ];
                flash('Compte créé. Vous êtes connecté.');
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') {
                    flash('Cet identifiant est déjà utilisé. Choisissez-en un autre.', 'error');
                } else {
                    error_log('Account registration failed: ' . $exception->getMessage());
                    flash('La création du compte a échoué. Réessayez.', 'error');
                }
            }
            break;
        case 'logout':
            unset($_SESSION['user']);
            session_regenerate_id(true);
            flash('Vous êtes déconnecté.');
            break;

        case 'add_quote':
            if (empty($_SESSION['user'])) {
                flash('Connectez-vous pour déposer une citation.', 'error');
                break;
            }
            $text = trim((string) ($_POST['text'] ?? ''));
            $author = trim((string) ($_POST['author'] ?? ''));

            if ($text === '' || mb_strlen($text) > 2000 || mb_strlen($author) > 160) {
                flash('Citation invalide (2 000 caractères maximum).', 'error');
                break;
            }

            $statement = $pdo->prepare(
                'INSERT INTO quotes (text, author, submitted_by) VALUES (?, ?, ?)'
            );
            $statement->execute([
                $text,
                $author ?: null,
                $_SESSION['user']['id'] ?? null,
            ]);
            flash('Citation déposée et ajoutée au dictionnaire.');
            break;

        case 'delete_quote':
            if (!isAdmin()) {
                http_response_code(403);
                exit('Action réservée à l’administrateur.');
            }

            $statement = $pdo->prepare('DELETE FROM quotes WHERE id = ?');
            $statement->execute([(int) ($_POST['id'] ?? 0)]);
            flash('Citation supprimée.');
            break;

        default:
            http_response_code(403);
            exit('Action non autorisée.');
    }

    $redirect = 'index.php';
    if (($action === 'add_quote' || $action === 'register') && empty($_SESSION['user'])) {
        $redirect .= '#connexion';
    } elseif (isset($_GET['admin']) && isAdmin()) {
        $redirect .= '#connexion';
    } elseif (isset($_GET['admin']) && isAdmin()) {
        $redirect .= '?admin=1';
    }

    header('Location: ' . $redirect);
    exit;
}

/* Données affichées par la page */
$quotes = $pdo
    ->query('SELECT id, text, author, work FROM quotes ORDER BY created_at DESC, id DESC')
    ->fetchAll();

$quoteCount = count($quotes);
$flashMessage = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$adminView = isset($_GET['admin']) && isAdmin();
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta
        name="description"
        content="Un dictionnaire participatif de citations littéraires."
    >
    <title>Dictionnaire de citations</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar">
    <a class="brand" href="index.php" aria-label="Accueil du dictionnaire">
        <span class="brand-mark">❝</span>
        <span>Dictionnaire <em>de citations</em></span>
    </a>

    <nav aria-label="Navigation principale">
        <a href="#deposer">Déposer une citation</a>

        <?php if (isAdmin()): ?>
            <a href="?admin=1">Administration</a>
        <?php endif; ?>

        <?php if (!empty($_SESSION['user'])): ?>
            <span class="user-chip">
                <?= h($_SESSION['user']['username']) ?>
                <?= isAdmin() ? ' · admin' : '' ?>
            </span>
            <form method="post" class="inline">
                <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                <input type="hidden" name="action" value="logout">
                <button class="nav-button">Déconnexion</button>
            </form>
        <?php else: ?>
            <a href="#connexion">Connexion</a>
        <?php endif; ?>
    </nav>
</header>

<main>
    <?php if ($flashMessage): ?>
        <div class="notice <?= h($flashMessage[1]) ?>" role="status">
            <?= h($flashMessage[0]) ?>
        </div>
    <?php endif; ?>

    <section class="hero" id="citations" aria-label="Carrousel de citations">
        <div
            class="hero-art"
            role="img"
            aria-label="Photographie inspirante"
            id="heroImage"
        >
            <div class="image-credit">UNE IMAGE, UN INSTANT</div>
        </div>

        <div class="hero-copy">
            <p class="eyebrow">LE DICTIONNAIRE VIVANT</p>

            <?php if ($quotes): ?>
                <div class="quote-carousel" aria-live="polite">
                    <?php foreach ($quotes as $index => $quote): ?>
                        <article
                            class="quote-card<?= $index === 0 ? ' active' : '' ?>"
                            data-index="<?= $index ?>"
                        >
                            <span class="quote-mark" aria-hidden="true">“</span>
                            <blockquote><?= nl2br(h($quote['text'])) ?></blockquote>

                            <div class="quote-by">
                                <span class="rule" aria-hidden="true"></span>
                                <span>
                                    <strong>
                                        <?= h($quote['author'] ?: 'Auteur inconnu') ?>
                                    </strong>
                                    <?php if ($quote['work']): ?>
                                        <small><?= h($quote['work']) ?></small>
                                    <?php endif; ?>
                                </span>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <div class="hero-carousel-footer">
                    <div class="progress" aria-hidden="true">
                        <span id="progressBar"></span>
                    </div>
                    <div class="carousel-controls">
                        <span id="counter">
                            01 / <?= str_pad((string) $quoteCount, 2, '0', STR_PAD_LEFT) ?>
                        </span>
                        <button aria-label="Citation précédente" id="prev">←</button>
                        <button aria-label="Citation suivante" id="next">→</button>
                    </div>
                </div>
                <p class="carousel-note">
                    Une nouvelle citation toutes les 15 secondes
                </p>
            <?php else: ?>
                <div class="empty-state">
                    Le dictionnaire attend sa première citation.<br>
                    <a href="#deposer">Ajoutez les mots qui vous accompagnent.</a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="contribute" id="deposer">
        <div>
            <p class="eyebrow">À VOTRE TOUR</p>
            <h2>Une phrase vous accompagne ?</h2>
            <p>
                Déposez-la ici. Elle rejoindra le dictionnaire et sera visible par tous.
            </p>
        </div>

        <?php if (!empty($_SESSION['user'])): ?>
            <form method="post" class="form-card">
                <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                <input type="hidden" name="action" value="add_quote">

                <label for="text">Votre citation <span>*</span></label>
                <textarea
                    id="text"
                    name="text"
                    maxlength="2000"
                    required
                    placeholder="Les mots ont le pouvoir de…"
                ></textarea>

                <label for="author">Auteur</label>
                <input
                    id="author"
                    name="author"
                    maxlength="160"
                    placeholder="Ex. Victor Hugo"
                >

                <button class="button" type="submit">
                    Déposer la citation <span>↗</span>
                </button>
            </form>
        <?php else: ?>
            <div class="form-card">
                <p>
                    Connectez-vous pour déposer une citation.
                    <a href="#connexion">Accéder à la connexion</a>
                </p>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($adminView): ?>
        <section class="admin-panel">
            <p class="eyebrow">ESPACE ADMINISTRATEUR</p>
            <h2>Gérer les citations</h2>

            <?php if ($quotes): ?>
                <div class="admin-list">
                    <?php foreach ($quotes as $quote): ?>
                        <div class="admin-row">
                            <span>
                                <?= h(mb_strimwidth($quote['text'], 0, 115, '…')) ?>
                                <small>
                                    <?= h($quote['author'] ?: 'Auteur inconnu') ?>
                                </small>
                            </span>

                            <form
                                method="post"
                                onsubmit="return confirm('Supprimer cette citation ?')"
                            >
                                <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                                <input type="hidden" name="action" value="delete_quote">
                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= (int) $quote['id'] ?>"
                                >
                                <button class="delete-button" type="submit">
                                    Supprimer
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p>Aucune citation à gérer.</p>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if (empty($_SESSION['user'])): ?>
        <section class="login-section" id="connexion">
            <div class="auth-intro">
                <p class="eyebrow">VOTRE ESPACE</p>
                <h2>Rejoignez le dictionnaire</h2>
                <p>
                    Connectez-vous ou créez un compte visiteur pour déposer vos citations.
                </p>
            </div>

            <div class="auth-forms">
                <form method="post" class="login-card">
                    <h3>Connexion</h3>
                    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                    <input type="hidden" name="action" value="login">

                    <label for="login-username">Identifiant</label>
                    <input
                        id="login-username"
                        name="username"
                        autocomplete="username"
                        required
                    >

                    <label for="login-password">Mot de passe</label>
                    <input
                        id="login-password"
                        type="password"
                        name="password"
                        autocomplete="current-password"
                        required
                    >

                    <button class="button" type="submit">
                        Se connecter <span>→</span>
                    </button>
                </form>

                <form method="post" class="login-card register-card">
                    <h3>Créer un compte visiteur</h3>
                    <input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
                    <input type="hidden" name="action" value="register">

                    <label for="register-username">Identifiant</label>
                    <input
                        id="register-username"
                        name="register_username"
                        autocomplete="username"
                        minlength="3"
                        maxlength="80"
                        required
                    >

                    <label for="register-password">Mot de passe (8 caractères minimum)</label>
                    <input
                        id="register-password"
                        type="password"
                        name="register_password"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >

                    <label for="password-confirmation">Confirmer le mot de passe</label>
                    <input
                        id="password-confirmation"
                        type="password"
                        name="password_confirmation"
                        autocomplete="new-password"
                        minlength="8"
                        required
                    >

                    <button class="button" type="submit">
                        Créer mon compte <span>↗</span>
                    </button>
                </form>
            </div>
        </section>
    <?php endif; ?>
</main>

<footer>
    <a class="brand" href="index.php">
        <span class="brand-mark">❝</span>
        <span>Dictionnaire <em>de citations</em></span>
    </a>
    <span>Un projet littéraire participatif</span>
    <span><?= h(date('Y')) ?></span>
</footer>

<script>
    window.quoteCount = <?= $quoteCount ?>;
</script>
<script src="app.js" defer></script>
</body>
</html>