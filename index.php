<?php
/**
 * Affiche les mesures récentes ou celles d'une salle choisie.
 * La page est réservée aux utilisateurs ayant ouvert une session.
 */
session_start();

// Une session est nécessaire pour accéder aux données.
if (!isset($_SESSION['identifiant'])) {
    die(
        'Vous devez être connecté pour voir les données de température. '
        . '<a href="login.php">Se connecter</a>'
    );
}

try {
    // Ouvre la connexion à la base et signale immédiatement les erreurs SQL.
    $bdd = new PDO(
        'mysql:host=localhost;dbname=lecture_temperature',
        'root',
        '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    // Charge les numéros distincts afin de remplir le menu sans doublons.
    $salles = $bdd->query("SELECT DISTINCT numero
                           FROM salle
                           WHERE numero IS NOT NULL AND numero <> ''
                           ORDER BY numero")
        ->fetchAll(PDO::FETCH_COLUMN);

    // Un numéro invalide ou absent correspond au mode « mesures récentes ».
    $numeroSalle = isset($_GET['salle']) ? (string) $_GET['salle'] : '';
    if (!in_array($numeroSalle, $salles, true)) {
        $numeroSalle = '';
    }

    // Avec une salle choisie, les clés étrangères relient ses relevés.
    if ($numeroSalle !== '') {
        $reponse = $bdd->prepare('SELECT s.numero, COALESCE(t.time, h.time, c.time) AS time,
                                         t.temp, h.hum, c.co2val
                                  FROM salle s
                                  LEFT JOIN temperature t ON t.id = s.id_temperature
                                  LEFT JOIN humidite h ON h.id = s.id_humidite
                                  LEFT JOIN co2 c ON c.id = s.id_co2
                                  WHERE s.numero = :numero
                                  ORDER BY COALESCE(t.time, h.time, c.time) DESC, s.id DESC
                                  LIMIT 12');
        $reponse->execute(['numero' => $numeroSalle]);
    } else {
        // Sans filtre, rassemble les tables de mesures et associe un numéro
        // de salle seulement si la mesure possède une relation correspondante.
        $reponse = $bdd->query('SELECT numero, time, MAX(temp) AS temp, MAX(hum) AS hum, MAX(co2val) AS co2val
                                FROM (
                                    SELECT s.numero, t.time, t.temp, NULL AS hum, NULL AS co2val
                                    FROM temperature t
                                    LEFT JOIN salle s ON s.id_temperature = t.id
                                    UNION ALL
                                    SELECT s.numero, h.time, NULL AS temp, h.hum, NULL AS co2val
                                    FROM humidite h
                                    LEFT JOIN salle s ON s.id_humidite = h.id
                                    UNION ALL
                                    SELECT s.numero, c.time, NULL AS temp, NULL AS hum, c.co2val
                                    FROM co2 c
                                    LEFT JOIN salle s ON s.id_co2 = c.id
                                ) AS mesures
                                GROUP BY numero, time
                                ORDER BY time DESC
                                LIMIT 12');
    }
} catch (PDOException $e) {
    // Affiche l'erreur au lieu de présenter des données incomplètes.
    die('Erreur : ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="refresh" content="5">
    <title>Données</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>Données de température</h1>

    <form class="selection-salle" method="get">
        <label for="salle">Sélectionner une salle :</label>
        <select name="salle" id="salle" onchange="this.form.submit()">
            <option value="" <?= $numeroSalle === '' ? 'selected' : '' ?>>
                Mesures récentes (sans filtre par salle)
            </option>

            <?php // La boucle crée une option pour chaque numéro distinct renvoyé par la base. ?>
            <?php foreach ($salles as $salle) { ?>
                <option
                    value="<?= htmlspecialchars((string) $salle, ENT_QUOTES, 'UTF-8') ?>"
                    <?= $salle === $numeroSalle ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars((string) $salle, ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php } ?>
        </select>

        <noscript>
            <button type="submit">Afficher</button>
        </noscript>
    </form>

    <?php if (!$salles) { ?>
        <p class="message-salle">Aucune salle n'est enregistrée.</p>
    <?php } ?>

    <table border="1" cellspacing="1" cellpadding="1">
        <tr class="titre_tab">
            <td>&nbsp; Numéro de classe&nbsp;</td>
            <td>&nbsp; Date &amp; heure&nbsp;</td>
            <td>&nbsp; Température&nbsp;</td>
            <td>&nbsp; Humidité&nbsp;</td>
            <td>&nbsp; CO2&nbsp;</td>
        </tr>

        <?php // La boucle affiche chaque ligne renvoyée par la requête active. ?>
        <?php while ($donnees = $reponse->fetch(PDO::FETCH_ASSOC)) { ?>
            <tr>
                <?php
                // Une mesure non associée à une salle n'a pas de numéro à afficher.
                $numeroClasse = $donnees['numero'] ?? '';
                if ($numeroClasse === '') {
                    $numeroClasse = '—';
                }
                ?>
                <td><?= htmlspecialchars((string) $numeroClasse, ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string) ($donnees['time'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string) ($donnees['temp'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string) ($donnees['hum'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars((string) ($donnees['co2val'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
        <?php } ?>
    </table>
</body>
</html>
