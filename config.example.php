<?php
// Copier ce fichier vers config.php pour une nouvelle installation uniquement.
return [
    'db_host' => '127.0.0.1',
    'db_port' => 3306,
    'db_name' => 'castellane',
    'db_user' => 'utilisateur_local',
    'db_password' => 'a_remplacer',
    'timezone' => 'Europe/Paris',
    'site' => [
        'name' => 'Castellane Auto',
        'address' => 'Cholet, France',
        'phone' => 'À renseigner',
        'email' => 'contact@example.org',
        'hours' => 'À renseigner',
        'permits' => ['Permis B - boîte manuelle', 'Permis B - boîte automatique', 'Conduite accompagnée - parcours AAC'],
        'school_project' => true
    ],
];