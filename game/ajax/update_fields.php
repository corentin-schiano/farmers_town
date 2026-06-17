<?php
declare(strict_types=1);

// Endpoint JSON uniquement : ne pas inclure header/footer HTML.
ini_set('display_errors', '0');

session_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

try {
    $playerId = isset($_SESSION['playerInfo']['id']) ? (int)$_SESSION['playerInfo']['id'] : 0;
    if ($playerId <= 0) {
        http_response_code(401);
        echo json_encode(['error' => 'not_logged'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    require_once __DIR__ . '/../../includes/pdo.php';
    global $PDO;

    $rawFields = $PDO->getFieldsInfo($playerId);
    $rawAnimals = $PDO->getAnimalsInfo($playerId);
    $fields = [];

    if (is_array($rawFields)) {
        foreach ($rawFields as $f) {
            $ci = isset($f['cultureInfo']) && is_array($f['cultureInfo']) ? $f['cultureInfo'] : [];

            $fields[] = [
                'terraintype' => 1,
                'terrainid' => isset($f['id']) ? $f['id'] : null,
                'terrainboost' => isset($f['boost']) ? $f['boost'] : null,
                'terrainarrose' => isset($f['arrose']) ? $f['arrose'] : null,
                'terrainarrosageauto' => isset($f['arrosageAuto']) ? $f['arrosageAuto'] : null,
                'terrainemployeniv' => isset($f['nivEmploye']) ? $f['nivEmploye'] : null,

                'dateplante' => isset($f['dateplante']) ? $f['dateplante'] : null,

                'cultureid' => isset($ci['id']) ? $ci['id'] : null,
                'culturename' => isset($ci['nom']) ? $ci['nom'] : null,
                'culturecultivetime' => isset($ci['tempsCulture']) ? $ci['tempsCulture'] : null,
                'culturemin' => isset($ci['min']) ? $ci['min'] : null,
                'culturemax' => isset($ci['max']) ? $ci['max'] : null,
                'culturesaison' => isset($ci['saison']) ? $ci['saison'] : null,
                'cultureprix' => isset($ci['prix']) ? $ci['prix'] : null,
            ];
        }
    }

    if (is_array($rawAnimals)) {
        foreach ($rawAnimals as $f) {
            $ci = isset($f['cultureInfo']) && is_array($f['cultureInfo']) ? $f['cultureInfo'] : [];

            $fields[] = [
                'terraintype' => 2,
                'terrainid' => isset($f['id']) ? $f['id'] : null,
                'terrainboost' => isset($f['boost']) ? $f['boost'] : null,
                'terrainarrose' => isset($f['arrose']) ? $f['arrose'] : null,
                'terrainarrosageauto' => isset($f['arrosageAuto']) ? $f['arrosageAuto'] : null,
                'terrainemployeniv' => isset($f['nivEmploye']) ? $f['nivEmploye'] : null,

                'dateplante' => isset($f['dateplante']) ? $f['dateplante'] : null,

                'cultureid' => isset($ci['id']) ? $ci['id'] : null,
                'culturename' => isset($ci['nom']) ? $ci['nom'] : null,
                'culturecultivetime' => isset($ci['tempsCulture']) ? $ci['tempsCulture'] : null,
                'culturemin' => isset($ci['min']) ? $ci['min'] : null,
                'culturemax' => isset($ci['max']) ? $ci['max'] : null,
                'culturesaison' => isset($ci['saison']) ? $ci['saison'] : null,
                'cultureprix' => isset($ci['prix']) ? $ci['prix'] : null,
            ];
        }
    }

    echo json_encode(['fields' => $fields], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'server_error', 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
