<?php //----------------- PAGE D’AJOUT ET DE MODIFICATION D’UNE LEÇON ----------------- //
/*
 * Contrôleur du formulaire de leçon. La validation et l'enregistrement sont
 * confiés à app/lessons.php pour appliquer les mêmes règles en ajout et modification.
 * En cas d'erreur, $v conserve les valeurs du formulaire.
 */

require dirname(__DIR__) . '/app/bootstrap.php';
require_admin();
require dirname(__DIR__) . '/app/lessons.php';

/* ---------- 1. Leçon courante ---------- */

$id     = positive_id($_GET['id'] ?? 0);
$issues = [];

// Nouvelle leçon : valeurs par défaut, éventuellement préremplies par l'URL
$v = read_lesson_input(array_merge([
    'date'          => date('Y-m-d'),
    'heure'         => '09:00',
    'duree_minutes' => '60',
], $_GET));

// Leçon existante : on charge ses valeurs
if ($id) {
    $old = query('SELECT * FROM lecon WHERE id_lecon=?', [$id])->fetch();

    if (!$old) {
        flash('Cette leçon n’existe plus.');
        redirect('admin/lecons.php');
    }

    $v = read_lesson_input($old + [
        'date'  => substr($old['date_heure_debut'], 0, 10),
        'heure' => substr($old['date_heure_debut'], 11, 5),
    ]);
}

/* ---------- 2. Traitement POST ---------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    // Suppression
    if (($_POST['action'] ?? '') === 'delete' && $id) {
        try {
            write_transaction(fn() => query('DELETE FROM lecon WHERE id_lecon=?', [$id]));
            flash('La leçon a été supprimée.');
            redirect('admin/lecons.php');
        } catch (Throwable $ex) {
            $issues[] = safe_db_error($ex);
        }
    }

    // Ajout ou modification
    else {
        $v      = read_lesson_input($_POST);
        $issues = lesson_validation($v);

        if (!$issues) {
            try {
                $saved = save_lesson($v, $id);
                flash($id ? 'La leçon a été modifiée.' : 'La leçon a été créée.');
                redirect('admin/lecon.php?id=' . $saved);
            } catch (DomainException $ex) {
                $issues = explode("\n", $ex->getMessage());
            } catch (Throwable $ex) {
                $issues[] = safe_db_error($ex);
            }
        }
    }
}

/* ---------- 3. Affichage ---------- */

$options = lesson_options();
page_start($id ? 'Consulter et modifier une leçon' : 'Planifier une leçon', 'lecons', true);
?>

<div class="toolbar">
    <a class="text-link" href="<?= e(url('admin/lecons.php')) ?>">← Retour aux leçons</a>
    <a class="button secondary" href="<?= e(url('admin/disponibilites.php')) ?>">Vérifier les disponibilités</a>
</div>

<!-- Formulaire de la leçon -->
<form method="post" class="panel form-panel">
    <?= csrf() ?>
    <span class="eyebrow"><?= $id ? 'Leçon n° ' . $id : 'Nouvelle leçon' ?></span>
    <h2>Informations de la leçon</h2>

    <?php errors($issues); ?>

    <div class="form-grid three">
        <?php foreach (['id_eleve' => ['eleves', 'Élève'], 'id_moniteur' => ['moniteurs', 'Moniteur'], 'id_voiture' => ['voitures', 'Véhicule']] as $k => [$opt, $label]): ?>
            <label><?= e($label) ?> *
                <select name="<?= e($k) ?>" required>
                    <?php select_options($options[$opt], $v[$k]); ?>
                </select>
            </label>
        <?php endforeach; ?>

        <label>Date *
            <input type="date" name="date" value="<?= e($v['date']) ?>" required>
        </label>
        <label>Heure de début *
            <input type="time" name="heure" value="<?= e($v['heure']) ?>" required>
        </label>
        <label>Durée (minutes) *
            <input type="number" name="duree_minutes" value="<?= e($v['duree_minutes']) ?>" min="1" max="1440" required>
        </label>
        <label>Statut *
            <select name="statut">
                <?php foreach (['planifiee' => 'Programmée', 'realisee' => 'Réalisée', 'annulee' => 'Annulée'] as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $v['statut'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>

    <label>Commentaire
        <textarea name="commentaire" maxlength="500" rows="4"><?= e($v['commentaire']) ?></textarea>
    </label>

    <p class="muted small">
        * Champs obligatoires. Une annulation libère le créneau ;
        une réactivation vérifie à nouveau les disponibilités.
    </p>

    <div class="form-actions">
        <a class="button secondary" href="<?= e(url('admin/lecons.php')) ?>">Retour</a>
        <button name="action" value="save" class="button">Enregistrer la leçon</button>
    </div>
</form>

<!-- Suppression (leçon existante uniquement) -->
<?php if ($id): ?>
    <form method="post" class="delete-form"
          data-confirm="Supprimer définitivement cette leçon ? Pour conserver son historique, choisissez plutôt le statut Annulée.">
        <?= csrf() ?>
        <button class="button danger" name="action" value="delete">Supprimer cette leçon</button>
    </form>
<?php endif; ?>

<?php page_end(true); ?>