<?php
// Le Bureau en ligne : sessions dans sa propre base « gestion » (voir includes/session-bdd.php)
require_once __DIR__ . '/../../includes/session-bdd.php';
session_set_save_handler(new SessionBdd(function (): PDO {
    require_once __DIR__ . '/../config.php';
    $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
    if (BUREAU_DB_SSL_CA !== '') {
        $options[PDO::MYSQL_ATTR_SSL_CA] = str_starts_with(BUREAU_DB_SSL_CA, '/') ? BUREAU_DB_SSL_CA : __DIR__ . '/../../' . BUREAU_DB_SSL_CA;
    }
    return new PDO('mysql:host=' . BUREAU_DB_HOST . ';port=' . BUREAU_DB_PORT . ';dbname=' . BUREAU_DB_NAME . ';charset=utf8mb4',
        BUREAU_DB_USER, BUREAU_DB_PASS, $options);
}), true);
