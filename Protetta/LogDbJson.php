<?php
// LogDbJson.php

date_default_timezone_set('Europe/Rome'); // Imposta il fuso orario a Roma

/**
 * Funzione di logging con rotazione giornaliera e pulizia dei log vecchi.
 *
 * @param string $message Il messaggio da loggare.
 * @param int $daysToKeep Numero di giorni per cui mantenere i file di log.
 */
function logMessage($message, $daysToKeep = 30) {
    // Directory dei log
    $logDir = __DIR__ . '/appdata/db/logs';

    // Crea la directory dei log se non esiste
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }

    // Nome del file di log basato sulla data corrente
    $logFile = $logDir . '/log_' . date('Y-m-d') . '.txt';

    // Ottieni timestamp corrente
    $timestamp = date('Y-m-d H:i:s');

    // Formatta il messaggio con timestamp
    $formattedMessage = "[$timestamp] $message" . PHP_EOL;

    // Scrivi il messaggio nel file di log
    file_put_contents($logFile, $formattedMessage, FILE_APPEND | LOCK_EX);

    // Pulisci i log vecchi
    cleanOldLogs($logDir, $daysToKeep);
}

/**
 * Funzione per cancellare i file di log più vecchi di un certo numero di giorni.
 *
 * @param string $logDir Directory dove sono salvati i log.
 * @param int $daysToKeep Numero di giorni per cui mantenere i file di log.
 */
function cleanOldLogs($logDir, $daysToKeep) {
    // Ottieni la data di oggi meno i giorni da mantenere
    $threshold = strtotime("-$daysToKeep days");

    // Ottieni tutti i file nella directory dei log
    $files = glob($logDir . '/log_*.txt');

    foreach ($files as $file) {
        // Estrai la data dal nome del file
        if (preg_match('/log_(\d{4}-\d{2}-\d{2})\.txt$/', $file, $matches)) {
            $fileDate = strtotime($matches[1]);

            // Se il file è più vecchio della soglia, cancellalo
            if ($fileDate < $threshold) {
                unlink($file);
            }
        }
    }
}
?>
