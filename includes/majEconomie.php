<?php

try {
    require_once('pdo.php');
    global $PDO;
    $PDO -> maj_economie();
} catch (PDOException $e) {
    die('Erreur PDO : ' . $e->getMessage());
} catch (Exception $e) {
    die('Erreur générale : ' . $e->getMessage());
}