<?php 
include '../config.php';

// Vérification de l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des Pensions Payées - <?php echo APP_NAME; ?></title>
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
        
        /* Mobile menu button - CACHÉ PAR DÉFAUT */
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
        
        /* Form Styles */
        .form-container {
            background-color: var(--white);
            padding: 20px;
            border-radius: 8px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
            max-width: 800px;
            margin: 0 auto 30px;
        }
        
        .form-group {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .date-group {
            flex: 1;
            min-width: 200px;
        }
        
        .date-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--primary);
            font-weight: 500;
        }
        
        .date-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--light-gray);
            border-radius: 5px;
            font-size: 1rem;
        }
        
        .date-group input:focus {
            border-color: var(--primary);
            outline: none;
        }
        
        .btn {
            background-color: var(--accent);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            font-size: 1rem;
            display: block;
            margin: 0 auto;
        }
        
        .btn:hover {
            opacity: 0.9;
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
        
        /* Pagination Styles */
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
        
        /* Message Styles */
        .message {
            padding: 15px;
            background-color: #f8d7da;
            color: #721c24;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        /* Back Button */
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--primary);
            text-decoration: none;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .back-btn:hover {
            color: var(--accent);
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
            table {
                display: block;
                overflow-x: auto;
            }
            
            th, td {
                padding: 10px 8px;
                font-size: 0.9rem;
            }
            
            .form-group {
                flex-direction: column;
                gap: 15px;
            }
            
            .date-group {
                min-width: 100%;
            }
        }
        
        @media (max-width: 576px) {
            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .header h1 {
                font-size: 1.5rem;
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
                <a href="../payer/gestion_payer.php" class="nav-item active">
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
                    <h1>Pensions Payées entre deux dates</h1>
                </div>
                <div class="user-info">
                    <img src="../icone/user.png" alt="User">
                    <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                </div>
            </div>
            
            <a href="gestion_payer.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> Retour à la gestion des paiements
            </a>
            
            <div class="form-container">
                <form method="get">
                    <div class="form-group">
                        <div class="date-group">
                            <label for="date_debut">Date de Début :</label>
                            <input type="date" id="date_debut" name="date_debut" required>
                        </div>
                        <div class="date-group">
                            <label for="date_fin">Date de Fin :</label>
                            <input type="date" id="date_fin" name="date_fin" required>
                        </div>
                    </div>
                    <button type="submit" class="btn">
                        <i class="fas fa-search"></i> Rechercher
                    </button>
                </form>
            </div>
            
            <?php
            if (isset($_GET['date_debut']) && isset($_GET['date_fin'])) {
                $date_debut = $_GET['date_debut'];
                $date_fin = $_GET['date_fin'];
                
                // Nombre d'éléments par page
                $elementsParPage = 5;
                
                // Récupérer le numéro de la page actuelle (par défaut, page 1)
                $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
                $offset = ($page - 1) * $elementsParPage;
                
                // Récupérer le nombre total de paiements
                $sqlCount = "SELECT COUNT(*) 
                            FROM PAYER
                            JOIN PERSONNE ON PAYER.IM = PERSONNE.IM
                            JOIN TARIF ON PAYER.num_tarif = TARIF.num_tarif
                            WHERE PAYER.date BETWEEN :date_debut AND :date_fin";
                $stmtCount = $conn->prepare($sqlCount);
                $stmtCount->execute([':date_debut' => $date_debut, ':date_fin' => $date_fin]);
                $totalElements = $stmtCount->fetchColumn();
                
                // Calculer le nombre total de pages
                $totalPages = ceil($totalElements / $elementsParPage);
                
                // Récupérer les paiements pour la page actuelle
                $sql = "SELECT PAYER.IM, PERSONNE.Nom, PERSONNE.Prenoms, PAYER.date, TARIF.montant 
                        FROM PAYER
                        JOIN PERSONNE ON PAYER.IM = PERSONNE.IM
                        JOIN TARIF ON PAYER.num_tarif = TARIF.num_tarif
                        WHERE PAYER.date BETWEEN :date_debut AND :date_fin
                        LIMIT :limit OFFSET :offset";
                $stmt = $conn->prepare($sql);
                $stmt->bindValue(':date_debut', $date_debut, PDO::PARAM_STR);
                $stmt->bindValue(':date_fin', $date_fin, PDO::PARAM_STR);
                $stmt->bindValue(':limit', $elementsParPage, PDO::PARAM_INT);
                $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
                $stmt->execute();
                $paiements = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                if (count($paiements) > 0) {
                    echo "<table>
                            <thead>
                                <tr>
                                    <th>IM</th>
                                    <th>Nom</th>
                                    <th>Prénoms</th>
                                    <th>Date</th>
                                    <th>Montant</th>
                                </tr>
                            </thead>
                            <tbody>";
                    
                    foreach ($paiements as $paiement) {
                        echo "<tr>
                                <td>".htmlspecialchars($paiement['IM'])."</td>
                                <td>".htmlspecialchars($paiement['Nom'])."</td>
                                <td>".htmlspecialchars($paiement['Prenoms'])."</td>
                                <td>".htmlspecialchars($paiement['date'])."</td>
                                <td>".htmlspecialchars($paiement['montant'])." Ar</td>
                              </tr>";
                    }
                    
                    echo "</tbody></table>";
                    
                    // Afficher la pagination
                    if ($totalPages > 1) {
                        echo "<div class='pagination'>";
                        for ($i = 1; $i <= $totalPages; $i++) {
                            $active = $i === $page ? 'active' : '';
                            echo "<a href='?date_debut=".htmlspecialchars($date_debut)."&date_fin=".htmlspecialchars($date_fin)."&page=$i' class='$active'>$i</a>";
                        }
                        echo "</div>";
                    }
                } else {
                    echo "<div class='message'>Aucun paiement trouvé entre ces dates.</div>";
                }
            }
            ?>
        </main>
    </div>
    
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
        
        // Ajustement responsive
        window.addEventListener('resize', () => {
            if (window.innerWidth > 992) {
                sidebar.classList.remove('active');
            }
        });
        
        function confirmLogout() {
            return confirm("Voulez-vous vraiment vous déconnecter ?");
        }
    </script>
</body>
</html>