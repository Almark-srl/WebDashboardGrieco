<?php
require_once __DIR__ . '/../auth_check.php';

header("Content-Type: application/json");

$configPath = __DIR__ . "/../AppData/db/ConfigurazioniFornitori.json";

// Determina l'azione richiesta
$action = $_GET['action'] ?? '';

if ($action === 'load') {
    // Carica la configurazione esistente
    if (file_exists($configPath)) {
        $jsonData = file_get_contents($configPath);
        echo $jsonData;
    } else {
        echo json_encode([]);
    }
} elseif ($action === 'save') {
    // Salva la configurazione
    $inputData = file_get_contents("php://input");

    if ($inputData) {
        if (file_put_contents($configPath, $inputData)) {
            echo json_encode(["message" => "Configurazione salvata con successo!"]);
        } else {
            http_response_code(500);
            echo json_encode(["message" => "Errore nel salvataggio della configurazione"]);
        }
    } else {
        http_response_code(400);
        echo json_encode(["message" => "Dati non validi"]);
    }
} else {
    http_response_code(400);
    echo json_encode(["message" => "Azione non valida"]);
}
?>
