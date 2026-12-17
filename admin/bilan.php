<?php //-----------------  PAGE DU BILAN DES LEÇONS ----------------- //

require dirname(__DIR__) . '/app/bootstrap.php';
require_admin();
require dirname(__DIR__) . '/app/lessons.php';

// ---------- 1. Filtres ---------- //

$f = lesson_filters($_GET);

if (!$f['du']) {
    $f['du'] = date('Y-m-01');
}
if (!$f['au']) {
    $f['au'] = date('Y-m-t');
}

$f['statut']      = 'realisee';
$f['q']           = '';
$f['id_moniteur'] = 0;
$f['id_voiture']  = 0;

$issues = [];
if ($f['du'] > $f['au']) {
    $issues[] = 'La fin de période ne peut pas précéder le début.';
}

// ---------- 2. Données et calculs ---------- //

$rows    = $issues ? [] : get_lessons($f);
$minutes = array_sum(array_column($rows, 'duree_minutes'));
$options = lesson_options();

// Nom de l'élève sélectionné
$selected = 'Tous les élèves';
foreach ($options['eleves'] as $s) {
    if ($s['id'] === $f['id_eleve'] || (int) $s['id'] === $f['id_eleve']) {
        $selected = $s['label'];
    }
}

// Annulations
$allFilters           = $f;
$allFilters['statut'] = '';
$allRows   = $issues ? [] : get_lessons($allFilters);
$cancelled = count(array_filter($allRows, fn($r) => $r['statut'] === 'annulee'));

// Totaux par moniteur
$byMonitor = [];
foreach ($rows as $r) {
    $name = $r['moniteur'];
    if (!isset($byMonitor[$name])) {
        $byMonitor[$name] = ['count' => 0, 'minutes' => 0];
    }
    $byMonitor[$name]['count']++;
    $byMonitor[$name]['minutes'] += (int) $r['duree_minutes'];
}

// ---------- 3. Affichage ---------- //

page_start('Bilan des leçons', 'bilan', true);
?>

<form method="get" class="panel filters">
    <label>Élève
        <select name="id_eleve">
            <?php select_options($options['eleves'], $f['id_eleve'], 'Tous les élèves'); ?>
        </select>
    </label>
    <label>Du
        <input type="date" name="du" value="<?= e($f['du']) ?>" required>
    </label>
    <label>Au
        <input type="date" name="au" value="<?= e($f['au']) ?>" required>
    </label>
    <button class="button olive">Actualiser</button>
    <button type="button" class="button secondary" data-print>Imprimer</button>
</form>

<?php errors($issues); ?>

<section class="panel">
    <div class="section-heading">
        <div>
            <span class="eyebrow">Bilan de la période</span>
            <h2><?= e($selected) ?></h2>
            <p>Seules les leçons réalisées sont comptées dans le total.</p>
        </div>
        <div class="metrics">
            <div>
                <strong><?= count($rows) ?></strong>
                <span>leçons réalisées</span>
            </div>
            <div>
                <strong><?= e(duration_label((int) $minutes)) ?></strong>
                <span>durée totale</span>
            </div>
            <div>
                <strong><?= $cancelled ?></strong>
                <span>annulations exclues</span>
            </div>
        </div>
    </div>

    <?php lesson_table($rows); ?>

    <p class="muted small">
        Informations préparatoires à la facturation. Aucun montant n’est calculé :
        les règles tarifaires ne sont pas définies dans le sujet.
    </p>
</section>

<section class="panel">
    <h2>Leçons réalisées par moniteur</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Moniteur</th>
                    <th>Nombre de leçons</th>
                    <th>Durée totale</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($byMonitor as $name => $totals): ?>
                    <tr>
                        <td><?= e($name) ?></td>
                        <td><?= $totals['count'] ?></td>
                        <td><?= e(duration_label($totals['minutes'])) ?></td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$byMonitor): ?>
                    <tr>
                        <td colspan="3">Aucune leçon réalisée sur cette sélection.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php page_end(true); ?>