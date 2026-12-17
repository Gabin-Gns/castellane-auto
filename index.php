<?php //-----------------  PAGE D'ACCUEIL ----------------- //

require __DIR__ . '/app/bootstrap.php';


// ---------- 1. Données ---------- //

$steps = [
    ['title' => '1. Comprendre', 'text'  => 'Des bases du code aux règles de sécurité.', 'image' => 'assets/images/comprendre.jpg',
     'alt' => 'Une personne utilise une tablette à côté d’un livre ouvert' ],

    ['title' => '2. Pratiquer', 'text'  => 'Des leçons adaptées à votre rythme de progression.', 'image' => 'assets/images/pratiquer.jpg',
     'alt' => 'Un passager remet les clés à la personne installée au volant' ],

    ['title' => '3. Progresser', 'text'  => 'Un suivi régulier et des objectifs concrets.', 'image' => 'assets/images/progresser.jpg',
     'alt' => 'Deux personnes examinent un parcours de conduite avec une fiche et des cônes' ]
];

$cards = [
    ['title' => '• Apprentissage de la conduite', 'text'  => 'Prenez le volant avec un moniteur et gagnez en autonomie à votre rythme.',
     'link'  => 'formations.php', 'label' => 'Explorer les parcours →', 'class' => 'card' ],

    ['title' => '• Préparation au code', 'text'  => 'Comprenez les situations de circulation et entraînez-vous aux règles essentielles.',
     'link'  => 'formations.php#code', 'label' => 'Préparer le code →', 'class' => 'card' ],

    ['title' => '• Suivi personnalisé', 'text'  => 'Une équipe disponible pour guider chaque étape de votre apprentissage.',
     'link'  => 'prestations.php', 'label' => 'Nos prestations →', 'class' => 'card' ]
];


// ---------- 2. Affichage ---------- //

page_start('Votre permis, votre rythme', 'accueil');
?>

<section class="hero-background"> <!-- hero -->
    <div class="hero container">
        <div>
            <span class="eyebrow">Auto-école à Cholet depuis près de 30 ans</span>
            <h1>Votre permis,<br><em>votre rythme.</em></h1>
            <p>Une équipe de dix moniteurs vous accompagne avec attention, de vos premiers cours de code jusqu’à la route.</p>

            <div class="actions">
                <a class="button" href="formations.php">Découvrir les formations ↗</a>
                <a class="button olive" href="contact.php">Nous contacter</a>
            </div>
        </div>
    </div>
</section>

<section class="light-section"> <!-- Section parcours -->
    <div class="container section">
        <div class="section-heading">
            <div>
                <span class="eyebrow">Votre parcours</span>
                <h2>Chaque étape compte.</h2>
            </div>
            <p>Un parcours clair et progressif, avec un accompagnement humain assuré par une équipe expérimentée.</p>
        </div>

        <div class="steps">
            <?php foreach ($steps as $i => $step): ?>
                <article>
                    <h3><?= e($step['title']) ?></h3>
                    <p><?= e($step['text']) ?></p>
                    <img class="step-image" src="<?= e(url($step['image'])) ?>" alt="<?= e($step['alt']) ?>" loading="lazy">
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="container section"> <!-- Section formation -->
    <div class="section-heading">
        <div>
            <span class="eyebrow">Nos formations</span>
            <h2>Un parcours pour chaque projet.</h2>
        </div>
    </div>

    <div class="cards three">
        <?php foreach ($cards as $i => $card): ?>
            <article class="<?= e($card['class']) ?>">
                <h3><?= e($card['title']) ?></h3>
                <p><?= e($card['text']) ?></p>
                <a href="<?= e(url($card['link'])) ?>"><?= e($card['label']) ?></a>
            </article>
        <?php endforeach; ?>
    </div>

    <div class="contact-banner">
        <div>
            <span class="eyebrow">Une question ?</span>
            <h2>Parlons de votre projet.</h2>
            <p>Contactez notre équipe ou venez nous rencontrer à Cholet.</p>
        </div>
        <a class="button cream" href="contact.php">Voir nos coordonnées ↗</a>
    </div>
</section>

<?php page_end(); ?>