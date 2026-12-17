<?php
/**
 * Vérifie les identifiants envoyés par le formulaire de connexion.
 * En cas de succès, crée la session puis redirige vers les données.
 */
session_start();

// Refuse les accès directs : ce fichier attend les données du formulaire POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

// Récupère les champs envoyés par le formulaire.
$user = $_POST['identifiant'] ?? '';
$pass = $_POST['password'] ?? '';

// Ouvre la connexion MySQL avant de rechercher l'utilisateur.
$conn = new mysqli(
    'localhost',
    'root',
    '',
    'lecture_temperature'
);

if ($conn->connect_error) {
    die("Échec de la connexion : " . $conn->connect_error);
}

// La requête préparée évite d'insérer directement les saisies dans le SQL.
$stmt = $conn->prepare("SELECT password FROM user WHERE identifiant = ?");
$stmt->bind_param("s", $user);

$stmt->execute();

$result = $stmt->get_result();
$row = $result->fetch_assoc();

// Vérifie le hash du mot de passe avant d'ouvrir la session authentifiée.
if ($row && password_verify($pass, $row['password'])) {
    session_regenerate_id(true);
    $_SESSION['identifiant'] = $user;
    header('Location: index.php');
    exit;
}

// Les identifiants sont invalides : ferme les ressources et affiche une erreur.
$stmt->close();
$conn->close();
http_response_code(401);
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
    <main class="login-card" role="alert">
        <h1>Connexion impossible</h1>
        <p class="login-error">Nom d'utilisateur ou mot de passe incorrect.</p>
        <a class="login-retry" href="login.php">Réessayer</a>
    </main>
</body>
</html>