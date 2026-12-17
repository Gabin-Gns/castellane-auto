<?php //-----------------  PAGE DE DECONNEXION ----------------- //

require __DIR__ . '/app/bootstrap.php';

// ---------- 1. Méthode autorisée ---------- //

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Méthode non autorisée.');
}

check_csrf();

// ---------- 2. Fin de session ---------- //

$_SESSION = [];               
session_regenerate_id(true); 

redirect('index.php');