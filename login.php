<?php
// login.php

session_start(); // Avvia la sessione

// Se l'utente è già loggato, reindirizzalo alla pagina protetta
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require 'db_connect.php'; // Include la connessione al DB
$errore = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Prepara la query per evitare SQL injection
    $stmt = $conn->prepare("SELECT id, password FROM utenti WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $utente = $result->fetch_assoc();
        
        // Verifica la password hashata
        if (password_verify($password, $utente['password'])) {
            // Password corretta, imposta le variabili di sessione
            $_SESSION['user_id'] = $utente['id'];
            $_SESSION['username'] = $username;
            
            // Reindirizza alla pagina protetta
            header("Location: index.php");
            exit();
        } else {
            $errore = "Username o password non validi.";
        }
    } else {
        $errore = "Username o password non validi.";
    }
    $stmt->close();
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <style>
        body { font-family: sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; }
        form { border: 1px solid #ccc; padding: 20px; border-radius: 5px; }
        .errore { color: red; }
    </style>
</head>
<body>
    <form action="login.php" method="post">
        <h2>Accedi</h2>
        <?php if ($errore): ?>
            <p class="errore"><?php echo $errore; ?></p>
        <?php endif; ?>
        <div>
            <label for="username">Username:</label>
            <input type="text" id="username" name="username" required>
        </div>
        <div style="margin-top: 10px;">
            <label for="password">Password:</label>
            <input type="password" id="password" name="password" required>
        </div>
        <div style="margin-top: 15px;">
            <button type="submit">Login</button>
        </div>
    </form>
</body>
</html>