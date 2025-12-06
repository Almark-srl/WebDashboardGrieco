<?php
require_once __DIR__ . '/../../auth_check.php';

// Percorso al file JSON
$jsonFilePath = "../database/ChiusuraDiCassa.json";

// Controlla se il file esiste, altrimenti crea una struttura di base
if (!file_exists($jsonFilePath)) {
    $data = [
        "FondiDaVersare" => [
            "totale" => 0.00,
            "movimenti" => []
        ],
        "FondiAccantonati" => [
            "totale" => 0.00,
            "movimenti" => []
        ],
        "FondoCassaCorrente" => [
            "totale" => 0.00,
            "movimenti" => []
        ],
        "FondoCassaScorta" => [
            "totale" => 0.00,
            "movimenti" => [],
            "tagli" => [
                "banconote" => [
                    "500" => 0,
                    "200" => 0,
                    "100" => 0,
                    "50" => 0,
                    "20" => 0,
                    "10" => 0,
                    "5" => 0
                ],
                "monete" => [
                    "2" => 0,
                    "1" => 0,
                    "0.5" => 0,
                    "0.2" => 0,
                    "0.1" => 0,
                    "0.05" => 0,
                    "0.02" => 0,
                    "0.01" => 0
                ]
            ]
        ],
        "FondoCassaQuadrature" => [
            "totale" => 0.00,
            "movimenti" => []
        ]
    ];
    file_put_contents($jsonFilePath, json_encode($data, JSON_PRETTY_PRINT));
}

// Legge i dati dal file JSON
$jsonData = json_decode(file_get_contents($jsonFilePath), true);

// Recupera i dati inviati dal form
$operatore = $_POST['operatore'];
$data = $_POST['data'];
$utente = $_POST['utente'];
$importo = (float) $_POST['importo'];
$causale = $_POST['causale'];
$fondo = $_POST['fondo'];
$tagli = [];

// Se il fondo è FCS (Fondo Cassa Scorta), gestisce tutti i tagli
if ($fondo === "FCS") {
    $tagli = [
        "banconote" => [
            "500" => (int) $_POST['banconote500'],
            "200" => (int) $_POST['banconote200'],
            "100" => (int) $_POST['banconote100'],
            "50" => (int) $_POST['banconote50'],
            "20" => (int) $_POST['banconote20'],
            "10" => (int) $_POST['banconote10'],
            "5" => (int) $_POST['banconote5']
        ],
        "monete" => [
            "2" => (int) $_POST['monete2'],
            "1" => (int) $_POST['monete1'],
            "0.5" => (int) $_POST['monete05'],
            "0.2" => (int) $_POST['monete02'],
            "0.1" => (int) $_POST['monete01'],
            "0.05" => (int) $_POST['monete005'],
            "0.02" => (int) $_POST['monete002'],
            "0.01" => (int) $_POST['monete001']
        ]
    ];
}

// Crea il movimento da aggiungere
$movimento = [
    "operatore" => $operatore,
    "data" => $data,
    "utente" => $utente,
    "importo" => $importo,
    "causale" => $causale
];

// Se sono presenti tagli, aggiungili al movimento
if (!empty($tagli)) {
    $movimento["tagli"] = $tagli;
}

// Aggiunge il movimento al fondo selezionato
$jsonData[$fondo]["movimenti"][] = $movimento;
$jsonData[$fondo]["totale"] += $importo;

// Salva i dati aggiornati nel file JSON
file_put_contents($jsonFilePath, json_encode($jsonData, JSON_PRETTY_PRINT));

// Reindirizza l'utente alla pagina di conferma o al form
header("Location: conferma.html");
exit;
?>
