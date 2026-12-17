<?php
/**
 * Enregistre une salle et les mesures fournies dans la requête GET.
 * Chaque mesure est liée à la salle par l'identifiant généré lors de son insertion.
 */

// Associe chaque nom de paramètre reçu à sa table, sa colonne et sa clé étrangère.
$parametresMesures = [
    'temperature' => [
        'table' => 'temperature',
        'colonne' => 'temp',
        'cle' => 'id_temperature',
    ],
    'humidite' => [
        'table' => 'humidite',
        'colonne' => 'hum',
        'cle' => 'id_humidite',
    ],
    'co2' => [
        'table' => 'co2',
        'colonne' => 'co2val',
        'cle' => 'id_co2',
    ],
];
$bdd = null;

try {
    // Le numéro de salle est nécessaire pour rattacher les données à une salle.
    if (!isset($_GET['numero_classe']) || !is_scalar($_GET['numero_classe'])) {
        throw new InvalidArgumentException('Le numéro de salle est obligatoire.');
    }

    $numeroSalle = trim((string) $_GET['numero_classe']);
    if ($numeroSalle === '') {
        throw new InvalidArgumentException('Le numéro de salle est obligatoire.');
    }

    // Valide les mesures présentes et les convertit selon l'échelle utilisée
    // par le capteur (valeur reçue divisée par 100).
    $valeurs = [];
    foreach ($parametresMesures as $parametre => $definition) {
        if (isset($_GET[$parametre])) {
            if (!is_scalar($_GET[$parametre]) || !is_numeric($_GET[$parametre])) {
                throw new InvalidArgumentException('Valeur de mesure invalide : ' . $parametre);
            }
            $valeurs[$parametre] = (float) $_GET[$parametre] / 100;
        }
    }

    // Regroupe toutes les écritures dans une transaction pour éviter
    // de conserver une salle ou une mesure partiellement enregistrée.
    $bdd = new PDO(
        'mysql:host=localhost;dbname=lecture_temperature',
        'root',
        '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $bdd->beginTransaction();

    // Crée d'abord la salle. Les clés étrangères restent nulles
    // pour les types de mesure absents de la requête.
    $requeteSalle = $bdd->prepare(
        'INSERT INTO salle (numero, id_temperature, id_humidite, id_co2)
         VALUES (:numero, NULL, NULL, NULL)'
    );
    $requeteSalle->execute(['numero' => $numeroSalle]);
    $idSalle = (int) $bdd->lastInsertId();

    $messages = ['Salle ' . htmlspecialchars($numeroSalle, ENT_QUOTES, 'UTF-8') . ' créée.'];

    // Pour chaque mesure reçue : insère sa valeur, récupère son nouvel ID,
    // puis enregistre cet ID dans la colonne correspondante de la salle.
    foreach ($valeurs as $parametre => $valeur) {
        $definition = $parametresMesures[$parametre];
        $requeteMesure = $bdd->prepare(
            'INSERT INTO ' . $definition['table'] . ' (' . $definition['colonne'] . ') VALUES (:valeur)'
        );
        $requeteMesure->execute(['valeur' => $valeur]);
        $idMesure = (int) $bdd->lastInsertId();

        $requeteLien = $bdd->prepare(
            'UPDATE salle SET ' . $definition['cle'] . ' = :id_mesure WHERE id = :id_salle'
        );
        $requeteLien->execute([
            'id_mesure' => $idMesure,
            'id_salle' => $idSalle,
        ]);
        $messages[] = 'Donnée ' . $parametre . ' enregistrée.';
    }

    // Confirme la salle et toutes ses mesures uniquement si tout a réussi.
    $bdd->commit();

    echo implode('<br>', $messages);
} catch (Exception $e) {
    // En cas d'erreur, annule toutes les écritures de cette requête.
    if ($bdd instanceof PDO && $bdd->inTransaction()) {
        $bdd->rollBack();
    }
    die('Erreur : ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}
