<?php //----------------- PAGE DES MESSAGES REÇUS ----------------- //
/*
 * Les messages du contact sont lus dans la base. e() neutralise le HTML saisi
 * avant affichage ; la suppression exige le jeton du formulaire.
 */

require dirname(__DIR__) . '/app/bootstrap.php';
require_admin();

$issues = [];

/* ---------- 1. Suppression d'un message ---------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $id = positive_id($_POST['id'] ?? 0);

    try {
        query('DELETE FROM message_contact WHERE id_message=?', [$id]);
        flash('Le message a été supprimé.');
        redirect('admin/messages.php');
    } catch (Throwable $ex) {
        $issues[] = safe_db_error($ex);
    }
}

/* ---------- 2. Lecture des messages ---------- */

$messages = query(
    'SELECT * FROM message_contact
     ORDER BY date_envoi DESC, id_message DESC
     LIMIT 200'
)->fetchAll();

/* ---------- 3. Affichage ---------- */

page_start('Messages reçus', 'messages', true);
errors($issues);
?>

<p>Messages du formulaire de contact. Les 200 plus récents sont affichés.</p>

<?php foreach ($messages as $m): ?>
    <article class="panel">
        <div class="section-heading">
            <div>
                <h2><?= e($m['nom']) ?></h2>
                <p><?= e($m['email']) ?> · <?= e(date_fr($m['date_envoi'], true)) ?></p>
            </div>

            <form method="post" data-confirm="Supprimer ce message ?">
                <?= csrf() ?>
                <input type="hidden" name="id" value="<?= (int) $m['id_message'] ?>">
                <button class="button danger">Supprimer</button>
            </form>
        </div>

        <p class="message-body"><?= nl2br(e($m['message'])) ?></p>
    </article>
<?php endforeach; ?>

<?php if (!$messages): ?>
    <div class="panel empty">Aucun message pour le moment.</div>
<?php endif; ?>

<?php page_end(true); ?>