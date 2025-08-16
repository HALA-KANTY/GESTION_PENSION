<?php
session_start(); // Démarrer la session
session_destroy(); // Détruire la session
header("Location: login.php"); // Rediriger vers la page d'accueil
exit();
?>