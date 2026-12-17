<?php // ----------------- PAGE DU PLANNING DES LEÇONS ----------------- //

require dirname(__DIR__) . '/app/bootstrap.php';
require_admin();
require dirname(__DIR__) . '/app/lessons.php';

// ---------- 1. Filtres et période affichée ---------- //

$f = lesson_filters($_GET);
$view = ($_GET['vue'] ?? 'semaine') === 'liste' ? 'liste' : 'semaine';

$start = new DateTimeImmutable(
    $f['du'] ?: ($f['au'] ?: date('Y-m-d'))
);

$searchFilters = $f;

if ($view === 'semaine') {
    $start = $start->modify('monday this week');

    $weekStart = $start->format('Y-m-d');
    $weekEnd = $start->modify('+6 days')->format('Y-m-d');

    $searchFilters['du'] = $weekStart;
    $searchFilters['au'] = $weekEnd;
}

// ---------- 2. Données ---------- //

$rows = get_lessons($searchFilters);
$options = lesson_options();

$planningUrl = fn(array $changes): string =>
    url('admin/planning.php?' . http_build_query(array_merge($f, $changes)));

$days = [];

if ($view === 'semaine') {
    $dayNames = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];

    foreach ($dayNames as $d => $dayName) {
        $day = $start->modify('+' . $d . ' days');
        $date = $day->format('Y-m-d');

        $days[] = [
            'name' => $dayName,
            'label' => $day->format('d/m'),
            'lessons' => array_filter(
                $rows,
                fn($r) => substr($r['date_heure_debut'], 0, 10) === $date
            )
        ];
    }

    $previousWeekUrl = $planningUrl([
        'du' => $start->modify('-7 days')->format('Y-m-d'),
        'au' => '',
        'vue' => 'semaine'
    ]);

    $nextWeekUrl = $planningUrl([
        'du' => $start->modify('+7 days')->format('Y-m-d'),
        'au' => '',
        'vue' => 'semaine'
    ]);
}

// ---------- 3. Affichage ---------- //

page_start('Planning', 'planning', true);
?>

<div class="toolbar"> <!-- Barre d’outils : choix de la vue -->
    <div class="segmented">
        <a class="<?= $view === 'semaine' ? 'active' : '' ?>" href="<?= e($planningUrl(['vue' => 'semaine'])) ?>">Semaine</a>
        <a class="<?= $view === 'liste' ? 'active' : '' ?>" href="<?= e($planningUrl(['vue' => 'liste'])) ?>">Liste</a>
    </div>

    <a class="button" href="lecon.php">+ Ajouter une leçon</a>
</div>

<?php require dirname(__DIR__) . '/app/filters.php'; ?> <!-- Formulaire de filtrage -->

<div class="availability-banner"> <!-- Bannière de recherche des disponibilités -->
    <div>
        <strong>Rechercher les disponibilités</strong>
        <p>Choisissez une date, une heure et une durée pour trouver les ressources libres.</p>
    </div>

    <a class="button olive" href="disponibilites.php">Rechercher</a>
</div>

<?php if ($view === 'liste'): ?>

    <?php lesson_table($rows); ?> <!-- Liste des leçons correspondant aux filtres -->

<?php else: ?>

    <div class="toolbar"> <!-- Navigation entre les semaines -->
        <a class="button secondary" href="<?= e($previousWeekUrl) ?>">← Semaine précédente</a>

        <strong><?= date_fr($weekStart) ?> — <?= date_fr($weekEnd) ?></strong>

        <a class="button secondary" href="<?= e($nextWeekUrl) ?>">Semaine suivante →</a>
    </div>

    <div class="week-wrap"> <!-- Grille de la semaine -->
        <div class="week-grid">
            <?php foreach ($days as $day): ?>
                <section class="week-day">
                    <h2><?= e($day['name']) ?><small><?= e($day['label']) ?></small></h2>

                    <div class="day-events">
                        <?php foreach ($day['lessons'] as $l): ?>
                            <a class="event <?= e($l['statut']) ?>"href="<?= e(url('admin/lecon.php?id=' . $l['id_lecon'])) ?>">
                                <strong><?= e(substr($l['date_heure_debut'], 11, 5)) ?>–<?= e(substr($l['date_heure_fin'], 11, 5)) ?></strong>

                                <span><?= e($l['eleve']) ?></span>

                                <small><?= e($l['moniteur']) ?><br><?= e($l['immatriculation']) ?></small>

                                <?= status_badge($l['statut']) ?>
                            </a>
                        <?php endforeach; ?>

                        <?php if (!$day['lessons']): ?>
                            <p class="empty small">Aucune leçon</p>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
    </div>

    <p class="muted small" style="font-style: italic;">Les créneaux sont classés par heure de début. Les leçons annulées restent visibles pour le suivi et ne bloquent pas les disponibilités.</p>

<?php endif; ?>

<?php page_end(true); ?>