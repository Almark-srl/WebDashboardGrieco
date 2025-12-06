<?php
// auth_check.php

session_start(); // Assicurati che la sessione sia avviata

// Se la variabile di sessione non è impostata, l'utente non è loggato
if (!isset($_SESSION['user_id'])) {
    // Reindirizzalo alla pagina di login
    header("Location: login.php");
    exit(); // Termina l'esecuzione dello script
}
?>