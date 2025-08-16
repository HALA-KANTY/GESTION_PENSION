<?php
// Configuration de l'application
session_start();

// 1. Paramètres de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'gestion_pensions');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// 2. Configuration de l'application
define('APP_NAME', 'Gestion des Pensions');
define('APP_VERSION', '1.0.0');
define('APP_DEBUG', true); // Mettre à false en production

// 3. Initialisation de la connexion à la base de données
try {
    $dsn = "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=".DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    
    $conn = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // Gestion des erreurs différente en mode debug/production
    if (APP_DEBUG) {
        die("Erreur de connexion à la base de données: " . $e->getMessage());
    } else {
        error_log("Database connection error: " . $e->getMessage());
        die("Une erreur est survenue. Veuillez réessayer plus tard.");
    }
}

// 4. Fonctions utilitaires
function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}
?>