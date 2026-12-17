<?php // ----------------- FONCTIONS DE GESTION ET DE VALIDATION DES LECONS ----------------- //

/** Élèves, moniteurs et véhicules pour les <select>. */
function lesson_options(): array
{
    return [
        'eleves' => query(
            'SELECT id_eleve AS id, CONCAT(prenom_eleve," ",nom_eleve) AS label
             FROM eleve
             ORDER BY nom_eleve'
        )->fetchAll(),

        'moniteurs' => query(
            'SELECT id_moniteur AS id, CONCAT(prenom_moniteur," ",nom_moniteur) AS label
             FROM moniteur
             ORDER BY nom_moniteur'
        )->fetchAll(),

        'voitures' => query(
            'SELECT v.id_voiture AS id, CONCAT(m.nom_modele," · ",v.immatriculation,IF(v.statut="entretien"," (entretien)","")) AS label
             FROM voiture v
             JOIN modele m ON m.id_modele=v.id_modele
             ORDER BY m.nom_modele'
        )->fetchAll(),
    ];
}

/** Affiche les <option> d'une liste, avec une première option vide. */
function select_options(array $rows, $selected, string $empty = 'Choisir…'): void
{
    echo '<option value="">' . e($empty) . '</option>';

    foreach ($rows as $r) {
        echo '<option value="' . e($r['id']) . '" '
            . ((string) $r['id'] === (string) $selected ? 'selected' : '')
            . '>' . e($r['label']) . '</option>';
    }
}

/* =========================================================
 * 2. Lecture et validation d'une leçon
 * ========================================================= */

/** Normalise les données reçues (formulaire, URL ou ligne de la base). */
function read_lesson_input(array $a): array
{
    $v = [];

    foreach (['date', 'heure', 'duree_minutes', 'commentaire'] as $k) {
        $v[$k] = trim((string) ($a[$k] ?? ''));
    }

    foreach (['id_eleve', 'id_moniteur', 'id_voiture'] as $k) {
        $v[$k] = positive_id($a[$k] ?? 0);
    }

    $v['statut'] = (string) ($a['statut'] ?? 'planifiee');

    return $v;
}

function lesson_validation(array $v): array
{
    $errors = [];

    if (!valid_date($v['date'])) {
        $errors[] = 'La date est invalide.';
    }

    if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $v['heure'])) {
        $errors[] = 'L’heure est invalide.';
    }

    if (!ctype_digit((string) $v['duree_minutes']) || (int) $v['duree_minutes'] < 1 || (int) $v['duree_minutes'] > 1440) {
        $errors[] = 'La durée doit être comprise entre 1 et 1 440 minutes.';
    }

    if (!$v['id_eleve'] || !$v['id_moniteur'] || !$v['id_voiture']) {
        $errors[] = 'Choisissez un élève, un moniteur et un véhicule.';
    }

    if (!in_array($v['statut'], ['planifiee', 'realisee', 'annulee'], true)) {
        $errors[] = 'Le statut est invalide.';
    }

    if (mb_strlen($v['commentaire']) > 500) {
        $errors[] = 'Le commentaire est trop long. Raccourcissez-le.';
    }

    return $errors;
}

/* =========================================================
 * 3. Conflits de créneaux
 * ========================================================= */

/** Liste les leçons qui occupent déjà l'élève, le moniteur ou le véhicule. */
function lesson_conflicts(array $v, int $exclude = 0): array
{
    if ($v['statut'] === 'annulee') {
        return [];
    }

    $start = $v['date'] . ' ' . $v['heure'] . ':00';
    $end   = (new DateTimeImmutable($start))->modify('+' . (int) $v['duree_minutes'] . ' minutes')->format('Y-m-d H:i:s');

    // Deux créneaux se chevauchent si début A < fin B ET fin A > début B.
    // Une leçon finissant à 10 h autorise donc une autre leçon commençant à 10 h.
    $rows = query(
        'SELECT * FROM lecon
         WHERE id_lecon<>?
           AND statut<>"annulee"
           AND date_heure_debut<?
           AND TIMESTAMPADD(MINUTE,duree_minutes,date_heure_debut)>?
           AND (id_eleve=? OR id_moniteur=? OR id_voiture=?)',
        [$exclude, $end, $start, $v['id_eleve'], $v['id_moniteur'], $v['id_voiture']]
    )->fetchAll();

    $errors = [];

    foreach ($rows as $r) {
        // Quelles ressources sont en conflit ?
        $labels = [];
        foreach (['id_eleve' => 'Élève', 'id_moniteur' => 'Moniteur', 'id_voiture' => 'Véhicule'] as $k => $label) {
            if ((int) $r[$k] === $v[$k]) {
                $labels[] = $label;
            }
        }

        $finish = (new DateTimeImmutable($r['date_heure_debut']))->modify('+' . $r['duree_minutes'] . ' minutes')->format('H:i');

        $errors[] = implode(', ', $labels) . ' déjà occupé(s) le ' . date_fr($r['date_heure_debut'])
            . ' de ' . substr($r['date_heure_debut'], 11, 5) . ' à ' . $finish . '.';
    }

    return $errors;
}

/* =========================================================
 * 4. Enregistrement
 * ========================================================= */

function save_lesson(array $v, int $id): int
{
    return write_transaction(function () use ($v, $id): int {

        $errors = lesson_validation($v);
        $old    = $id ? query('SELECT * FROM lecon WHERE id_lecon=?', [$id])->fetch() : null;

        if ($id && !$old) {
            throw new DomainException('Cette leçon n’existe plus.');
        }

        // Les ressources choisies existent-elles toujours ?
        foreach (['eleve', 'moniteur', 'voiture'] as $t) {
            if (!query('SELECT 1 FROM ' . $t . ' WHERE id_' . $t . '=?', [$v['id_' . $t]])->fetchColumn()) {
                $errors[] = 'La ressource ' . $t . ' n’existe plus.';
            }
        }

        // Le véhicule, le créneau ou le statut ont-ils changé ?
        $changed = !$old
            || $old['id_voiture'] != $v['id_voiture']
            || $old['date_heure_debut'] !== $v['date'] . ' ' . $v['heure'] . ':00'
            || $old['duree_minutes'] != $v['duree_minutes']
            || $old['statut'] !== 'planifiee';

        if (
            $v['statut'] === 'planifiee'
            && $changed
            && query('SELECT statut FROM voiture WHERE id_voiture=?', [$v['id_voiture']])->fetchColumn() === 'entretien'
        ) {
            $errors[] = 'Ce véhicule est en entretien.';
        }

        if (!$errors) {
            $errors = lesson_conflicts($v, $id);
        }

        if ($errors) {
            throw new DomainException(implode("\n", $errors));
        }

        // Paramètres communs à l'ajout et à la modification
        $p = [
            $v['date'] . ' ' . $v['heure'] . ':00',
            (int) $v['duree_minutes'],
            $v['id_moniteur'],
            $v['id_eleve'],
            $v['id_voiture'],
            $v['statut'],
            $v['commentaire'] ?: null,
        ];

        // Modification
        if ($id) {
            $p[] = $id;
            query(
                'UPDATE lecon
                 SET date_heure_debut=?, duree_minutes=?, id_moniteur=?, id_eleve=?, id_voiture=?, statut=?, commentaire=?
                 WHERE id_lecon=?',
                $p
            );
        }

        // Ajout
        else {
            query(
                'INSERT INTO lecon (date_heure_debut, duree_minutes, id_moniteur, id_eleve, id_voiture, statut, commentaire)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                $p
            );
            $id = (int) db()->lastInsertId();
        }

        return $id;
    });
}

/* =========================================================
 * 5. Recherche de leçons
 * ========================================================= */

/** Nettoie les filtres reçus (GET) : les valeurs invalides sont vidées. */
function lesson_filters(array $input): array
{
    $f = [
        'du'     => (string) ($input['du'] ?? ''),
        'au'     => (string) ($input['au'] ?? ''),
        'q'      => substr(trim((string) ($input['q'] ?? '')), 0, 100),
        'statut' => (string) ($input['statut'] ?? ''),
    ];

    foreach (['id_eleve', 'id_moniteur', 'id_voiture'] as $k) {
        $f[$k] = positive_id($input[$k] ?? 0);
    }

    foreach (['du', 'au'] as $k) {
        if (!valid_date($f[$k])) {
            $f[$k] = '';
        }
    }

    if (!in_array($f['statut'], ['planifiee', 'realisee', 'annulee'], true)) {
        $f['statut'] = '';
    }

    return $f;
}

/** Construit la requête sur la vue v_planning_lecons à partir des filtres. */
function get_lessons(array $f): array
{
    $w = []; // conditions WHERE
    $p = []; // paramètres

    if ($f['du']) {
        $w[] = 'date_heure_debut>=?';
        $p[] = $f['du'] . ' 00:00:00';
    }

    if ($f['au']) {
        $w[] = 'date_heure_debut<?';
        $p[] = (new DateTimeImmutable($f['au']))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
    }

    foreach (['id_eleve', 'id_moniteur', 'id_voiture', 'statut'] as $k) {
        if ($f[$k]) {
            $w[] = $k . '=?';
            $p[] = $f[$k];
        }
    }

    if ($f['q'] !== '') {
        $w[] = '(eleve LIKE ? OR moniteur LIKE ? OR immatriculation LIKE ? OR nom_modele LIKE ?)';
        for ($i = 0; $i < 4; $i++) {
            $p[] = '%' . $f['q'] . '%';
        }
    }

    $where = $w ? ' WHERE ' . implode(' AND ', $w) : '';

    return query('SELECT * FROM v_planning_lecons' . $where . ' ORDER BY date_heure_debut,id_lecon', $p)->fetchAll();
}

/* =========================================================
 * 6. Tableau des leçons
 * ========================================================= */

function lesson_table(array $rows): void
{
    ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Date et horaire</th>
                    <th>Élève</th>
                    <th>Moniteur</th>
                    <th>Véhicule</th>
                    <th>Statut</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $l): ?>
                    <tr>
                        <td>
                            <strong><?= e(date_fr($l['date_heure_debut'])) ?></strong>
                            <small><?= e(substr($l['date_heure_debut'], 11, 5)) ?> – <?= e(substr($l['date_heure_fin'], 11, 5)) ?> · <?= (int) $l['duree_minutes'] ?> min</small>
                        </td>
                        <td>
                            <a href="<?= e(url('admin/fiches.php?type=eleve&id=' . $l['id_eleve'])) ?>"><?= e($l['eleve']) ?></a>
                        </td>
                        <td><?= e($l['moniteur']) ?></td>
                        <td>
                            <?= e($l['nom_modele']) ?>
                            <small><?= e($l['immatriculation']) ?></small>
                        </td>
                        <td><?= status_badge($l['statut']) ?></td>
                        <td>
                            <a class="mini-link" href="<?= e(url('admin/lecon.php?id=' . $l['id_lecon'])) ?>">Consulter / modifier</a>
                        </td>
                    </tr>
                <?php endforeach; ?>

                <?php if (!$rows): ?>
                    <tr>
                        <td colspan="6" class="empty">Aucune leçon ne correspond aux filtres.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}