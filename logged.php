<?php
// Avvia la sessione (prima di qualsiasi output)
session_start();

// Recupera l'utente loggato
$utente_loggato = isset($_SERVER['REMOTE_USER']) ? $_SERVER['REMOTE_USER'] : "Utente non identificato";

// Mostra l'utente loggato
echo "<h1>Utente loggato: " . htmlspecialchars($utente_loggato) . "</h1>";

// Informazioni di debug
echo "<h2>Variabili \$_SERVER</h2>";
echo "<pre>";
print_r($_SERVER);
echo "</pre>";
?>