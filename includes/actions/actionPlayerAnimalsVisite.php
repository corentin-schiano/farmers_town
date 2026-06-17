<?php
    session_start();
    require_once("../../includes/utils.php");
    require_once("../../includes/pdo.php");

    $html = showEveryAniamlPlayerVisited();
    echo json_encode(['html' => $html]);
    exit;
?>