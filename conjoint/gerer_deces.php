<?php
include '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $IM = $_POST['IM'];

    // Récupérer le montant de la pension
    $sql = "SELECT montant FROM TARIF WHERE num_tarif = (SELECT num_tarif FROM PERSONNE WHERE IM = :IM)";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':IM' => $IM]);
    $montant_pension = $stmt->fetchColumn();

    // Calculer 40% du montant
    $montant_conjoint = $montant_pension * 0.4;

    // Récupérer les informations du conjoint
    $sql = "SELECT NomConjoint, PrenomConjoint FROM PERSONNE WHERE IM = :IM";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':IM' => $IM]);
    $conjoint = $stmt->fetch(PDO::FETCH_ASSOC);

    // Ajouter le conjoint à la table CONJOINT
    $sql = "INSERT INTO CONJOINT (numPension, NomConjoint, PrenomConjoint, montant)
            VALUES (:numPension, :NomConjoint, :PrenomConjoint, :montant)";
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':numPension' => $IM,
        ':NomConjoint' => $conjoint['NomConjoint'],
        ':PrenomConjoint' => $conjoint['PrenomConjoint'],
        ':montant' => $montant_conjoint
    ]);

    // Mettre à jour le statut de la personne à "décédé"
    $sql = "UPDATE PERSONNE SET statut = 0 WHERE IM = :IM";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':IM' => $IM]);

    echo "Décès géré avec succès. Le conjoint recevra 40% de la pension.";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gérer un Décès</title>
    <link rel="stylesheet" href="../styles.css">
</head>
<body>
    <h1>Gérer un Décès</h1>
    <form method="post">
        <label for="IM">IM de la personne décédée :</label>
        <input type="text" id="IM" name="IM" required><br>
        <button type="submit">Valider</button>
    </form>
</body>
</html>
