<?php // ----------------- FORMULAIRE DE FILTRAGE DES LECONS ----------------- //

$filterIsPlanning = isset($view);

$filterResetUrl = url('admin/' . ($filterIsPlanning ? 'planning.php' : 'lecons.php'));
?>

<form class="panel filters" method="get"> <!-- Formulaire de recherche et de filtrage -->

    <?php if ($filterIsPlanning): ?>
        <input type="hidden" name="vue" value="<?= e($view) ?>">
    <?php endif; ?>

    <label>Recherche<input name="q" value="<?= e($f['q']) ?>" placeholder="Élève, moniteur, véhicule…"></label>
    <label>Du<input type="date" name="du" value="<?= e($f['du']) ?>"></label>
    <label>Au<input type="date" name="au" value="<?= e($f['au']) ?>"></label>

    <label>Élève
        <select name="id_eleve">
            <option value="">Tous</option>
            <?php foreach ($options['eleves'] as $eleve): ?>
                <option value="<?= e($eleve['id']) ?>" <?= (string) $f['id_eleve'] === (string) $eleve['id'] ? 'selected' : '' ?>>
                    <?= e($eleve['label']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <label>
        Moniteur
        <select name="id_moniteur">
            <option value="">Tous</option>
            <?php foreach ($options['moniteurs'] as $moniteur): ?>
                <option value="<?= e($moniteur['id']) ?>" <?= (string) $f['id_moniteur'] === (string) $moniteur['id'] ? 'selected' : '' ?>>
                    <?= e($moniteur['label']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <label>
        Véhicule
        <select name="id_voiture">
            <option value="">Tous</option>
            <?php foreach ($options['voitures'] as $voiture): ?>
                <option value="<?= e($voiture['id']) ?>" <?= (string) $f['id_voiture'] === (string) $voiture['id'] ? 'selected' : '' ?>>
                    <?= e($voiture['label']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>

    <label>
        Statut
        <select name="statut">
            <option value="">Tous</option>
            <option value="planifiee" <?= $f['statut'] === 'planifiee' ? 'selected' : '' ?>>Programmée</option>
            <option value="realisee" <?= $f['statut'] === 'realisee' ? 'selected' : '' ?>>Réalisée</option>
            <option value="annulee" <?= $f['statut'] === 'annulee' ? 'selected' : '' ?>>Annulée</option>
        </select>
    </label>

    <div class="filter-actions">
        <button class="button olive" type="submit">Filtrer</button>
        <a href="<?= e($filterResetUrl) ?>">Réinitialiser</a>
    </div>

</form>