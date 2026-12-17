<?php //----------------- PAGE DE RECHERCHE DES DISPONIBILITÉS ----------------- //

require dirname(__DIR__) . '/app/bootstrap.php';
require_admin();
require dirname(__DIR__) . '/app/lessons.php';

// ---------- 1. Paramètres de recherche ---------- //

$date     = (string) ($_GET['date'] ?? date('Y-m-d'));
$time     = (string) ($_GET['heure'] ?? '09:00');
$duration = (string) ($_GET['duree'] ?? '60');
$student  = positive_id($_GET['id_eleve'] ?? 0);
$issues   = [];
$options  = lesson_options();
$searched = isset($_GET['recherche']);

$freeMonitors = [];
$freeCars     = [];
$studentFree  = null;
$slots        = [];

// ---------- 2. Recherche ---------- //

if ($searched) {

    if (!valid_date($date)) {
        $issues[] = 'Choisissez une date valide.';
    }
    if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time)) {
        $issues[] = 'Choisissez une heure valide.';
    }
    if (!ctype_digit($duration) || (int) $duration < 1 || (int) $duration > 1440) {
        $issues[] = 'Durée attendue : de 1 à 1 440 minutes.';
    }
    if ($student && !query('SELECT 1 FROM eleve WHERE id_eleve=?', [$student])->fetchColumn()) {
        $issues[] = 'Élève introuvable.';
    }

    if (!$issues) {
        $begin = $date . ' ' . $time . ':00';
        $end   = (new DateTimeImmutable($begin))->modify('+' . (int) $duration . ' minutes')->format('Y-m-d H:i:s');


        $freeMonitors = query(
            'SELECT m.id_moniteur AS id, CONCAT(m.prenom_moniteur," ",m.nom_moniteur) AS label
             FROM moniteur m
             WHERE NOT EXISTS (
                 SELECT 1 FROM lecon l
                 WHERE l.id_moniteur=m.id_moniteur
                   AND l.statut<>"annulee"
                   AND l.date_heure_debut<?
                   AND TIMESTAMPADD(MINUTE,l.duree_minutes,l.date_heure_debut)>?
             )
             ORDER BY m.nom_moniteur',
            [$end, $begin]
        )->fetchAll();

        $freeCars = query(
            'SELECT v.id_voiture AS id, CONCAT(m.nom_modele," · ",v.immatriculation) AS label
             FROM voiture v
             JOIN modele m ON m.id_modele=v.id_modele
             WHERE v.statut="disponible"
               AND NOT EXISTS (
                   SELECT 1 FROM lecon l
                   WHERE l.id_voiture=v.id_voiture
                     AND l.statut<>"annulee"
                     AND l.date_heure_debut<?
                     AND TIMESTAMPADD(MINUTE,l.duree_minutes,l.date_heure_debut)>?
               )
             ORDER BY m.nom_modele',
            [$end, $begin]
        )->fetchAll();

        if ($student) {
            $studentFree = (int) query(
                'SELECT COUNT(*) FROM lecon
                 WHERE id_eleve=?
                   AND statut<>"annulee"
                   AND date_heure_debut<?
                   AND TIMESTAMPADD(MINUTE,duree_minutes,date_heure_debut)>?',
                [$student, $end, $begin]
            )->fetchColumn() === 0;

            $limit = new DateTimeImmutable($date . ' 18:00:00');

            for (
                $slot = new DateTimeImmutable($date . ' 08:00:00');
                $slot->modify('+' . (int) $duration . ' minutes') <= $limit;
                $slot = $slot->modify('+30 minutes')
            ) {
                $stop = $slot->modify('+' . (int) $duration . ' minutes');

                $busy = (int) query(
                    'SELECT COUNT(*) FROM lecon
                     WHERE id_eleve=?
                       AND statut<>"annulee"
                       AND date_heure_debut<?
                       AND TIMESTAMPADD(MINUTE,duree_minutes,date_heure_debut)>?',
                    [$student, $stop->format('Y-m-d H:i:s'), $slot->format('Y-m-d H:i:s')]
                )->fetchColumn();

                if ($busy === 0) {
                    $slots[] = $slot->format('H:i');
                }
            }
        }
    }
}

// ---------- 3. Affichage ---------- //

page_start('Disponibilités', 'disponibilites', true);
?>

<p>Recherchez les ressources libres pour un créneau précis. La disponibilité sera contrôlée à nouveau lors de l’enregistrement.</p>

<form class="panel filters" method="get"> <!-- Formulaire de recherche -->
    <input type="hidden" name="recherche" value="1">
    <label>Date<input type="date" name="date" value="<?= e($_GET['date'] ?? '') ?>" required></label>    
    <label>Heure de début<input type="time" name="heure" value="<?= e($time) ?>" required></label>
    <label>Durée (minutes)<input type="number" name="duree" min="1" max="1440" value="<?= e($duration) ?>" required></label>

    <label>Élève (facultatif)
        <select name="id_eleve">
            <?php select_options($options['eleves'], $student, 'Sans élève sélectionné'); ?>
        </select>
    </label>
    
    <button class="button olive">Rechercher</button>
</form>

<?php errors($issues); ?>

<?php if ($searched && !$issues): ?>

    <h2><?= e(date_fr($date)) ?> · <?= e($time) ?> — <?= e((new DateTimeImmutable($end))->format('H:i')) ?></h2>

    <?php if ($student): ?> <!-- Disponibilité de l'élève -->
        <p class="notice <?= $studentFree ? 'success' : 'error' ?>">
            L’élève <?= $studentFree ? 'est disponible' : 'a déjà une leçon' ?> sur ce créneau.
        </p>
    <?php endif; ?>

    <div class="cards two"> <!-- Cards des ressources disponibles  -->
        <section class="panel">
            <h2>Moniteurs disponibles (<?= count($freeMonitors) ?>)</h2>
            <ul class="resource-list">
                <?php foreach ($freeMonitors as $r): ?>
                    <li><?= e($r['label']) ?></li>
                <?php endforeach; ?>
            </ul>
            <?php if (!$freeMonitors): ?>
                <p>Aucun moniteur disponible.</p>
            <?php endif; ?>
        </section>

        <section class="panel">
            <h2>Véhicules disponibles (<?= count($freeCars) ?>)</h2>
            <ul class="resource-list">
                <?php foreach ($freeCars as $r): ?>
                    <li><?= e($r['label']) ?></li>
                <?php endforeach; ?>
            </ul>
            <?php if (!$freeCars): ?>
                <p>Aucun véhicule disponible.</p>
            <?php endif; ?>
        </section>
    </div>

    <?php if ($freeCars && $freeMonitors && $studentFree !== false): ?> <!-- Lien vers la création de la leçon -->
        <p>
            <a class="button" href="<?= e(url('admin/lecon.php?' . http_build_query([
                'date'          => $date,
                'heure'         => $time,
                'duree_minutes' => $duration,
                'id_eleve'      => $student,
                'id_moniteur'   => $freeMonitors[0]['id'],
                'id_voiture'    => $freeCars[0]['id'],
            ]))) ?>">Préparer une leçon sur ce créneau →</a>
        </p>
    <?php endif; ?>

    <?php if ($student): ?> <!-- Autres créneaux libres pour l'élève -->
        <section class="panel">
            <h2>Créneaux libres pour cet élève</h2>
            <p class="muted small">
                Départs toutes les 30 minutes, entre 8 h et 18 h, pour une durée de <?= (int) $duration ?> minutes.
                Cliquez pour rechercher aussi les moniteurs et véhicules.
            </p>

            <div class="slot-list">
                <?php foreach ($slots as $slot): ?>
                    <a class="button secondary" href="<?= e(url('admin/disponibilites.php?' . http_build_query([
                        'recherche' => 1,
                        'date'      => $date,
                        'heure'     => $slot,
                        'duree'     => $duration,
                        'id_eleve'  => $student,
                    ]))) ?>"><?= e($slot) ?></a>
                <?php endforeach; ?>
            </div>

            <?php if (!$slots): ?>
                <p>Aucun créneau dans cette plage.</p>
            <?php endif; ?>
        </section>
    <?php endif; ?>

<?php endif; ?>

<?php page_end(true); ?>