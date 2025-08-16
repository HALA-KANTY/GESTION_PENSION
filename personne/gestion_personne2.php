<?php
include '../config.php';

// Vérification de l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

// Nombre d'éléments par page
$elementsParPage = 6;

// Récupérer le numéro de la page actuelle (par défaut, page 1)
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $elementsParPage;

// Récupérer le nombre total de personnes
$totalPersonnes = $conn->query("SELECT COUNT(*) FROM PERSONNE")->fetchColumn();
$totalPages = ceil($totalPersonnes / $elementsParPage);

// Récupérer les personnes avec pagination
$personnes = $conn->query("SELECT * FROM PERSONNE LIMIT $elementsParPage OFFSET $offset")->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les num_tarif existants dans la table TARIF
$tarifs = $conn->query("SELECT num_tarif FROM TARIF")->fetchAll(PDO::FETCH_COLUMN);

// Traitement des opérations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['ajouter'])) {
        // Récupération des données du formulaire
        $IM = $_POST['IM'];
        $Nom = $_POST['Nom'];
        $Prenoms = $_POST['Prenoms'];
        $datenais = $_POST['datenais'];
        $Contact = $_POST['Contact'];
        $statut = $_POST['statut'];
        $situation = $_POST['situation'];
        $NomConjoint = $_POST['NomConjoint'];
        $PrenomConjoint = $_POST['PrenomConjoint'];
        $num_tarif = $_POST['num_tarif'];

        // Vérifier si le num_tarif existe dans la table TARIF
        if (in_array($num_tarif, $tarifs)) {
            try {
                $sql = "INSERT INTO PERSONNE (IM, Nom, Prenoms, datenais, Contact, statut, situation, NomConjoint, PrenomConjoint, num_tarif) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->execute([$IM, $Nom, $Prenoms, $datenais, $Contact, $statut, $situation, $NomConjoint, $PrenomConjoint, $num_tarif]);
                $_SESSION['toast'] = [
                    'message' => 'Personne ajoutée avec succès !',
                    'type' => 'success'
                ];
                header('Location: gestion_personne2.php');
                exit();
            } catch (PDOException $e) {
                $_SESSION['toast'] = [
                    'message' => 'Erreur: ' . $e->getMessage(),
                    'type' => 'error'
                ];
                header('Location: gestion_personne2.php');
                exit();
            }
        } else {
            $_SESSION['toast'] = [
                'message' => 'Erreur : Le numéro de tarif n\'existe pas dans la table TARIF.',
                'type' => 'error'
            ];
            header('Location: gestion_personne2.php');
            exit();
        }
    } elseif (isset($_POST['modifier'])) {
        // Récupération des données du formulaire
        $IM = $_POST['IM'];
        $Nom = $_POST['Nom'];
        $Prenoms = $_POST['Prenoms'];
        $datenais = $_POST['datenais'];
        $Contact = $_POST['Contact'];
        $statut = $_POST['statut'];
        $situation = $_POST['situation'];
        $NomConjoint = $_POST['NomConjoint'];
        $PrenomConjoint = $_POST['PrenomConjoint'];
        $num_tarif = $_POST['num_tarif'];

        // Vérifier si le num_tarif existe dans la table TARIF
        if (in_array($num_tarif, $tarifs)) {
            try {
                $sql = "UPDATE PERSONNE SET Nom=?, Prenoms=?, datenais=?, Contact=?, statut=?, situation=?, NomConjoint=?, PrenomConjoint=?, num_tarif=? WHERE IM=?";
                $stmt = $conn->prepare($sql);
                $stmt->execute([$Nom, $Prenoms, $datenais, $Contact, $statut, $situation, $NomConjoint, $PrenomConjoint, $num_tarif, $IM]);
                $_SESSION['toast'] = [
                    'message' => 'Personne modifiée avec succès !',
                    'type' => 'success'
                ];
                header('Location: gestion_personne2.php');
                exit();
            } catch (PDOException $e) {
                $_SESSION['toast'] = [
                    'message' => 'Erreur: ' . $e->getMessage(),
                    'type' => 'error'
                ];
                header('Location: gestion_personne2.php');
                exit();
            }
        } else {
            $_SESSION['toast'] = [
                'message' => 'Erreur : Le numéro de tarif n\'existe pas dans la table TARIF.',
                'type' => 'error'
            ];
            header('Location: gestion_personne2.php');
            exit();
        }
    }
}

if (isset($_GET['supprimer'])) {
    $IM = $_GET['supprimer'];
    try {
        $sql = "DELETE FROM PERSONNE WHERE IM=?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$IM]);
        $_SESSION['toast'] = [
            'message' => 'Personne supprimée avec succès !',
            'type' => 'success'
        ];
    } catch (PDOException $e) {
        $_SESSION['toast'] = [
            'message' => 'Erreur: ' . $e->getMessage(),
            'type' => 'error'
        ];
    }
    header('Location: gestion_personne2.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Personnes - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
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
        
        /* Search Bar Styles */
       .search-container {
        margin-top: -50px;
        margin-bottom: 20px;
        display: flex;
        justify-content: flex-end;
    }
    
    .search-box {
        display: flex;
        align-items: center;
        background: white;
        border-radius: 30px;
        padding: 5px 15px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        width: auto;
        max-width: 400px;
        transition: all 0.3s ease;
    }
    
    .search-box:focus-within {
        box-shadow: 0 2px 10px rgba(0,0,0,0.2);
    }
    
    .search-select {
        border: none;
        background: transparent;
        padding: 8px 5px;
        outline: none;
        border-right: 1px solid #eee;
        margin-right: 10px;
        cursor: pointer;
    }
    
    .search-input {
        flex: 1;
        border: none;
        padding: 8px;
        outline: none;
        min-width: 150px;
    }
    
    .search-btn {
        background: var(--accent);
        color: white;
        border: none;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .search-btn:hover {
        background: #d1322a;
        transform: scale(1.05);
    }
        
        .search-icon {
            background: var(--accent);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
        }
        
        /* Table Styles */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            background-color: var(--white);
            box-shadow: var(--shadow);
            border-radius: 8px;
            overflow: hidden;
        }
        
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--light-gray);
        }
        
        th {
            background-color: var(--primary);
            color: var(--white);
            font-weight: 600;
        }
        
        tr:hover {
            background-color: rgba(254, 59, 50, 0.05);
        }

        .action-btn {
            background: none;
            border: none;
            cursor: pointer;
            color: var(--accent);
            margin: 0 5px;
            font-size: 1rem;
        }
        
        /* Full Name Styles */
        .full-name {
            display: flex;
            flex-direction: column;
        }
        
        .full-name span:first-child {
            font-weight: bold;
        }
        
        .full-name span:last-child {
            font-size: 0.9em;
            color: #555;
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 5px;
            margin-top: 20px;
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
            max-width: 800px;
            box-shadow: var(--shadow);
            animation: modalFadeIn 0.3s;
            max-height: 90vh;
            overflow-y: auto;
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
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .form-group > div {
            flex: 1;
            min-width: 200px;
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
            table thead {
                display: none;
            }
            
            table tr {
                display: block;
                margin-bottom: 15px;
                border: 1px solid var(--light-gray);
                border-radius: 5px;
            }
            
            table td {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 10px;
                text-align: right;
                border-bottom: 1px solid var(--light-gray);
            }
            
            table td::before {
                content: attr(data-label);
                font-weight: bold;
                margin-right: 15px;
                text-align: left;
            }
            
            .action-buttons {
                display: flex;
                justify-content: flex-end;
            }
            
            .search-input {
                flex-direction: column;
            }
            
            .search-input input {
                width: 100%;
            }
             .search-container {
            justify-content: center;
             margin-top: 0px;
        }
        
        .search-box {
            width: 100%;
            max-width: 100%;
        }
    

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
                <a href="gestion_personne2.php" class="nav-item active">
                    <i class="fas fa-users"></i>
                    <span>Personnes</span>
                </a>
                <a href="../payer/gestion_payer.php" class="nav-item">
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
                    <h1>Gestion des Personnes</h1>
                </div>
                <div class="user-info">
                    <img src="../icone/user.png" alt="User">
                    <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                </div>
            </div>
            
            <!-- Bouton Ajouter -->
            <button onclick="openModal('add-modal')" class="add-btn">
                <i class="fas fa-plus"></i> Ajouter une Personne
            </button>
            
            <!-- Barre de recherche -->
            <div class="search-container">
    <div class="search-box">
        <select name="search_type" id="search_type" class="search-select">
            <option value="nom">Nom</option>
            <option value="im">IM</option>
        </select>
        <input type="text" id="search_query" class="search-input" placeholder="Rechercher..." 
               oninput="handleRealTimeSearch()">
        <button class="search-btn" onclick="searchPersons(1)">
            <i class="fas fa-search"></i>
        </button>
    </div>
    </div>
            
            <!-- Tableau des personnes -->
            <table>
                <thead>
                    <tr>
                        <th>IM</th>
                        <th>Personne</th>
                        <th>Date Naiss.</th>
                        <th>Contact</th>
                        <th>Statut</th>
                        <th>Situation</th>
                        <th>Conjoint</th>
                        <th>Tarif</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="personnes-body">
                    <?php foreach ($personnes as $personne): ?>
                    <tr>
                        <td data-label="IM"><?= htmlspecialchars($personne['IM']) ?></td>
                        <td data-label="Personne">
                            <div class="full-name">
                                <span><?= htmlspecialchars($personne['Nom']) ?></span>
                                <span><?= htmlspecialchars($personne['Prenoms'] ?? '') ?></span>
                            </div>
                        </td>
                        <td data-label="Date Naiss."><?= htmlspecialchars($personne['datenais']) ?></td>
                        <td data-label="Contact"><?= htmlspecialchars($personne['Contact']) ?></td>
                        <td data-label="Statut"><?= $personne['statut'] ? 'Vivant' : 'Décédé' ?></td>
                        <td data-label="Situation"><?= htmlspecialchars($personne['situation']) ?></td>
                        <td data-label="Conjoint">
                            <?php if ($personne['NomConjoint'] || $personne['PrenomConjoint']): ?>
                            <div class="full-name">
                                <span><?= htmlspecialchars($personne['NomConjoint']) ?></span>
                                <span><?= htmlspecialchars($personne['PrenomConjoint']) ?></span>
                            </div>
                            <?php else: ?>
                            -
                            <?php endif; ?>
                        </td>
                        <td data-label="Tarif"><?= htmlspecialchars($personne['num_tarif']) ?></td>
                        <td data-label="Actions" class="action-buttons">
                            <button onclick="openEditModal(
                                '<?= $personne['IM'] ?>',
                                '<?= htmlspecialchars($personne['Nom'], ENT_QUOTES) ?>',
                                '<?= htmlspecialchars($personne['Prenoms'], ENT_QUOTES) ?>',
                                '<?= htmlspecialchars($personne['datenais']) ?>',
                                '<?= htmlspecialchars($personne['Contact']) ?>',
                                '<?= $personne['statut'] ?>',
                                '<?= htmlspecialchars($personne['situation'], ENT_QUOTES) ?>',
                                '<?= htmlspecialchars($personne['NomConjoint'], ENT_QUOTES) ?>',
                                '<?= htmlspecialchars($personne['PrenomConjoint'], ENT_QUOTES) ?>',
                                '<?= htmlspecialchars($personne['num_tarif']) ?>'
                            )" class="action-btn" title="Modifier">
                                <i class="fas fa-edit"></i>
                            </button>
                            <a href="?supprimer=<?= $personne['IM'] ?>" onclick="return confirm('Confirmer la suppression ?')" class="action-btn" title="Supprimer">
                                <i class="fas fa-trash-alt"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <!-- Pagination -->
            <div class="pagination" id="pagination">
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
                <h2><i class="fas fa-user-plus"></i> Nouvelle Personne</h2>
                <button class="close-btn" onclick="closeModal('add-modal')">&times;</button>
            </div>
            <form method="post">
                <div class="form-group">
                    <div>
                        <label for="IM">IM :</label>
                        <input type="text" id="IM" name="IM" required>
                    </div>
                    <div>
                        <label for="Nom">Nom :</label>
                        <input type="text" id="Nom" name="Nom" required>
                    </div>
                    <div>
                        <label for="Prenoms">Prénoms :</label>
                        <input type="text" id="Prenoms" name="Prenoms">
                    </div>
                </div>
                
                <div class="form-group">
                    <div>
                        <label for="datenais">Date de Naissance :</label>
                        <input type="date" id="datenais" name="datenais" max="1965-12-31" required>
                        <small id="dateError" style="color: red; display: none; font-weight: bold;">Veuillez entrer une année inférieure ou égale à 1965.</small>
                    </div>
                    <div>
                        <label for="Contact">Contact :</label>
                        <input type="text" id="Contact" name="Contact" placeholder="03X XX XXX XX" required pattern="\d{3}\s?\d{2}\s?\d{3}\s?\d{2}" title="Le numéro de contact doit respecter le format 03X XX XXX XX.">
                    </div>
                </div>
                
                <div class="form-group">
                    <div>
                        <label for="statut">Statut :</label>
                        <select id="statut" name="statut" required>
                            <option value="1">Vivant</option>
                            <option value="0">Décédé</option>
                        </select>
                    </div>
                    <div>
                        <label for="situation">Situation :</label>
                        <select id="situation" name="situation" required>
                            <option value="Marie(e)">Marié(e)</option>
                            <option value="Divorce(e)">Divorcé(e)</option>
                            <option value="Veuf(ve)">Veuf(ve)</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <div>
                        <label for="NomConjoint">Nom du Conjoint :</label>
                        <input type="text" id="NomConjoint" name="NomConjoint">
                    </div>
                    <div>
                        <label for="PrenomConjoint">Prénom du Conjoint :</label>
                        <input type="text" id="PrenomConjoint" name="PrenomConjoint">
                    </div>
                </div>
                
                <div class="form-group">
                    <div>
                        <label for="num_tarif">Numéro de Tarif :</label>
                        <select id="num_tarif" name="num_tarif" required>
                            <option value="">Sélectionnez un numéro de tarif</option>
                            <?php foreach ($tarifs as $tarif): ?>
                                <option value="<?= $tarif ?>"><?= $tarif ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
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
                <h2><i class="fas fa-user-edit"></i> Modifier Personne</h2>
                <button class="close-btn" onclick="closeModal('edit-modal')">&times;</button>
            </div>
            <form method="post">
                <input type="hidden" id="edit_IM" name="IM">
                
                <div class="form-group">
                    <div>
                        <label for="edit_Nom">Nom :</label>
                        <input type="text" id="edit_Nom" name="Nom" required>
                    </div>
                    <div>
                        <label for="edit_Prenoms">Prénoms :</label>
                        <input type="text" id="edit_Prenoms" name="Prenoms" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <div>
                        <label for="edit_datenais">Date de Naissance :</label>
                        <input type="date" id="edit_datenais" name="datenais" max="1965-12-31" required>
                    </div>
                    <div>
                        <label for="edit_Contact">Contact :</label>
                        <input type="text" id="edit_Contact" name="Contact" placeholder="03X XX XXX XX" required pattern="\d{3}\s?\d{2}\s?\d{3}\s?\d{2}" title="Le numéro de contact doit respecter le format 03X XX XXX XX.">
                    </div>
                </div>
                
                <div class="form-group">
                    <div>
                        <label for="edit_statut">Statut :</label>
                        <select id="edit_statut" name="statut" required>
                            <option value="1">Vivant</option>
                            <option value="0">Décédé</option>
                        </select>
                    </div>
                    <div>
                        <label for="edit_situation">Situation :</label>
                        <select id="edit_situation" name="situation" required>
                            <option value="Marie(e)">Marié(e)</option>
                            <option value="Divorce(e)">Divorcé(e)</option>
                            <option value="Veuf(ve)">Veuf(ve)</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <div>
                        <label for="edit_NomConjoint">Nom du Conjoint :</label>
                        <input type="text" id="edit_NomConjoint" name="NomConjoint">
                    </div>
                    <div>
                        <label for="edit_PrenomConjoint">Prénom du Conjoint :</label>
                        <input type="text" id="edit_PrenomConjoint" name="PrenomConjoint">
                    </div>
                </div>
                
                <div class="form-group">
                    <div>
                        <label for="edit_num_tarif">Numéro de Tarif :</label>
                        <select id="edit_num_tarif" name="num_tarif" required>
                            <option value="">Sélectionnez un numéro de tarif</option>
                            <?php foreach ($tarifs as $tarif): ?>
                                <option value="<?= $tarif ?>"><?= $tarif ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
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
        
        function openEditModal(IM, Nom, Prenoms, datenais, Contact, statut, situation, NomConjoint, PrenomConjoint, num_tarif) {
            document.getElementById('edit_IM').value = IM;
            document.getElementById('edit_Nom').value = Nom;
            document.getElementById('edit_Prenoms').value = Prenoms;
            document.getElementById('edit_datenais').value = datenais;
            document.getElementById('edit_Contact').value = Contact;
            document.getElementById('edit_statut').value = statut;
            document.getElementById('edit_situation').value = situation;
            document.getElementById('edit_NomConjoint').value = NomConjoint;
            document.getElementById('edit_PrenomConjoint').value = PrenomConjoint;
            document.getElementById('edit_num_tarif').value = num_tarif;
            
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
        
        // Validation de la date de naissance
        document.getElementById('datenais').addEventListener('change', function() {
            const selectedDate = new Date(this.value);
            const maxDate = new Date('1965-12-31');
            const errorElement = document.getElementById('dateError');
            
            if (selectedDate > maxDate) {
                errorElement.style.display = 'block';
                this.setCustomValidity('Veuillez entrer une année inférieure ou égale à 1965.');
            } else {
                errorElement.style.display = 'none';
                this.setCustomValidity('');
            }
        });
        
        // Variable pour stocker le timeout et la dernière requête AJAX
        let searchTimeout;
        let lastSearchXHR;
        
        function searchPersons(page = 1) {
            const searchQuery = document.getElementById('search_query').value.trim();
            const searchType = document.getElementById('search_type').value;
            const tableBody = document.getElementById('personnes-body');
            const pagination = document.getElementById('pagination');
            
            // Annuler la requête précédente si elle existe
            if (lastSearchXHR) {
                lastSearchXHR.abort();
            }
            
            // Masquer la pagination normale pendant la recherche
            pagination.style.display = 'none';
            tableBody.innerHTML = '<tr><td colspan="9" style="text-align:center;">Chargement...</td></tr>';
            
            // Si la recherche est vide, revenir à l'affichage normal
            if (searchQuery === '') {
                window.location.href = 'gestion_personne2.php';
                return;
            }
            
            lastSearchXHR = new XMLHttpRequest();
            lastSearchXHR.open('GET', `recherche_personne_ajax.php?search_type=${searchType}&search_query=${encodeURIComponent(searchQuery)}&page=${page}`, true);
            
            lastSearchXHR.onload = function() {
                if (this.status === 200) {
                    try {
                        const response = JSON.parse(this.responseText);
                        const personnes = response.results;
                        const paginationInfo = response.pagination;
                        
                        if (personnes.length > 0) {
                            let html = '';
                            personnes.forEach(personne => {
                                html += `
                                <tr>
                                    <td data-label="IM">${personne.IM}</td>
                                    <td data-label="Personne">
                                        <div class="full-name">
                                            <span>${personne.Nom}</span>
                                            <span>${personne.Prenoms || ''}</span>
                                        </div>
                                    </td>
                                    <td data-label="Date Naiss.">${personne.datenais}</td>
                                    <td data-label="Contact">${personne.Contact}</td>
                                    <td data-label="Statut">${personne.statut ? 'Vivant' : 'Décédé'}</td>
                                    <td data-label="Situation">${personne.situation}</td>
                                    <td data-label="Conjoint">
                                        ${personne.NomConjoint || personne.PrenomConjoint ? `
                                        <div class="full-name">
                                            <span>${personne.NomConjoint || ''}</span>
                                            <span>${personne.PrenomConjoint || ''}</span>
                                        </div>
                                        ` : '-'}
                                    </td>
                                    <td data-label="Tarif">${personne.num_tarif}</td>
                                    <td data-label="Actions" class="action-buttons">
                                        <button onclick="openEditModal(
                                            '${personne.IM}',
                                            '${personne.Nom.replace(/'/g, "\\'")}',
                                            '${personne.Prenoms ? personne.Prenoms.replace(/'/g, "\\'") : ''}',
                                            '${personne.datenais}',
                                            '${personne.Contact}',
                                            '${personne.statut}',
                                            '${personne.situation}',
                                            '${personne.NomConjoint ? personne.NomConjoint.replace(/'/g, "\\'") : ''}',
                                            '${personne.PrenomConjoint ? personne.PrenomConjoint.replace(/'/g, "\\'") : ''}',
                                            '${personne.num_tarif}'
                                        )" class="action-btn" title="Modifier">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="?supprimer=${personne.IM}" onclick="return confirm('Confirmer la suppression ?')" class="action-btn" title="Supprimer">
                                            <i class="fas fa-trash-alt"></i>
                                        </a>
                                    </td>
                                </tr>
                                `;
                            });
                            tableBody.innerHTML = html;
                            
                            // Afficher la pagination pour les résultats de recherche
                            if (paginationInfo.totalPages > 1) {
                                let paginationHtml = '';
                                for (let i = 1; i <= paginationInfo.totalPages; i++) {
                                    paginationHtml += `<a href="#" onclick="searchPersons(${i}); return false;" class="${i === paginationInfo.currentPage ? 'active' : ''}">${i}</a>`;
                                }
                                pagination.innerHTML = paginationHtml;
                                pagination.style.display = 'block';
                            }
                        } else {
                            tableBody.innerHTML = '<tr><td colspan="9" style="text-align:center;">Aucun résultat trouvé</td></tr>';
                        }
                    } catch (e) {
                        console.error('Erreur lors du traitement de la réponse:', e);
                        tableBody.innerHTML = '<tr><td colspan="9" style="text-align:center;">Erreur lors du chargement des données</td></tr>';
                    }
                } else if (this.status !== 0) { // 0 signifie requête annulée
                    tableBody.innerHTML = '<tr><td colspan="9" style="text-align:center;">Erreur lors du chargement des données</td></tr>';
                }
            };
            
            lastSearchXHR.onerror = function() {
                if (this.status !== 0) { // 0 signifie requête annulée
                    tableBody.innerHTML = '<tr><td colspan="9" style="text-align:center;">Erreur de connexion</td></tr>';
                }
            };
            
            lastSearchXHR.send();
        }
        
        // Fonction pour gérer la recherche en temps réel avec délai
        function handleRealTimeSearch() {
            // Annuler le timeout précédent s'il existe
            clearTimeout(searchTimeout);
            
            // Annuler la requête en cours si elle existe
            if (lastSearchXHR) {
                lastSearchXHR.abort();
            }
            
            // Démarrer un nouveau timeout (500ms après la dernière frappe)
            searchTimeout = setTimeout(() => {
                searchPersons(1);
            }, 500);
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
