<?php //-----------------  PAGE DES FORMATIONS ET PERMIS ----------------- //

require __DIR__ . '/app/bootstrap.php';

// ---------- 1. Données ---------- //

$permits = cfg()['site']['permits'];

$descriptions = 
        ['Apprenez à maîtriser les commandes, les changements de vitesse et les situations de circulation dans un véhicule à boîte manuelle.',
         'Concentrez-vous sur la conduite et l’observation de la route dans un véhicule à boîte automatique.',
         'Préparez votre apprentissage avec un moniteur puis poursuivez votre expérience avec votre accompagnateur, selon les conditions du parcours.' ];

$defaultDescription = 'Contactez notre équipe pour construire votre parcours.';
$contactUrl         = url('contact.php');

// ---------- 2. Affichage ---------- //

page_start('Formations et permis', 'formations');
?>

<section class="container section">  <!-- Section formation et permis -->

    <div class="page-intro">
        <span class="eyebrow">Formations et permis</span>
        <h1>Avancez sereinement,<br>étape par étape.</h1>
        <p>Choisissez un parcours avec notre équipe. Nous vous accompagnons du premier échange à la préparation de l’examen.</p>
    </div>

    <?php foreach ($permits as $i => $permit): ?>
        <article class="formation-row">
            <span class="number"><?= sprintf('%02d', $i + 1) ?></span>
            <div>
                <h2><?= e($permit) ?></h2>
                <p><?= e($descriptions[$i] ?? $defaultDescription) ?></p>
            </div>
            <div>
                <strong>Accompagnement personnalisé</strong>
                <p>Évaluation de départ, leçons et suivi de progression.</p>
                <a class="text-link" href="contact.php">Parler de cette formation →</a>
            </div>
        </article>
    <?php endforeach; ?>

    <article class="formation-row" id="code">
        <span class="number">04</span>
        <div>
            <h2>Préparation au code de la route</h2>
            <p>Travaillez la signalisation, les priorités, la sécurité et la compréhension des situations rencontrées sur la route.</p>
        </div>
        <div>
            <strong>Un apprentissage progressif</strong>
            <p>Des entraînements et des explications pour comprendre vos erreurs.</p>
            <a class="text-link" href="contact.php">Nous contacter →</a>
        </div>
    </article>
</section>

<?php page_end(); ?>