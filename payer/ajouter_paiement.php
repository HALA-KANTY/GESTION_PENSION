<?php
require('../fpdf/fpdf.php');

class PDF extends FPDF
{
    function Header()
    {
        $this->SetFont('Arial', 'B', 14);
        $this->Cell(0, 10, 'Recu de paiement', 0, 1, 'C');
        $this->Ln(10);
    }
}

$pdf = new PDF();
$pdf->AddPage();

// Définir la police (Arial fonctionne avec les accents ISO-8859-1)
$pdf->SetFont('Arial', '', 12);

// Affichage du reçu avec des caractères bien encodés
$pdf->Cell(0, 10, 'Nom du client : Jean Dupont', 0, 1);
$pdf->Cell(0, 10, 'Montant : 100,00 EUR', 0, 1);
$pdf->Cell(0, 10, 'Description : Paiement du service', 0, 1);
$pdf->Cell(0, 10, 'Date : 24 Mars 2025', 0, 1);

$pdf->Ln(10);
$pdf->Cell(0, 10, 'Merci pour votre confiance !', 0, 1, 'C');

// Générer le PDF
$pdf->Output();
?>