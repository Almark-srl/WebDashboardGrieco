<?php
// logout.php

session_start(); // Avvia la sessione per poterla manipolare

// Rimuovi tutte le variabili di sessione
$_SESSION = array();

// Distruggi la sessione
session_destroy();

// Reindirizza alla pagina di login
header("Location: login.php");
exit();
?>