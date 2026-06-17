<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['playerInfo']) || empty($_SESSION['playerInfo']['id'])) {
    http_response_code(403);
    exit('Accès refusé : non connecté.');
}

if (empty($_SESSION['playerInfo']['admin']) || (int)$_SESSION['playerInfo']['admin'] !== 1) {
    http_response_code(403);
    exit('Accès refusé : admin requis.');
}
