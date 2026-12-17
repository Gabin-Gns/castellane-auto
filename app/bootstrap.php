<?php // ----------------- INITIALISATION ET FONCTIONS COMMUNES DU SITE ----------------- //

declare(strict_types = 1);

/* =========================================================
 * 1. Configuration, session et en-têtes HTTP
 * ========================================================= */

$config = require dirname(__DIR__) . '/config.php';
date_default_timezone_set($config['timezone']);

if (session_status() === PHP_SESSION_NONE) {
    session_name('castellane_session');
    session_start([
        'use_strict_mode' => true,
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Frame-Options: SAMEORIGIN');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; form-action 'self'; frame-ancestors 'self'; base-uri 'self'");

/* =========================================================
 * 2. Outils généraux
 * ========================================================= */

function cfg(): array
{
    return $GLOBALS['config'];
}

/** Échappe une valeur pour l'afficher dans du HTML. */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Construit une URL depuis la racine du projet, même appelée depuis /admin. */
function url(string $path = ''): string
{
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');

    if (basename($base) === 'admin') {
        $base = str_replace('\\', '/', dirname($base));
    }

    return ($base === '/' || $base === '.' ? '' : $base) . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function date_fr(?string $value, bool $time = false): string
{
    if (!$value) {
        return 'Non renseigné';
    }
    try {
        return (new DateTimeImmutable($value))->format($time ? 'd/m/Y à H:i' : 'd/m/Y');
    } catch (Exception $ex) {
        return 'Date invalide';
    }
}

/** Vérifie qu'une chaîne est une vraie date au format AAAA-MM-JJ. */
function valid_date(string $value): bool
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $d && $d->format('Y-m-d') === $value;
}

/** Retourne un entier ≥ 1, ou 0 si la valeur n'est pas un identifiant valide. */
function positive_id($value): int
{
    return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
}

/** 90 → "1 h 30" */
function duration_label(int $minutes): string
{
    return intdiv($minutes, 60) . ' h ' . str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT);
}

/* =========================================================
 * 3. Base de données
 * ========================================================= */

/**
 * Connexion PDO réutilisée pendant toute la requête.
 * db(false) se connecte au serveur sans sélectionner de base (utile à l'installation).
 */
function db(bool $withDatabase = true): PDO
{
    static $connections = [];
    $key = (int) $withDatabase;

    if (!isset($connections[$key])) {
        $c = cfg();

        if (!preg_match('/^[a-zA-Z0-9_]+$/', $c['db_name'])) {
            throw new RuntimeException('Nom de base invalide dans config.php.');
        }

        $dsn = 'mysql:host=' . $c['db_host'] . ';port=' . $c['db_port'] . ';charset=utf8mb4';
        if ($withDatabase) {
            $dsn .= ';dbname=' . $c['db_name'];
        }

        $connections[$key] = new PDO($dsn, $c['db_user'], $c['db_password'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $connections[$key]->exec("SET SESSION sql_mode='STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
    }

    return $connections[$key];
}

/** Exécute une requête préparée et renvoie le résultat. */
function query(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement;
}

/*
 * Les pages écrivent dans une transaction. Le verrou nommé sérialise les écritures
 * de cette application : deux réservations simultanées ne valident pas le même créneau.
 * Les autres logiciels doivent respecter le même protocole s'ils écrivent dans la base.
 */
function write_transaction(callable $operation)
{
    $pdo  = db();
    $name = 'cae_' . substr(hash('sha256', cfg()['db_name']), 0, 24);

    // Prise du verrou (attente maximale : 8 secondes)
    $stmt = $pdo->prepare('SELECT GET_LOCK(?, 8)');
    $stmt->execute([$name]);
    if ((int) $stmt->fetchColumn() !== 1) {
        throw new RuntimeException('La base est occupée. Réessayez dans quelques secondes.');
    }

    try {
        $pdo->beginTransaction();
        $result = $operation();
        $pdo->commit();
        return $result;
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    } finally {
        $stmt = $pdo->prepare('SELECT RELEASE_LOCK(?)');
        $stmt->execute([$name]);
    }
}

/** Traduit une erreur SQL en message compréhensible, sans détail technique. */
function safe_db_error(Throwable $ex): string
{
    error_log('[Castellane] ' . $ex->getMessage());

    if ($ex instanceof PDOException) {
        $messages = [
            1451 => 'Suppression impossible : des leçons ou des véhicules utilisent encore cette fiche.',
            1062 => 'Cette immatriculation, cet identifiant ou ce nom de modèle existe déjà.',
            1452 => 'Une ressource sélectionnée n’existe plus. Rechargez la page.',
            1644 => 'Créneau refusé : une ressource est occupée ou le véhicule est en entretien.',
        ];
        $driver = (int) ($ex->errorInfo[1] ?? 0);
        if (isset($messages[$driver])) {
            return $messages[$driver];
        }
    }

    return 'L’opération n’a pas pu être effectuée. Vérifiez la connexion et les données saisies.';
}

/* =========================================================
 * 4. Sécurité
 * ========================================================= */

/** Champ caché contenant le jeton CSRF de la session. */
function csrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function check_csrf(): void
{
    $sent = $_POST['csrf'] ?? null;

    if (empty($_SESSION['csrf']) || !is_string($sent) || !hash_equals($_SESSION['csrf'], $sent)) {
        http_response_code(403);
        exit('Formulaire expiré. Revenez à la page précédente et rechargez-la.');
    }
}

function require_admin(): void
{
    if (empty($_SESSION['admin_id'])) {
        redirect('login.php');
    }
    header('Cache-Control: no-store');
}

/* =========================================================
 * 5. Messages à l'utilisateur
 * ========================================================= */

/** Enregistre un message à afficher sur la page suivante. */
function flash(string $message): void
{
    $_SESSION['flash'] = $message;
}

function show_flash(): void
{
    if (isset($_SESSION['flash'])) {
        echo '<div class="notice success" role="status">' . e($_SESSION['flash']) . '</div>';
        unset($_SESSION['flash']);
    }
}

function errors(array $messages): void
{
    if (!$messages) {
        return;
    }
    ?>
    <div class="notice error" role="alert">
        <strong>Veuillez vérifier la saisie.</strong>
        <ul>
            <?php foreach ($messages as $m): ?>
                <li><?= e($m) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php
}

/* =========================================================
 * 6. Petits éléments d'affichage
 * ========================================================= */

function status_badge(string $status): string
{
    $map = [
        'planifiee'  => ['blue',   'Programmée'],
        'realisee'   => ['green',  'Réalisée'],
        'annulee'    => ['red',    'Annulée'],
        'disponible' => ['green',  'Disponible'],
        'entretien'  => ['yellow', 'En entretien'],
    ];
    [$color, $label] = $map[$status] ?? ['blue', $status];

    return '<span class="badge ' . e($color) . '">' . e($label) . '</span>';
}

/** Symboles décoratifs : le texte du lien reste toujours visible. */
function icon(string $name): string
{
    $map = [
        'planning'       => '▦',
        'lecons'         => '▤',
        'eleves'         => '♙',
        'moniteurs'      => '♙',
        'voitures'       => '▱',
        'modeles'        => '◇',
        'bilan'          => '▥',
        'disponibilites' => '⌕',
    ];
    return '<span class="navicon" aria-hidden="true">' . ($map[$name] ?? '•') . '</span>';
}

function logo(): string
{
    return '<span class="logo-box"><img src="' . e(url('assets/images/logo.png')) . '" alt="CAE"></span>';
}

/* =========================================================
 * 7. Mise en page (en-tête et pied de page)
 * ========================================================= */

function page_start(string $title, string $active = '', bool $admin = false): void
{
    $name = cfg()['site']['name'];
    ?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="description" content="Castellane Auto : formations à la conduite et suivi administratif des leçons.">
    <title><?= e($title) ?> — <?= e($name) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>">
    <script defer src="assets/script.js"></script>
</head>
<body class="<?= $admin ? 'admin' : 'public' ?>">
<a class="skip" href="#contenu">Aller au contenu</a>
    <?php
    if ($admin) {
        admin_header($title, $active);
    } else {
        public_header($active);
    }
    show_flash();
}

/** Barre latérale et en-tête de l'espace administratif. */
function admin_header(string $title, string $active): void
{
    $links = [
        'planning'       => ['planning.php',               'Planning'],
        'lecons'         => ['lecons.php',                 'Leçons'],
        'eleves'         => ['fiches.php?type=eleve',      'Élèves'],
        'moniteurs'      => ['fiches.php?type=moniteur',   'Moniteurs'],
        'voitures'       => ['fiches.php?type=voiture',    'Véhicules'],
        'modeles'        => ['fiches.php?type=modele',     'Modèles'],
        'disponibilites' => ['disponibilites.php',         'Disponibilités'],
        'bilan'          => ['bilan.php',                  'Bilan et statistiques'],
        'messages'       => ['messages.php',               'Messages reçus'],
    ];
    ?>
<div class="shell">
    <aside class="sidebar">
        <a class="brand" href="<?= e(url('admin/planning.php')) ?>">
            <?= logo() ?>
            <span>Castellane Auto<small>Gestion administrative</small></span>
        </a>

        <nav aria-label="Navigation de gestion">
            <?php foreach ($links as $key => [$path, $label]): ?>
                <a<?= $key === $active ? ' aria-current="page"' : '' ?> href="<?= e(url('admin/' . $path)) ?>"><?= icon($key) ?><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-bottom">
            <a href="<?= e(url('index.php')) ?>">Voir le site vitrine ↗</a>
            <form method="post" action="<?= e(url('logout.php')) ?>">
                <?= csrf() ?>
                <button class="logout">Se déconnecter</button>
            </form>
        </div>
    </aside>

    <div class="workspace">
        <header class="admin-header">
            <div>
                <span class="eyebrow">Castellane Auto</span>
                <h1><?= e($title) ?></h1>
            </div>
            <span class="account"><?= e($_SESSION['admin_name'] ?? 'Administrateur') ?></span>
        </header>
        <main id="contenu" class="admin-content">
    <?php
}

/** En-tête du site vitrine. */
function public_header(string $active): void
{
    $links = [
        'accueil'     => ['index.php',       'Accueil'],
        'formations'  => ['formations.php',  'Formations et permis'],
        'prestations' => ['prestations.php', 'Prestations'],
        'contact'     => ['contact.php',     'Nous contacter'],
    ];
    ?>
<header class="site-header">
    <div class="site-header-inner">
        <a class="brand" href="<?= e(url('index.php')) ?>">
            <?= logo() ?>
            <span>Castellane Auto<small>Auto-école à Cholet</small></span>
        </a>

        <button class="menu-toggle" aria-expanded="false" aria-controls="site-nav">Menu ☰</button>

        <nav id="site-nav" aria-label="Navigation principale">
            <?php foreach ($links as $key => [$path, $label]): ?>
                <a<?= $key === $active ? ' aria-current="page"' : '' ?> href="<?= e(url($path)) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
    </div>
</header>
<main id="contenu">
    <?php
}

function page_end(bool $admin = false): void
{
    if ($admin) {
        echo '</main></div></div>';
    } else {
        public_footer();
    }
    echo '</body></html>';
}

/** Pied de page du site vitrine. */
function public_footer(): void
{
    $site = cfg()['site'];
    ?>
</main>
<footer class="site-footer">
    <div class="container footer-grid">
        <a class="brand" href="<?= e(url('index.php')) ?>">
            <?= logo() ?>
            <span>Castellane Auto<small>Votre permis, votre rythme.</small></span>
        </a>
        <p><?= e($site['address']) ?></p>
        <div>
            <a href="<?= e(url('contact.php')) ?>">Nous contacter</a><br>
            <a href="<?= e(url('login.php')) ?>">Accès administratif</a>
        </div>
    </div>
    <div class="container footer-bottom">
        © <?= date('Y') ?> Castellane Auto<?= $site['school_project'] ? ' · Projet pédagogique BTS SIO · Établissement fictif' : '' ?>
    </div>
</footer>
    <?php
}

/* =========================================================
 * 8. Pages d'erreur
 * ========================================================= */

function connection_error(): void
{
    http_response_code(503);
    page_start('Connexion à la base');
    ?>
    <section class="container section">
        <p>La base de données est inaccessible. Vérifiez que MySQL est démarré dans Laragon et que les paramètres de config.php sont corrects.</p>
    </section>
    <?php
    page_end();
    exit;
}

/** Filet de sécurité : toute exception non attrapée affiche une page propre. */
set_exception_handler(function (Throwable $ex): void {
    error_log('[Castellane] ' . $ex->getMessage());

    if (headers_sent()) {
        echo '<p class="notice error">Une erreur est survenue. Rechargez la page ou consultez le journal PHP.</p>';
        return;
    }

    http_response_code(500);
    page_start('Erreur');
    ?>
    <section class="container section">
        <h1>Une erreur est survenue.</h1>
        <p>Vérifiez que MySQL est démarré et que la base a été installée. Le détail technique est enregistré dans le journal PHP.</p>
        <a class="button" href="<?= e(url('index.php')) ?>">Retour à l’accueil</a>
    </section>
    <?php
    page_end();
});