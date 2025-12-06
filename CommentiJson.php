<?php
// CommentiJson.php

require_once __DIR__ . '/auth_check.php';

// Imposta il fuso orario
date_default_timezone_set('Europe/Rome');

// Abilita la visualizzazione degli errori per il debugging (disabilita in produzione)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Directory dove verranno salvati i commenti
$commentsDir = __DIR__ . '/AppData/comments';

// Verifica se la directory 'comments' esiste, altrimenti la crea
if (!is_dir($commentsDir)) {
    mkdir($commentsDir, 0755, true);
}

// Verifica se i dati sono stati inviati
if (isset($_POST['filename']) && isset($_POST['commentsData'])) {
    // Ottieni il nome del file dai dati POST
    $filename = basename($_POST['filename']);
    $uploadedFile = $commentsDir . '/' . $filename;

    // Verifica che il nome del file abbia estensione .json
    $fileType = pathinfo($uploadedFile, PATHINFO_EXTENSION);
    if (strtolower($fileType) != 'json') {
        echo "Errore: Solo file JSON sono accettati.";
        exit;
    }

    // Ottieni i dati dei commenti
    $commentsData = $_POST['commentsData'];

    // Salva i dati dei commenti nel file
    if (file_put_contents($uploadedFile, $commentsData) !== false) {
        echo "success";
    } else {
        echo "Errore nel salvataggio del file.";
    }
} else {
    echo "Errore: Parametri mancanti.";
}
?>
