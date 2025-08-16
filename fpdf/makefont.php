<?php
require('fpdf.php');
require('makefont.php');

// Générer les fichiers FreeSerif.php et FreeSerif.z
MakeFont('font/FreeSerif.ttf', 'cp1252');
?>