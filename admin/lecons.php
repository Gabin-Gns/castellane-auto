<?php //----------------- PAGE DE LA LISTE DES LEÇONS ----------------- //

require dirname(__DIR__) . '/app/bootstrap.php';
require_admin();
require dirname(__DIR__) . '/app/lessons.php';

// ---------- 1. Données ---------- //

$f       = lesson_filters($_GET);
$rows    = get_lessons($f);
$options = lesson_options(); // utilisé par app/filters.php

// ---------- 2. Affichage ---------- //

page_start('Leçons', 'lecons', true);
?>

<div class="toolbar"> <!-- Barre d'outils -->
    <p><?= count($rows) ?> leçon(s)</p>
    <a class="button" href="lecon.php">+ Ajouter une leçon</a>
</div>

<?php require dirname(__DIR__) . '/app/filters.php'; ?> <!-- Formulaire de filtrage -->

<?php

if ($f['du'] && $f['au'] && $f['du'] > $f['au']) {
    errors(['La fin de période doit être postérieure ou égale au début.']);
}

lesson_table($rows);

page_end(true);
?>