<?php //-----------------  PAGE DE CONTACT ----------------- //

require __DIR__ . '/app/bootstrap.php';

// ---------- 1. Initialisation ---------- //

$issues = [];
$values = ['nom'     => '', 'email'   => '', 'message' => ''];

// ---------- 2. Traitement du formulaire ---------- //

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    foreach ($values as $k => $_) {
        $values[$k] = trim((string) ($_POST[$k] ?? ''));
    }

    if ($values['nom'] === '' || mb_strlen($values['nom']) > 100) {
        $issues[] = 'Indiquez votre nom (100 caractères maximum).';
    }
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 254) {
        $issues[] = 'Indiquez une adresse e-mail valide.';
    }
    if (mb_strlen($values['message']) < 10 || mb_strlen($values['message']) > 5000) {
        $issues[] = 'Le message doit contenir entre 10 et 5 000 caractères.';
    }

    if (time() - ($_SESSION['last_contact'] ?? 0) < 60) {
        $issues[] = 'Patientez une minute avant d’envoyer un autre message.';
    }

    if (!$issues) {
        try {
            query(
                'INSERT INTO message_contact (nom, email, message) VALUES (?, ?, ?)',
                array_values($values)
            );
            $_SESSION['last_contact'] = time();
            flash('Votre message a été enregistré. L’équipe peut le consulter dans son espace administratif.');
            redirect('contact.php');
        } catch (Throwable $ex) {
            error_log($ex->getMessage());
            $issues[] = 'Le formulaire est momentanément indisponible. Vérifiez que la base du projet a été installée.';
        }
    }
}

// ---------- 3. Affichage ---------- //

$site = cfg()['site'];
page_start('Informations pratiques', 'contact');
?>

<section class="container section"> <!-- Section contact -->
    <div class="page-intro">
        <span class="eyebrow">Contact</span>
        <h1>Venez nous rencontrer à Cholet.</h1>
        <p>Une question sur votre projet ? L’équipe de Castellane Auto est à votre écoute.</p>
    </div>

    <div class="contact-layout">
        <div class="contact-details">
            <article>
                <h3>Adresse</h3>
                <p><?= e($site['address']) ?></p>
            </article>
            <article>
                <h3>Téléphone et e-mail</h3>
                <p><?= e($site['phone'] ?: 'À compléter') ?><br><?= e($site['email'] ?: 'À compléter') ?></p>
            </article>
            <article>
                <h3>Horaires d’accueil</h3>
                <p><?= e($site['hours'] ?: 'À compléter') ?></p>
            </article>
        </div>

        <form method="post" class="card contact-form">
            <?= csrf() ?>
            <h2>Écrivez-nous</h2>

            <?php errors($issues); ?>

            <div class="form-grid">
                <label>Nom <span class="required">*</span>
                    <input name="nom" maxlength="100"
                           value="<?= e($values['nom']) ?>"
                           autocomplete="name" required>
                </label>
                <label>E-mail <span class="required">*</span>
                    <input type="email" name="email" maxlength="254"
                           value="<?= e($values['email']) ?>"
                           autocomplete="email" required>
                </label>
            </div>

            <label>Votre message <span class="required">*</span>
                <textarea name="message" minlength="10" maxlength="5000" rows="6" required><?= e($values['message']) ?></textarea>
            </label>

            <button class="button">Envoyer le message</button>

            <p class="muted small" style="font-style : italic;">Les champs marqués * sont obligatoires.</p>
        </form>
    </div>
</section>

<?php page_end(); ?>