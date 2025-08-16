<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include '../config.php';

// Vérification de l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

// Nombre d'éléments par page
$elementsParPage = 8;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $elementsParPage;

// Récupérer le nombre total de paiements
$totalPaiements = $conn->query("SELECT COUNT(*) FROM PAYER")->fetchColumn();
$totalPages = ceil($totalPaiements / $elementsParPage);

// Fonction pour calculer le montant payé en fonction du statut et de la situation
function calculerMontantPayer($statut, $situation, $montant_tarif) {
    if ($statut == 0) { // Si la personne est décédée
        if ($situation == 'Marie(e)') {
            // Si la personne est mariée, le conjoint reçoit 40% du montant
            return $montant_tarif * 0.4;
        } else {
            // Si la personne est décédée et non mariée, le paiement n'est pas possible
            return 0;
        }
    } else {
        // Si la personne est vivante, le montant est 100% du tarif
        return $montant_tarif;
    }
}

// Récupérer les paiements avec les informations nécessaires
$paiements = $conn->query("
    SELECT PAYER.*, PERSONNE.statut, PERSONNE.situation, TARIF.montant 
    FROM PAYER 
    JOIN PERSONNE ON PAYER.IM = PERSONNE.IM 
    JOIN TARIF ON PAYER.num_tarif = TARIF.num_tarif
    LIMIT $elementsParPage OFFSET $offset
")->fetchAll(PDO::FETCH_ASSOC);

// Traitement des opérations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['ajouter'])) {
        // Récupération des données du formulaire
        $IM = $_POST['IM'];
        $date = $_POST['date'];

        // Récupérer le statut et la situation de la personne
        $sql_personne = "SELECT statut, situation, num_tarif FROM PERSONNE WHERE IM = ?";
        $stmt_personne = $conn->prepare($sql_personne);
        $stmt_personne->execute([$IM]);
        $personne = $stmt_personne->fetch(PDO::FETCH_ASSOC);

        if ($personne) {
            $statut = $personne['statut'];
            $situation = $personne['situation'];
            $num_tarif = $personne['num_tarif'];

            // Récupérer le montant du tarif
            $sql_tarif = "SELECT montant FROM TARIF WHERE num_tarif = ?";
            $stmt_tarif = $conn->prepare($sql_tarif);
            $stmt_tarif->execute([$num_tarif]);
            $tarif = $stmt_tarif->fetch(PDO::FETCH_ASSOC);

            if ($tarif) {
                $montant_tarif = $tarif['montant'];
                $montant_payer = calculerMontantPayer($statut, $situation, $montant_tarif);

                if ($montant_payer > 0) {
                    // Vérifier si le paiement existe déjà
                    $sql_check_paiement = "SELECT COUNT(*) FROM PAYER WHERE IM = ? AND num_tarif = ? AND date = ?";
                    $stmt_check_paiement = $conn->prepare($sql_check_paiement);
                    $stmt_check_paiement->execute([$IM, $num_tarif, $date]);
                    $paiement_exists = $stmt_check_paiement->fetchColumn();

                    if ($paiement_exists == 0) {
                        // Le paiement n'existe pas encore, on peut procéder à l'ajout
                        try {
                            $sql = "INSERT INTO PAYER (IM, num_tarif, date, montant_payer) VALUES (?, ?, ?, ?)";
                            $stmt = $conn->prepare($sql);
                            $stmt->execute([$IM, $num_tarif, $date, $montant_payer]);
                            $_SESSION['toast'] = [
                                'message' => 'Paiement ajouté avec succès !',
                                'type' => 'success'
                            ];
                            header('Location: gestion_payer.php');
                            exit();
                        } catch (PDOException $e) {
                            $_SESSION['toast'] = [
                                'message' => 'Erreur: ' . $e->getMessage(),
                                'type' => 'error'
                            ];
                            header('Location: gestion_payer.php');
                            exit();
                        }
                    } else {
                        $_SESSION['toast'] = [
                            'message' => 'Erreur : Ce paiement existe déjà.',
                            'type' => 'error'
                        ];
                        header('Location: gestion_payer.php');
                        exit();
                    }
                } else {
                    $_SESSION['toast'] = [
                        'message' => 'Erreur : La personne est décédée et non mariée. Le paiement ne peut pas être effectué.',
                        'type' => 'error'
                    ];
                    header('Location: gestion_payer.php');
                    exit();
                }
            } else {
                $_SESSION['toast'] = [
                    'message' => 'Erreur : Le tarif associé à l\'IM n\'existe pas.',
                    'type' => 'error'
                ];
                header('Location: gestion_payer.php');
                exit();
            }
        } else {
            $_SESSION['toast'] = [
                'message' => 'Erreur : L\'identifiant (IM) n\'existe pas dans la table PERSONNE.',
                'type' => 'error'
            ];
            header('Location: gestion_payer.php');
            exit();
        }
    }
    
    // Traitement de la modification
    if (isset($_POST['modifier'])) {
        $IM = $_POST['IM'];
        $date = $_POST['date'];
        $old_date = $_POST['old_date'];
        
        try {
            // Vérifier si la nouvelle date existe déjà pour cet IM
            $sql_check = "SELECT COUNT(*) FROM PAYER WHERE IM = ? AND date = ?";
            $stmt_check = $conn->prepare($sql_check);
            $stmt_check->execute([$IM, $date]);
            $exists = $stmt_check->fetchColumn();
            
            if ($exists > 0 && $date != $old_date) {
                $_SESSION['toast'] = [
                    'message' => 'Erreur : Un paiement existe déjà pour cette date.',
                    'type' => 'error'
                ];
                header('Location: gestion_payer.php');
                exit();
            } else {
                // Mettre à jour le paiement
                $sql_update = "UPDATE PAYER SET date = ? WHERE IM = ? AND date = ?";
                $stmt_update = $conn->prepare($sql_update);
                $stmt_update->execute([$date, $IM, $old_date]);
                
                $_SESSION['toast'] = [
                    'message' => 'Paiement modifié avec succès !',
                    'type' => 'success'
                ];
                header('Location: gestion_payer.php');
                exit();
            }
        } catch (PDOException $e) {
            $_SESSION['toast'] = [
                'message' => 'Erreur : ' . $e->getMessage(),
                'type' => 'error'
            ];
            header('Location: gestion_payer.php');
            exit();
        }
    }
}

if (isset($_GET['supprimer'])) {
    // Vérifier si les clés IM et date existent et ne sont pas vides
    if (isset($_GET['IM']) && !empty($_GET['IM']) && isset($_GET['date']) && !empty($_GET['date'])) {
        // Traitement suppression
        $IM = $_GET['IM'];
        $date = $_GET['date'];

        try {
            $sql = "DELETE FROM PAYER WHERE IM=? AND date=?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$IM, $date]);

            $_SESSION['toast'] = [
                'message' => 'Paiement supprimé avec succès !',
                'type' => 'success'
            ];
            header('Location: gestion_payer.php');
            exit();
        } catch (PDOException $e) {
            $_SESSION['toast'] = [
                'message' => 'Erreur : ' . $e->getMessage(),
                'type' => 'error'
            ];
            header('Location: gestion_payer.php');
            exit();
        }
    } else {
        $_SESSION['toast'] = [
            'message' => 'Erreur : Paramètres manquants ou invalides pour la suppression.',
            'type' => 'error'
        ];
        header('Location: gestion_payer.php');
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Paiements - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Toast notifications */
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
        }
        
        .toast {
            padding: 15px 20px;
            margin-bottom: 15px;
            border-radius: 4px;
            color: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            transform: translateX(150%);
            transition: transform 0.3s ease-in-out;
        }
        
        .toast.show {
            transform: translateX(0);
        }
        
        .toast.success {
            background-color: #28a745;
        }
        
        .toast.error {
            background-color: #dc3545;
        }
        
        .toast-close {
            background: none;
            border: none;
            color: white;
            font-size: 1.2rem;
            cursor: pointer;
            margin-left: 15px;
        }

        :root {
            --primary: #1d2539;
            --secondary: #F2F3F7;
            --accent: #FE3B32;
            --light-gray: #e0e0e0;
            --dark-gray: #333;
            --white: #fff;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
        }
        
        body {
            background-color: var(--secondary);
            color: var(--dark-gray);
            line-height: 1.6;
        }
        
        .container {
            display: flex;
            min-height: 100vh;
            position: relative;
        }
        
        /* Sidebar Styles */
        .sidebar {
            width: 250px;
            background-color: var(--primary);
            color: var(--white);
            padding: 20px 0;
            transition: all 0.3s ease;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
            transform: translateX(0);
        }
        
        .sidebar-header {
            display: flex;
            align-items: center;
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .sidebar-header img {
            width: 100%;
            margin-bottom: -50px;
            margin-top: -30%;
        }
        
        .nav-menu {
            padding: 20px 0;
        }
        
        .nav-item {
            display: flex;
            align-items: center;
            padding: 12px 20px;
            color: var(--white);
            text-decoration: none;
            transition: all 0.3s;
            margin-bottom: 5px;
        }
        
        .nav-item:hover, .nav-item.active {
            background-color: rgba(255, 255, 255, 0.1);
            border-left: 3px solid var(--accent);
        }
        
        .nav-item i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        
        .logout-btn {
            position: absolute;
            bottom: 20px;
            width: calc(100% - 40px);
            margin: 0 20px;
        }
        
        /* Main Content Styles */
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 20px;
            transition: all 0.3s ease;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid var(--light-gray);
        }
        
        .header h1 {
            color: var(--primary);
            font-size: 1.8rem;
        }
        
        .user-info {
            display: flex;
            align-items: center;
        }
        
        .user-info img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 10px;
        }
        
        /* Mobile menu button */
        .menu-toggle {
            display: none;
            background: var(--accent);
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 5px;
            font-size: 1.2rem;
            cursor: pointer;
            margin-right: 15px;
        }
        
        /* Bouton Ajouter */
        .add-btn {
            background-color: var(--accent);
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: bold;
        }
        
        .add-btn:hover {
            opacity: 0.9;
        }
        
        /* Bouton Recherche */
        .search-container {
            margin-top: -55px;
            display: flex;
            justify-content: flex-end;
            margin-bottom: 10px;
        }
        
        .search-btn {
            background-color: var(--primary);
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: bold;
            text-decoration: none;
            white-space: nowrap;
        }
        
        .search-btn:hover {
            opacity: 0.9;
        }
        
        /* Tableau */
        .table-responsive {
            overflow-x: auto;
            border-radius: 8px;
            box-shadow: var(--shadow);
            background: white;
            margin-bottom: 10px;
        }
        
        table {
            width: 100%;
            min-width: 600px;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--light-gray);
        }
        
        th {
            background-color: var(--primary);
            color: var(--white);
            position: sticky;
            top: 0;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
        }
        
        .action-btn {
            background: none;
            border: none;
            cursor: pointer;
            color: var(--accent);
            font-size: 1rem;
            padding: 5px;
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 5px;
            margin-top: 10px;
        }
        
        .pagination a {
            padding: 8px 12px;
            text-decoration: none;
            color: var(--primary);
            border: 1px solid var(--light-gray);
            border-radius: 5px;
        }
        
        .pagination a.active {
            background-color: var(--accent);
            color: white;
            border-color: var(--accent);
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 2000;
            justify-content: center;
            align-items: center;
            backdrop-filter: blur(5px);
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background-color: var(--white);
            border-radius: 8px;
            padding: 20px;
            width: 90%;
            max-width: 600px;
            box-shadow: var(--shadow);
            animation: modalFadeIn 0.3s;
        }
        
        @keyframes modalFadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--light-gray);
        }
        
        .modal-header h2 {
            color: var(--primary);
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .close-btn {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: var(--dark-gray);
        }
        
        /* Form Styles */
        .form-group {
            position: relative;
            margin-bottom: 20px;
        }
        
        .form-group input, .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--light-gray);
            border-radius: 5px;
            font-size: 1rem;
        }
        
        .form-group input:focus, .form-group select:focus {
            border-color: var(--primary);
            outline: none;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--primary);
            font-weight: 500;
        }
        
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
        }
        
        .btn {
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }
        
        .btn-primary {
            background-color:#155724;
            color: white;
        }
        
        .btn-secondary {
            background-color: var(--accent);
            color: white;
        }
        
        /* Responsive Styles */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .menu-toggle {
                display: block;
            }
        }
        
        @media (max-width: 768px) {
            .search-container {
                justify-content: flex-start;
                  margin-top: 0px;
            }
            
            .search-btn {
                width: 100%;
                justify-content: center;
            }
             table thead {
                display: none;
            }
            .table-responsive {
                border: 1px solid var(--light-gray);
            }
            tr {
                display: block;
                margin-bottom: 15px;
                border: 1px solid var(--light-gray);
                border-radius: 5px;
            }
            table {
                min-width: 100%;
            }
           td {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 10px;
                text-align: right;
                border-bottom: 1px solid var(--light-gray);
            }
            
            td::before {
                content: attr(data-label);
                font-weight: bold;
                margin-right: 15px;
                text-align: left;
            }
            
            .action-buttons {
                display: flex;
                justify-content: flex-end;
                grid-column: 1 / -1;
            }
            
            /* .action-buttons::before {
                content: "Actions";
                font-weight: bold;
                color: var(--primary);
                margin-right: auto;
            } */
        }
        
        @media (max-width: 576px) {
            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <img src="../icone/logo.png" alt="Logo">
            </div>
            
            <nav class="nav-menu">
                <a href="../dashboard.php" class="nav-item">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Tableau de bord</span>
                </a>
                <a href="../tarif/gestion_tarif2.php" class="nav-item">
                    <i class="fas fa-money-bill-wave"></i>
                    <span>Tarifs</span>
                </a>
                <a href="../personne/gestion_personne2.php" class="nav-item">
                    <i class="fas fa-users"></i>
                    <span>Personnes</span>
                </a>
                <a href="gestion_payer.php" class="nav-item active">
                    <i class="fas fa-credit-card"></i>
                    <span>Paiements</span>
                </a>
                <a href="../conjoint/deces.php" class="nav-item">
                    <i class="fas fa-cross"></i>
                    <span>Gérer un Décès</span>
                </a>
                <a href="../statistiques/liste_statut.php" class="nav-item">
                    <i class="fas fa-list"></i>
                    <span>Liste par Statut</span>
                </a>
                <a href="../statistiques/histogramme.php" class="nav-item">
                    <i class="fas fa-chart-bar"></i>
                    <span>Histogramme</span>
                </a>
                
                <a href="../logout.php" class="nav-item logout-btn" onclick="return confirmLogout()">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Se déconnecter</span>
                </a>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <div class="header">
                <div>
                    <button class="menu-toggle" id="menuToggle">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h1>Gestion des Paiements</h1>
                </div>
                <div class="user-info">
                    <img src="../icone/user.png" alt="User">
                    <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                </div>
            </div>
            
            <!-- Bouton Ajouter -->
            <button onclick="openModal('add-modal')" class="add-btn">
                <i class="fas fa-plus"></i> Ajouter un Paiement
            </button>
            
            <!-- Bouton Recherche -->
            <div class="search-container">
                <a href="../payer/lister_paiements.php" class="search-btn">
                    <i class="fas fa-search"></i> Recherche de Paiement entre deux dates
                </a>
            </div>
            
            <!-- Tableau des paiements -->
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Identifiant (IM)</th>
                            <th>Numéro de tarif</th>
                            <th>Date</th>
                            <th>Montant Payé</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($paiements as $paiement): 
                            $montant_payer = calculerMontantPayer($paiement['statut'], $paiement['situation'], $paiement['montant']);
                        ?>
                        <tr>
                            <td data-label="Identifiant (IM)"><?= htmlspecialchars($paiement['IM']) ?></td>
                            <td data-label="Numéro de tarif"><?= htmlspecialchars($paiement['num_tarif']) ?></td>
                            <td data-label="Date"><?= htmlspecialchars($paiement['date']) ?></td>
                            <td data-label="Montant Payé">
                                <?php if ($montant_payer > 0): ?>
                                    <?= htmlspecialchars($montant_payer) ?>
                                <?php else: ?>
                                    Non applicable (décédé et non marié)
                                <?php endif; ?>
                            </td>
                            <td data-label="Actions">
                                <div class="action-buttons">
                                    <button onclick="openEditModal(
                                        '<?= $paiement['IM'] ?>',
                                        '<?= $paiement['date'] ?>'
                                    )" class="action-btn" title="Modifier">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="?supprimer&IM=<?= $paiement['IM'] ?>&date=<?= $paiement['date'] ?>" 
                                       onclick="return confirm('Confirmer la suppression ?')" 
                                       class="action-btn" title="Supprimer">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                    <a href="generer_pdf.php?IM=<?= $paiement['IM'] ?>&date=<?= $paiement['date'] ?>" 
                                       class="action-btn" title="Générer reçu">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <div class="pagination">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="?page=<?= $i ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
            </div>
        </main>
    </div>
    
    <!-- Modal Ajout -->
    <div id="add-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-plus-circle"></i> Nouveau Paiement</h2>
                <button class="close-btn" onclick="closeModal('add-modal')">&times;</button>
            </div>
            <form method="post">
                <div class="form-group">
                    <label for="IM">Identifiant de la personne (IM)</label>
                    <select id="IM" name="IM" required>
                        <option value="">Sélectionnez un IM</option>
                        <?php
                        // Récupérer les personnes disponibles
                        $personnes = $conn->query("SELECT IM, Nom, Prenoms FROM PERSONNE")->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($personnes as $personne): ?>
                            <option value="<?= htmlspecialchars($personne['IM']) ?>">
                                <?= htmlspecialchars($personne['IM']) ?> - <?= htmlspecialchars($personne['Nom']) ?> <?= htmlspecialchars($personne['Prenoms']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="date">Date du paiement</label>
                    <input type="date" id="date" name="date" required>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('add-modal')">Annuler</button>
                    <button type="submit" name="ajouter" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Modal Modification -->
    <div id="edit-modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Modifier Paiement</h2>
                <button class="close-btn" onclick="closeModal('edit-modal')">&times;</button>
            </div>
            <form method="post">
                <input type="hidden" id="edit_IM" name="IM">
                <input type="hidden" id="edit_old_date" name="old_date">
                
                <div class="form-group">
                    <label for="edit_date">Date du paiement</label>
                    <input type="date" id="edit_date" name="date" required>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('edit-modal')">Annuler</button>
                    <button type="submit" name="modifier" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
    
    <div class="toast-container" id="toastContainer"></div>
    
    <script>
        // Gestion du menu mobile
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');
        
        menuToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            sidebar.classList.toggle('active');
        });
        
        // Fermer le sidebar quand on clique à l'extérieur
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 992 && !sidebar.contains(e.target) && e.target !== menuToggle) {
                sidebar.classList.remove('active');
            }
        });
        
        // Gestion des modals
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }
        
        function openEditModal(IM, date) {
            document.getElementById('edit_IM').value = IM;
            document.getElementById('edit_old_date').value = date;
            document.getElementById('edit_date').value = date;
            
            openModal('edit-modal');
        }
        
        // Fermer les modals quand on clique à l'extérieur
        window.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal')) {
                document.querySelectorAll('.modal').forEach(modal => {
                    modal.classList.remove('active');
                });
            }
        });
        
        // Ajustement responsive
        window.addEventListener('resize', () => {
            if (window.innerWidth > 992) {
                sidebar.classList.remove('active');
            }
        });
        
        function confirmLogout() {
            return confirm("Voulez-vous vraiment vous déconnecter ?");
        }
        
        // Toast notification system
        function showToast(message, type) {
            const toastContainer = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            toast.innerHTML = `
                <span>${message}</span>
                <button class="toast-close">&times;</button>
            `;
            
            toastContainer.appendChild(toast);
            
            // Force reflow to enable transition
            setTimeout(() => {
                toast.classList.add('show');
            }, 10);
            
            // Auto-remove after 5 seconds
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => {
                    toast.remove();
                }, 300);
            }, 5000);
            
            // Close button
            toast.querySelector('.toast-close').addEventListener('click', () => {
                toast.classList.remove('show');
                setTimeout(() => {
                    toast.remove();
                }, 300);
            });
        }
        
        // Show any PHP messages on page load
        window.addEventListener('DOMContentLoaded', () => {
            <?php if (isset($_SESSION['toast'])): ?>
                showToast('<?php echo addslashes($_SESSION['toast']['message']); ?>', '<?php echo $_SESSION['toast']['type']; ?>');
                <?php unset($_SESSION['toast']); ?>
            <?php endif; ?>
        });
    </script>
</body>
</html>