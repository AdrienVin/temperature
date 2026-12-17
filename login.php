<!--
    Formulaire de connexion : envoie l'identifiant et le mot de passe
    à process_login.php pour vérification.
-->
<form action="process_login.php" method="post">
    <label for="identifiant">Nom d'utilisateur :</label>
    <input type="text" id="identifiant" name="identifiant"><br>

    <label for="password">Mot de passe :</label>
    <input type="password" id="password" name="password"><br>

    <input type="submit" value="Se connecter">
</form>

