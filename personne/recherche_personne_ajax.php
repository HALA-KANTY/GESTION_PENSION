<?php
// recherche_personne_ajax.php
include '../config.php';

// Récupérer les paramètres
$searchType = $_GET['search_type'] ?? 'nom';
$searchQuery = $_GET['search_query'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$elementsParPage = 6;
$offset = ($page - 1) * $elementsParPage;

// Construire la requête de recherche
$sql = "SELECT * FROM PERSONNE WHERE ";
if ($searchType === 'nom') {
    $sql .= "Nom LIKE :query";
} else {
    $sql .= "IM LIKE :query";
}

// Requête pour le nombre total de résultats
$countSql = "SELECT COUNT(*) FROM PERSONNE WHERE ";
if ($searchType === 'nom') {
    $countSql .= "Nom LIKE :query";
} else {
    $countSql .= "IM LIKE :query";
}

// Préparation et exécution
$stmtCount = $conn->prepare($countSql);
$stmtCount->execute([':query' => '%' . $searchQuery . '%']);
$totalResults = $stmtCount->fetchColumn();
$totalPages = ceil($totalResults / $elementsParPage);

// Requête pour les résultats paginés
$sql .= " LIMIT $elementsParPage OFFSET $offset";
$stmt = $conn->prepare($sql);
$stmt->execute([':query' => '%' . $searchQuery . '%']);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Retourner les résultats et les infos de pagination
echo json_encode([
    'results' => $results,
    'pagination' => [
        'totalPages' => $totalPages,
        'currentPage' => $page,
        'totalResults' => $totalResults
    ]
]);
// ... (votre code existant)


?>