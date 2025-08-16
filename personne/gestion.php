<?php
require('../fpdf/fpdf.php');
ob_start(); // Démarre la mise en mémoire tampon

class PDF extends FPDF {
    function Header() {
        // Logo
        $this->Image('../icone/ds.png', 10, 10, 30); // Remplace 'logo.png' par le chemin de ton logo

        // Titre
        $this->SetFont('Arial', 'B', 16);
        $this->Cell(0, 10, 'REÇU DE PAIEMENT', 0, 1, 'C');
        $this->SetFont('Arial', 'I', 12);
        $this->Cell(0, 10, 'Transaction sécurisée', 0, 1, 'C');
        $this->Ln(10);

        // Ligne de séparation
        $this->SetDrawColor(0, 0, 0);
        $this->SetLineWidth(0.5);
        $this->Line(10, 35, 200, 35);
        $this->Ln(10);
    }

    function Footer() {
        $this->SetY(-20);
        $this->SetFont('Arial', 'I', 10);
        $this->Cell(0, 10, 'Merci pour votre confiance', 0, 0, 'C');
    }

    function montantEnLettres($montant) {
        $f = new NumberFormatter('fr', NumberFormatter::SPELLOUT);
        return ucfirst($f->format($montant)) . " francs CFA";
    }
}

$pdf = new PDF();
$pdf->AddPage();
$pdf->SetFont('Arial', '', 12);

// Données du reçu
$im = "123456";
$nom = "Doe";
$prenom = "John";
$numero_tarif = "T-789";
$montant = 25000;
$date_paiement = "14/03/2025";
$recu_par = "Agent Paul";
$montant_lettres = $pdf->montantEnLettres($montant);

// Informations sous forme de tableau centré
$pdf->SetFillColor(230, 230, 230); // Couleur de fond pour les en-têtes
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(60, 10, "Informations", 1, 0, 'C', true);
$pdf->Cell(100, 10, "Détails", 1, 1, 'C', true);
$pdf->SetFont('Arial', '', 12);

$data = [
    "IM" => $im,
    "Nom" => $nom,
    "Prénom" => $prenom,
    "Numéro de Tarif" => $numero_tarif,
    "Montant Reçu" => number_format($montant, 0, ',', ' ') . " FCFA",
    "Date de Paiement" => $date_paiement,
    "Reçu par" => $recu_par
];

foreach ($data as $key => $value) {
    $pdf->Cell(60, 10, mb_convert_encoding($key, 'ISO-8859-1', 'UTF-8'), 1, 0, 'C');
    $pdf->Cell(100, 10, mb_convert_encoding($value, 'ISO-8859-1', 'UTF-8'), 1, 1, 'C');
}

// Montant en lettres
$pdf->Ln(5);
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 10, "Montant en lettres :", 0, 1);
$pdf->SetFont('Arial', '', 12);
$pdf->MultiCell(0, 10, mb_convert_encoding("Le montant de : " . $montant_lettres, 'ISO-8859-1', 'UTF-8'), 0, 'L');

// Signatures
$pdf->Ln(10);
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(90, 10, "Signature du Client", 1, 0, 'C');
$pdf->Cell(90, 10, "Signature de l'Agent", 1, 1, 'C');
$pdf->Ln(15);
$pdf->Cell(90, 15, "", 1, 0); // Case vide pour signature client
$pdf->Cell(90, 15, "", 1, 1); // Case vide pour signature agent

ob_end_clean(); // Nettoie la mémoire tampon
$pdf->Output();
?>