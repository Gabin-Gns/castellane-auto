<?php //-----------------  PAGE DE CONNEXION ----------------- //

require __DIR__ . '/app/bootstrap.php';

// ---------- 1. Déjà connecté ---------- //

if (!empty($_SESSION['admin_id'])) {
    redirect('admin/planning.php');
}

// ---------- 2. Traitement de la connexion ---------- //

$issues = [];
$login = '';

const MAX_LOGIN_ATTEMPTS = 5;
const LOGIN_LOCK_SECONDS = 300;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $login    = trim((string) ($_POST['login'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (time() < ($_SESSION['login_locked_until'] ?? 0)) {
        $issues[] = 'Trop de tentatives. Patientez cinq minutes.';
    } else {
        $user = query('SELECT * FROM admin WHERE identifiant_admin = ?', [$login])->fetch();

        if ($user && password_verify($password, $user['mot_de_passe_admin'])) {
            session_regenerate_id(true);

            $_SESSION['admin_id']   = $user['id_admin'];
            $_SESSION['admin_name'] = $user['prenom_admin'] . ' ' . $user['nom_admin'];
            unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);

            redirect('admin/planning.php');
        }

        $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;

        if ($_SESSION['login_attempts'] >= MAX_LOGIN_ATTEMPTS) {
            $_SESSION['login_locked_until'] = time() + LOGIN_LOCK_SECONDS;
            $_SESSION['login_attempts']     = 0;
        }

        $issues[] = 'Identifiant ou mot de passe incorrect.';
    }
}

// ---------- 4. Affichage ---------- //

page_start('Connexion administrative');
?>

<section class="container section narrow">
    <span class="eyebrow">Espace administratif</span>
    <h1>Heureux de vous retrouver.</h1>
    <p>Connectez-vous pour organiser les leçons et suivre les élèves.</p>

        <form method="post" class="card">
            <?= csrf() ?>
            <?php errors($issues); ?>

            <label>Identifiant
                <input name="login" autocomplete="username" value="<?= e($login) ?>" maxlength="100" required>
            </label>
            <label>Mot de passe
                <input type="password" name="password" autocomplete="current-password" required>
            </label>

            <button class="button">Se connecter</button>
        </form>
</section>

<?php page_end(); ?>