<?php
// File: /app.colazzo.eu/db_connect.php

// Includi in modo sicuro il file di configurazione
require_once __DIR__ . '/../config/config.php';

// Ora puoi usare le costanti definite in config.php
$conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Controlla la connessione
if ($conn->connect_error) {
    die("Errore di connessione al database."); 
}
?>