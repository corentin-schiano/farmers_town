<?php
session_start();

header('Content-Type: application/json');

if (isset($_SESSION['playerInfo']['id'])) {
    echo json_encode([
        "success" => true,
        "userId" => $_SESSION['playerInfo']['id']
    ]);
} else {
    echo json_encode([
        "success" => false
    ]);
}
