<?php
session_start();

if (isset($_SESSION['identifiant'])) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="login-page">
    <main class="login-card">
        <h1>Connexion</h1>
        <p class="login-intro">Connectez-vous pour consulter les données de température.</p>

        <form action="process_login.php" method="post" class="login-form">
            <label for="identifiant">Nom d'utilisateur</label>
            <input
                type="text"
                id="identifiant"
                name="identifiant"
                autocomplete="username"
                required
            >

            <label for="password">Mot de passe</label>
            <input
                type="password"
                id="password"
                name="password"
                autocomplete="current-password"
                required
            >

            <button type="submit">Se connecter</button>
        </form>
    </main>
</body>
</html>
