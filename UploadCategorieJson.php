<?php
// UploadCategorieJson.php

require_once __DIR__ . '/auth_check.php';

date_default_timezone_set('Europe/Rome'); // Imposta il fuso orario a Roma

// Abilita la visualizzazione degli errori per il debugging (disabilita in produzione)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Percorso della cartella dove salvare le note JSON
$commentsDir = __DIR__ . '/AppData/comments';

// Verifica se la directory "comments" esiste, altrimenti la crea
if (!is_dir($commentsDir)) {
    if (!mkdir($commentsDir, 0755, true)) {
        echo "Errore nella creazione della directory dei commenti.";
        exit;
    }
}

// Funzione di logging per debugging (opzionale)
function logMessage($message) {
    $logFile = __DIR__ . '/AppData/db/log.txt';
    file_put_contents($logFile, "[" . date('Y-m-d H:i:s') . "] " . $message . PHP_EOL, FILE_APPEND);
}

// Verifica se il file è stato inviato
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_FILES['file']) && isset($_POST['filename'])) {
        // Ottieni il nome del file caricato
        $filename = basename($_POST['filename']);
        $fileTmpPath = $_FILES['file']['tmp_name'];
        $fileExtension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        // Controlla se il file è un JSON
        if ($fileExtension !== 'json') {
            echo "Errore: Solo file JSON sono accettati per i commenti.";
            logMessage("Errore: Tipo di file non valido per i commenti. File ricevuto: $filename");
            exit;
        }

        // Costruisci il percorso di destinazione completo
        $targetFilePath = $commentsDir . '/' . $filename;

        // Sposta il file caricato nella cartella di destinazione
        if (move_uploaded_file($fileTmpPath, $targetFilePath)) {
            echo "success";
            logMessage("Commenti salvati: $filename");
        } else {
            echo "Errore nel salvataggio dei commenti.";
            logMessage("Errore nel salvataggio dei commenti: $filename");
        }
    } else {
        echo "Errore: File o parametri mancanti.";
        logMessage("Errore: File o parametri mancanti.");
    }
} else {
    echo "Errore: Metodo di richiesta non supportato.";
    logMessage("Errore: Metodo di richiesta non supportato.");
}
?>
