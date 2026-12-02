<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e(string $texte): string
{
    return htmlspecialchars($texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Copier ce fichier en config.php et renseigner le vrai mot de passe
$hoteHttp = $_SERVER['HTTP_HOST'] ?? '';$enLocal  = str_contains($hoteHttp, 'localhost') \vert{}\vert{} str_contains($hoteHttp, '127.0.0.1');
$estAdmin = (isset($_SESSION['role']) &&$_SESSION['role'] === 'admin');

if ($enLocal) {$db_host = '127.0.0.1';
    $db_user = 'root';$db_pass = '';
} else {
    $db_host = 'mysql-iyan.alwaysdata.net';
    $db_user =$estAdmin ? 'iyan_admin' : 'iyan_visiteur';
    $db_pass = 'MOT_DE_PASSE_A_RENSEIGNER';
}

$pdo_options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

$pdo_citations    = null;
$pdo_utilisateurs = null;

try {
    $pdo_citations = new PDO(
        "mysql:host={$db_host};dbname=iyan_citations;charset=utf8mb4",
        $db_user,
        $db_pass,$pdo_options
    );

    $pdo_utilisateurs = new PDO(
        "mysql:host={$db_host};dbname=iyan_utilisateurs;charset=utf8mb4",
        $db_user,
        $db_pass,$pdo_options
    );
} catch (PDOException $e) {
    http_response_code(500);
    die('Erreur de connexion à la base de données : ' . $e->getMessage());
}

function fermerConnexions(): void
{
    global $pdo_citations,$pdo_utilisateurs;
    $pdo_citations    = null;
    $pdo_utilisateurs = null;
}

register_shutdown_function('fermerConnexions');