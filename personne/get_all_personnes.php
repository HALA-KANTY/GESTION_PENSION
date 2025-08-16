<?php
include '../config.php';

$query = "SELECT * FROM PERSONNE";
$stmt = $conn->query($query);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($results);
?>