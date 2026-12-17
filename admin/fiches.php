<?php //----------------- PAGE DE GESTION DES ÉLÈVES, MONITEURS ET VÉHICULES ----------------- //
/*
 * Page commune aux élèves, moniteurs, véhicules et modèles.
 * 1. Choisir une définition autorisée ; 2. traiter POST ; 3. lire et afficher.
 * POST modifie les données, GET choisit seulement une vue ou des filtres.
 */

require dirname(__DIR__) . '/app/bootstrap.php';
require_admin();
require dirname(__DIR__) . '/app/entities.php';
require dirname(__DIR__) . '/app/lessons.php';

/* ---------- 1. Rubrique et fiche courante ---------- */

$type        = (string) ($_GET['type'] ?? 'eleve');
$definitions = entities();

if (!isset($definitions[$type])) {
    http_response_code(404);
    exit('Rubrique inconnue.');
}

$def    = $definitions[$type];
$id     = positive_id($_GET['id'] ?? 0);
$action = in_array($_GET['action'] ?? '', ['new', 'edit'], true) ? $_GET['action'] : '';

$base    = 'admin/fiches.php?type=' . $type;
$issues  = [];
$current = $id ? query('SELECT * FROM ' . $type . ' WHERE ' . $def['pk'] . '=?', [$id])->fetch() : null;

if ($id && !$current) {
    flash('Cette fiche n’existe plus.');
    redirect($base);
}

// Valeurs du formulaire (fiche existante ou vide)
$values = [];
foreach ($def['fields'] as $key => $field) {
    $values[$key] = (string) ($current[$key] ?? '');
}

// Valeurs par défaut pour une nouvelle fiche
if ($type === 'voiture' && !$id) {
    $values['statut']      = 'disponible';
    $values['kilometrage'] = '0';
}
if ($type === 'modele' && !$id) {
    $values['transmission'] = 'manuelle';
}

/* ---------- 2. Traitement POST ---------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    // Suppression
    if (($_POST['action'] ?? '') === 'delete' && $id) {
        try {
            write_transaction(fn() => query('DELETE FROM ' . $type . ' WHERE ' . $def['pk'] . '=?', [$id]));
            flash('La fiche a été supprimée.');
            redirect($base);
        } catch (Throwable $ex) {
            $issues[] = safe_db_error($ex);
        }
    }

    // Ajout ou modification
    else {
        foreach ($values as $key => $_) {
            $values[$key] = trim((string) ($_POST[$key] ?? ''));
        }
        if ($type === 'voiture') {
            $values['immatriculation'] = strtoupper($values['immatriculation']);
        }

        $issues = entity_validation($type, $def, $values);
        $action = $id ? 'edit' : 'new';

        if (!$issues) {
            try {
                $saved = save_entity($type, $def, $values, $id);
                flash('La fiche a été enregistrée.');
                redirect($base . '&id=' . $saved);
            } catch (DomainException $ex) {
                $issues[] = $ex->getMessage();
            } catch (Throwable $ex) {
                $issues[] = safe_db_error($ex);
            }
        }
    }
}

/* ---------- 3. Lecture des données ---------- */

$search = substr(trim((string) ($_GET['q'] ?? '')), 0, 100);

// Nombre d'éléments liés : véhicules pour un modèle, leçons pour le reste
$count = $type === 'modele'
    ? '(SELECT COUNT(*) FROM voiture c WHERE c.id_modele=t.id_modele)'
    : '(SELECT COUNT(*) FROM lecon l WHERE l.id_' . $type . '=t.' . $def['pk'] . ')';

$rows = query(
    'SELECT t.*,' . $def['label'] . ' AS label,' . $count . ' AS total
     FROM ' . $type . ' t
     WHERE ' . $def['label'] . ' LIKE ?
     ORDER BY label',
    ['%' . $search . '%']
)->fetchAll();

// Sans fiche choisie : on affiche la première de la liste
if (!$current && !$action && $rows) {
    $id      = (int) $rows[0][$def['pk']];
    $current = $rows[0];
}

$models = $type === 'voiture'
    ? query('SELECT id_modele AS id,nom_modele AS label FROM modele ORDER BY nom_modele')->fetchAll()
    : [];

/* ---------- 4. Affichage ---------- */

page_start($def['title'], $def['nav'], true);
?>

<!-- Recherche + ajout -->
<div class="toolbar">
    <form method="get" class="search">
        <input type="hidden" name="type" value="<?= e($type) ?>">
        <input name="q" value="<?= e($search) ?>" placeholder="Rechercher…" aria-label="Rechercher une fiche">
        <button class="button secondary">Rechercher</button>
    </form>
    <a class="button" href="<?= e(url($base . '&action=new')) ?>">+ Ajouter un <?= e($def['single']) ?></a>
</div>

<?php errors($issues); ?>

<?php if ($action): ?>

    <!-- ===== Formulaire d'ajout / modification ===== -->
    <form class="panel form-panel" method="post">
        <?= csrf() ?>
        <h2><?= $id ? 'Modifier la fiche' : 'Nouvelle fiche' ?></h2>

        <div class="form-grid">
            <?php foreach ($def['fields'] as $key => $field): [$label, $kind, $required] = $field; ?>
                <label><?= e($label) ?><?= $required ? ' *' : '' ?>

                    <?php if (in_array($kind, ['model', 'state', 'transmission'], true)): ?>

                        <select name="<?= e($key) ?>" <?= $required ? 'required' : '' ?>>
                            <?php
                            if ($kind === 'model') {
                                select_options($models, $values[$key]);
                            } else {
                                $choices = $kind === 'state'
                                    ? ['disponible' => 'Disponible', 'entretien' => 'En entretien']
                                    : ['manuelle' => 'Manuelle', 'automatique' => 'Automatique'];

                                foreach ($choices as $k => $v) {
                                    echo '<option value="' . e($k) . '" ' . ($values[$key] === $k ? 'selected' : '') . '>' . e($v) . '</option>';
                                }
                            }
                            ?>
                        </select>

                    <?php else: ?>

                        <input type="<?= e($kind) ?>"
                               name="<?= e($key) ?>"
                               value="<?= e($values[$key]) ?>"
                               <?= $required ? 'required' : '' ?>
                               <?= isset($field[3]) ? 'maxlength="' . (int) $field[3] . '"' : '' ?>
                               <?= $kind === 'number' ? 'min="' . ($key === 'kilometrage' ? 0 : 1) . '" step="1"' : '' ?>>

                    <?php endif; ?>
                </label>
            <?php endforeach; ?>
        </div>

        <p class="muted small">* Champs obligatoires.</p>

        <div class="form-actions">
            <a class="button secondary" href="<?= e(url($base . ($id ? '&id=' . $id : ''))) ?>">Annuler</a>
            <button class="button">Enregistrer</button>
        </div>
    </form>

<?php else: ?>

    <!-- ===== Liste + détail ===== -->
    <div class="record-layout">

        <!-- Liste des fiches -->
        <div class="record-list">
            <?php foreach ($rows as $r): ?>
                <a class="record <?= (int) $r[$def['pk']] === $id ? 'selected' : '' ?>"
                   href="<?= e(url($base . '&id=' . $r[$def['pk']] . '&q=' . rawurlencode($search))) ?>">
                    <strong><?= e($r['label']) ?></strong>
                    <small><?= (int) $r['total'] ?> <?= $type === 'modele' ? 'véhicule(s)' : 'leçon(s)' ?> associé(s)</small>
                </a>
            <?php endforeach; ?>

            <?php if (!$rows): ?>
                <p class="empty">Aucun résultat. Ajoutez une fiche ou modifiez la recherche.</p>
            <?php endif; ?>
        </div>

        <!-- Détail de la fiche -->
        <?php if ($current): ?>
            <article class="panel record-detail">

                <div class="section-heading">
                    <div>
                        <span class="eyebrow">Fiche <?= e($def['single']) ?></span>
                        <h2><?= e(
                            $type === 'eleve'
                                ? $current['prenom_eleve'] . ' ' . $current['nom_eleve']
                                : ($type === 'moniteur'
                                    ? $current['prenom_moniteur'] . ' ' . $current['nom_moniteur']
                                    : ($type === 'voiture'
                                        ? $current['immatriculation']
                                        : $current['nom_modele']))
                        ) ?></h2>
                    </div>
                    <a class="button secondary" href="<?= e(url($base . '&id=' . $id . '&action=edit')) ?>">Modifier</a>
                </div>

                <dl class="detail-grid">
                    <?php foreach ($def['fields'] as $key => [$label, $kind]): ?>
                        <div>
                            <dt><?= e($label) ?></dt>
                            <dd>
                                <?php
                                $value = $current[$key] ?? null;

                                if ($kind === 'date') {
                                    echo e(date_fr($value));
                                } elseif ($kind === 'state') {
                                    echo status_badge((string) $value);
                                } elseif ($kind === 'model') {
                                    foreach ($models as $m) {
                                        if ($m['id'] == $value) {
                                            echo e($m['label']);
                                        }
                                    }
                                } else {
                                    echo e($value === null || $value === '' ? 'Non renseigné' : $value);
                                }
                                ?>
                            </dd>
                        </div>
                    <?php endforeach; ?>
                </dl>

                <!-- Leçons associées (sauf pour les modèles) -->
                <?php if ($type !== 'modele'): ?>
                    <?php $associated = get_lessons(lesson_filters(['id_' . $type => $id])); ?>

                    <h3>Leçons associées (<?= count($associated) ?>)</h3>

                    <?php if (!$associated): ?>
                        <p class="muted">Aucune leçon.</p>
                    <?php endif; ?>

                    <?php foreach ($associated as $l): ?>
                        <a class="associated" href="<?= e(url('admin/lecon.php?id=' . $l['id_lecon'])) ?>">
                            <div>
                                <strong><?= e(date_fr($l['date_heure_debut'])) ?></strong>
                                <small><?= e(substr($l['date_heure_debut'], 11, 5)) ?> · <?= (int) $l['duree_minutes'] ?> min · <?= e($l['eleve']) ?></small>
                            </div>
                            <?= status_badge($l['statut']) ?>
                        </a>
                    <?php endforeach; ?>

                    <?php if ($type === 'voiture' && $current['statut'] === 'entretien'): ?>
                        <p class="notice">Véhicule en entretien : vérifiez et réaffectez ses éventuelles leçons à venir.</p>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- Suppression -->
                <form method="post" class="delete-form"
                      action="<?= e(url($base . '&id=' . $id)) ?>"
                      data-confirm="Supprimer cette fiche ? La suppression sera refusée si des données y sont encore liées.">
                    <?= csrf() ?>
                    <button class="button danger" name="action" value="delete">Supprimer la fiche</button>
                </form>

            </article>
        <?php endif; ?>

    </div>

<?php endif; ?>

<?php page_end(true); ?>