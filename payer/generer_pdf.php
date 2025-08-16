<?php
require('../fpdf/fpdf.php');
include '../config.php'; // Inclure la configuration de la base de données

// Récupérer l'IM et la date du paiement à partir de l'URL
if (isset($_GET['IM']) && isset($_GET['date'])) {
    $IM = $_GET['IM'];
    $date = $_GET['date'];

    // Récupérer les informations du paiement et de la personne
    $sql = "SELECT PAYER.*, PERSONNE.Nom, PERSONNE.Prenoms, PERSONNE.NomConjoint, PERSONNE.PrenomConjoint, TARIF.montant 
            FROM PAYER 
            JOIN PERSONNE ON PAYER.IM = PERSONNE.IM 
            JOIN TARIF ON PAYER.num_tarif = TARIF.num_tarif 
            WHERE PAYER.IM = ? AND PAYER.date = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$IM, $date]);
    $paiement = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($paiement) {
        // Créer un nouveau PDF en format A5
        $pdf = new FPDF('P', 'mm', 'A5'); // Format A5 (148 mm x 210 mm)
        $pdf->AddPage();

        // // Logo
        // $pdf->Image('../icone/ds.png', 10, 10, 30); // Logo en haut à gauche

        // Titre
        $pdf->SetFont('Times', 'B', 14);
        $text = mb_convert_encoding('REÇU DE PAIEMENT', 'ISO-8859-1', 'UTF-8');
        $pdf->Cell(0, 10, $text, 0, 1, 'C');
        $pdf->Ln(5);

        // Ligne de séparation
        $pdf->SetDrawColor(0, 0, 0);
        $pdf->SetLineWidth(0.3);
        $pdf->Line(10, 30, 138, 30);
        $pdf->Ln(10);

        // Informations du bénéficiaire et détails du paiement
        $pdf->SetFont('Times', '', 10);

        $pdf->Cell(35, 8, mb_convert_encoding('IM :', 'ISO-8859-1', 'UTF-8'), 0, 0);
        $pdf->Cell(40, 8, $paiement['IM'], 0, 0);
        $pdf->Cell(35, 8, mb_convert_encoding('Numéro de tarif :', 'ISO-8859-1', 'UTF-8'), 0, 0);
        $pdf->Cell(0, 8, $paiement['num_tarif'], 0, 1);

        $pdf->Cell(35, 8, mb_convert_encoding('Nom :', 'ISO-8859-1', 'UTF-8'), 0, 0);
        $pdf->Cell(40, 8, mb_convert_encoding($paiement['Nom'], 'ISO-8859-1', 'UTF-8'), 0, 0);
        $pdf->Cell(35, 8, mb_convert_encoding('Montant payé :', 'ISO-8859-1', 'UTF-8'), 0, 0);
        $pdf->Cell(0, 8, number_format($paiement['montant_payer'], 0, ',', ' ') . ' Ar', 0, 1);

        $pdf->Cell(35, 8, mb_convert_encoding('Prénoms :', 'ISO-8859-1', 'UTF-8'), 0, 0);
        $pdf->Cell(40, 8, mb_convert_encoding($paiement['Prenoms'], 'ISO-8859-1', 'UTF-8'), 0, 0);
        $pdf->Cell(35, 8, mb_convert_encoding('Date du paiement :', 'ISO-8859-1', 'UTF-8'), 0, 0);
        $pdf->Cell(0, 8, $paiement['date'], 0, 1);

        // Afficher le conjoint uniquement si les champs sont remplis
        if (!empty($paiement['NomConjoint']) || !empty($paiement['PrenomConjoint'])) {
            $pdf->Cell(35, 8, mb_convert_encoding('Conjoint :', 'ISO-8859-1', 'UTF-8'), 0, 0);
            $pdf->Cell(0, 8, mb_convert_encoding($paiement['NomConjoint'] . ' ' . $paiement['PrenomConjoint'], 'ISO-8859-1', 'UTF-8'), 0, 1);
        }
        $pdf->Ln(10);

        // Montant en lettres
        $pdf->SetFont('Times', 'B', 10);
        $montant_lettres = montantEnLettres($paiement['montant_payer']);
        $pdf->MultiCell(0, 8, mb_convert_encoding("MONTANT TOTAL : " . $montant_lettres, 'ISO-8859-1', 'UTF-8'), 0, 'L');
        $pdf->Ln(10);

        // Signatures
        $pdf->SetFont('Times', 'B', 10);
        $pdf->Cell(65, 8, mb_convert_encoding('Signature du Client', 'ISO-8859-1', 'UTF-8'), 0, 0, 'C');
        $pdf->Cell(65, 8, mb_convert_encoding("Signature de l'Agent", 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');
        $pdf->Cell(65, 15, '', 'B', 0);
        $pdf->Cell(65, 15, '', 'B', 1);

        // Pied de page
       
        $pdf->SetFont('Times', 'I', 8);
        $pdf->Cell(0, 8, mb_convert_encoding('Merci de votre confiance.', 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');
        $pdf->Cell(0, 8, mb_convert_encoding('Service des Pensions - Tél : +261 32 85 351 18 / +261 33 86 890 35', 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');

        // Générer le PDF
        $pdf->Output('D', 'recu_paiement_' . $paiement['IM'] . '_' . $paiement['date'] . '.pdf');
        exit;
    } else {
        echo "<script>alert('Erreur : Paiement non trouvé pour cette date.'); window.history.back();</script>";
    }
} else {
    echo "<script>alert('Erreur : Identifiant (IM) ou date manquant.'); window.history.back();</script>";
}

// Fonction pour convertir le montant en lettres
function montantEnLettres($montant) {
    $f = new NumberFormatter('fr', NumberFormatter::SPELLOUT);
    return ucfirst($f->format($montant)) . " Ariary";
}
?>