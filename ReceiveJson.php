<?php
// ReceiveJson.php

require_once __DIR__ . '/auth_check.php';

// Includi la funzione di logging
require_once 'LogDbJson.php';

date_default_timezone_set('Europe/Rome'); // Imposta il fuso orario a Roma

// Abilita la visualizzazione degli errori per il debugging (disabilita in produzione)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Percorso della cartella dove salvare il file JSON caricato
$uploadDir = __DIR__ . '/AppData';

// Controlla se la directory "db" esiste, altrimenti la crea
$databaseDir = __DIR__ . '/AppData/db';
if (!is_dir($databaseDir)) {
    mkdir($databaseDir, 0755, true);
}

// Verifica se il file è stato inviato
if (isset($_FILES['file']) && isset($_POST['filename'])) {
    // Ottieni il nome del file caricato
    $uploadedFile = $uploadDir . '/' . basename($_POST['filename']);

    // Estrai il codice agente dal nome del file
    $filename = basename($_POST['filename']);
    $parts = explode('_', $filename);

    if (count($parts) != 2) {
        echo "Errore: Nome file non valido.";
        exit;
    }

    // Il codice agente è la parte dopo l'underscore
    $codiceAgente = str_replace('.json', '', $parts[1]);

    // Controlla se il file caricato è un file JSON
    $fileType = pathinfo($uploadedFile, PATHINFO_EXTENSION);
    if (strtolower($fileType) != 'json') {
        echo "Errore: Solo file JSON sono accettati.";
        exit;
    }

    // Sposta il file caricato nella cartella di destinazione
if (move_uploaded_file($_FILES['file']['tmp_name'], $uploadedFile)) {
    echo "File ricevuto con successo.\n";
    logMessage("File ricevuto: $filename");

    logMessage("Data e ora di ricezione del JSON sorgente");

    require_once 'UpdateDbJson.php';
    updateDatabase($uploadedFile, $codiceAgente);

    unlink($uploadedFile);
    logMessage("File originale eliminato: $filename");
    logMessage("Data e ora di termine delle operazioni e di cancellazione del file ricevuto");

    echo "Dati estratti, salvati nel database JSON e file originale eliminato.\n";
} else {
    $errorCode = $_FILES['file']['error'];
    $errorMsg = "Errore durante lo spostamento del file (code $errorCode)";

    echo "$errorMsg\n";
    logMessage($errorMsg);
    logMessage("Dettagli: tmp_name = {$_FILES['file']['tmp_name']}, dest = $uploadedFile");

    if (!is_writable(dirname($uploadedFile))) {
        logMessage("ATTENZIONE: La directory di destinazione non è scrivibile!");
    }
}

} else {
    echo "Errore: File o parametri mancanti.";
    logMessage("Errore: File o parametri mancanti.");
}
?>
