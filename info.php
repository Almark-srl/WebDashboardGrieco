<?php
require_once __DIR__ . '/auth_check.php';

// Abilita il reporting degli errori
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Titolo della pagina
echo "<h1>Diagnostica completa dell'ambiente</h1>";

// Verifica autenticazione HTTP
echo "<h2>Autenticazione HTTP</h2>";
if (isset($_SERVER['PHP_AUTH_USER']) && isset($_SERVER['PHP_AUTH_PW'])) {
    echo "Utente loggato: " . htmlspecialchars($_SERVER['PHP_AUTH_USER']) . "<br>";
    echo "Password (criptata per sicurezza): " . str_repeat('*', strlen($_SERVER['PHP_AUTH_PW'])) . "<br>";
} else {
    echo "Nessun utente loggato tramite autenticazione HTTP.<br>";
}

// Mostra tutte le variabili $_SERVER
echo "<h2>Variabili \$_SERVER</h2>";
echo "<pre>";
print_r($_SERVER);
echo "</pre>";

// Mostra tutte le variabili $_ENV
echo "<h2>Variabili \$_ENV</h2>";
echo "<pre>";
print_r($_ENV);
echo "</pre>";

// Mostra tutti i cookie
echo "<h2>Cookie (\$_COOKIE)</h2>";
echo "<pre>";
print_r($_COOKIE);
echo "</pre>";

// Verifica sessioni PHP
echo "<h2>Sessioni PHP (\$_SESSION)</h2>";
session_start();
if (!empty($_SESSION)) {
    echo "<pre>";
    print_r($_SESSION);
    echo "</pre>";
} else {
    echo "Nessuna sessione attiva.<br>";
}

// Test delle intestazioni HTTP ricevute dal server
echo "<h2>Intestazioni HTTP ricevute</h2>";
$headers = getallheaders();
echo "<pre>";
print_r($headers);
echo "</pre>";

// Test di file e permessi
echo "<h2>Permessi sul file system</h2>";
echo "Directory corrente: " . getcwd() . "<br>";
$testFile = "test.txt";
if (file_put_contents($testFile, "Test file di diagnostica")) {
    echo "Creazione file di test: SUCCESSO.<br>";
    unlink($testFile);
} else {
    echo "Creazione file di test: FALLIMENTO. Controlla i permessi sul filesystem.<br>";
}

// Verifica delle variabili di input ($_GET, $_POST, $_REQUEST)
echo "<h2>Variabili di input (\$_GET, \$_POST, \$_REQUEST)</h2>";
echo "<h3>\$_GET</h3>";
echo "<pre>";
print_r($_GET);
echo "</pre>";
echo "<h3>\$_POST</h3>";
echo "<pre>";
print_r($_POST);
echo "</pre>";
echo "<h3>\$_REQUEST</h3>";
echo "<pre>";
print_r($_REQUEST);
echo "</pre>";

// Informazioni sul sistema operativo e ambiente PHP
echo "<h2>Informazioni sul sistema</h2>";
echo "<h3>PHP Info</h3>";
echo "<pre>";
echo "Versione PHP: " . phpversion() . "\n";
echo "Sistema operativo: " . php_uname() . "\n";
echo "</pre>";

// Esamina estensioni PHP caricate
echo "<h2>Estensioni PHP caricate</h2>";
echo "<pre>";
print_r(get_loaded_extensions());
echo "</pre>";

// Controlla connessioni SSL/TLS
echo "<h2>Connessioni SSL/TLS</h2>";
if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    echo "Connessione HTTPS attiva.<br>";
} else {
    echo "Connessione non protetta (HTTP).<br>";
}

// Test del database, se applicabile
echo "<h2>Connessione al database (se configurata)</h2>";
if (function_exists('mysqli_connect')) {
    echo "Estensione MySQLi disponibile. Configurazione necessaria per testare.<br>";
} else {
    echo "Estensione MySQLi non disponibile.<br>";
}

// Fine dello script
echo "<h2>Fine della diagnostica</h2>";
?>
