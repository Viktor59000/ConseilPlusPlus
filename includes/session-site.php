<?php
// Site vitrine en ligne : sessions dans la base du site (voir includes/session-bdd.php)
require_once __DIR__ . '/session-bdd.php';
session_set_save_handler(new SessionBdd(function (): PDO {
    require_once __DIR__ . '/bdd.php';
    return connecter_bdd();
}), true);
