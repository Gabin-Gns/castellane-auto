<?php //-----------------  PAGE DES PRESTATIONS ----------------- //

require __DIR__ . '/app/bootstrap.php';

// ---------- 1. Données ---------- //

$services = [
    ['title' => '1. Accompagnement pédagogique',
     'text'  => 'Des explications accessibles et un suivi régulier pour avancer tout au long de votre parcours.' ],

    ['title' => '2. Organisation des leçons',
     'text'  => 'Planifiez vos séances avec l’équipe administrative selon vos disponibilités et celles des moniteurs.' ],

    ['title' => '3. Suivi du dossier',
     'text'  => 'Une aide pour comprendre les démarches administratives liées à votre inscription et à votre formation.' ],

    ['title' => '4. Leçons de conduite',
     'text'  => 'Des séances encadrées dans des véhicules adaptés à l’apprentissage, avec des objectifs précis.' ],
];

// ---------- 2. Affichage ---------- //

page_start('Nos prestations', 'prestations');
?>

<section class="container section"> <!-- Section prestations -->

    <div class="page-intro">
        <span class="eyebrow">Prestations</span>
        <h1>Un accompagnement<br>clair et attentif.</h1>
        <p>Notre équipe vous accompagne dans l’apprentissage et les démarches liées à la formation.</p>
    </div>

    <div class="cards two">
        <?php foreach ($services as $i => $service): ?>
            <article class="card">
                <h2><?= e($service['title']) ?></h2>
                <p><?= e($service['text']) ?></p>
            </article>
        <?php endforeach; ?>
    </div>

    <div class="contact-banner">
        <div>
            <h2>Faisons le point ensemble.</h2>
            <p>Une question sur votre formation ou votre organisation ?</p>
        </div>
        <a class="button cream" href="contact.php">Nous contacter ↗</a>
    </div>

</section>

<?php page_end(); ?>