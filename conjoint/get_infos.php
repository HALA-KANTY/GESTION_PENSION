<?php
include '../config.php';

if (isset($_GET['IM'])) {
    $IM = $_GET['IM'];

    // Récupérer les informations de la personne
    $sql = "SELECT Nom, Prenoms, num_tarif, NomConjoint, PrenomConjoint FROM PERSONNE WHERE IM = :IM";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':IM' => $IM]);
    $personne = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($personne) {
        // Récupérer le montant de la pension
        $sql = "SELECT montant FROM TARIF WHERE num_tarif = :num_tarif";
        $stmt = $conn->prepare($sql);
        $stmt->execute([':num_tarif' => $personne['num_tarif']]);
        $montant_pension = $stmt->fetchColumn();

        // Retourner les informations au format JSON
        header('Content-Type: application/json');
        echo json_encode([
            'nom' => $personne['Nom'],
            'prenom' => $personne['Prenoms'],
            'montant_pension' => (float)$montant_pension, // Conversion en float
            'montant_pension_formatted' => number_format($montant_pension, 0, ',', ' '), // Pour l'affichage
            'nom_conjoint' => $personne['NomConjoint'],
            'prenom_conjoint' => $personne['PrenomConjoint']
        ]);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Personne non trouvée.']);
    }
} else {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'IM non fourni.']);
}
?>