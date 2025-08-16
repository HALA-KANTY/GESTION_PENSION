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
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des Personnes par Statut - <?php echo APP_NAME; ?></title>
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
            text-align: center;
            width: 100%;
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
        
        /* Sections Styles */
        .sections-container {
            display: flex;
            gap: 20px;
            margin-top: 20px;
        }
        
        .section {
            flex: 1;
            background-color: var(--white);
            padding: 20px;
            border-radius: 8px;
            box-shadow: var(--shadow);
        }
        
        .section h2 {
            color: var(--primary);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--light-gray);
        }
        
        /* Table Styles */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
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
            margin: 20px 0;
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
        
        /* Total Styles */
        .total {
            font-weight: bold;
            color: var(--primary);
            text-align: center;
            margin-top: 10px;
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
            
            .sections-container {
                flex-direction: column;
            }
        }
        
        @media (max-width: 768px) {
            /* table {
                display: block;
                overflow-x: auto;
                width: 100%;
            } */
            
            th, td {
                padding: 10px 8px;
                font-size: 0.9rem;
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
                <a href="../payer/gestion_payer.php" class="nav-item">
                    <i class="fas fa-credit-card"></i>
                    <span>Paiements</span>
                </a>
                <a href="../conjoint/deces.php" class="nav-item">
                    <i class="fas fa-cross"></i>
                    <span>Gérer un Décès</span>
                </a>
                <a href="liste_statut.php" class="nav-item active">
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
                    <h1>Liste des Personnes par Statut</h1>
                </div>
                <div class="user-info">
                    <img src="../icone/user.png" alt="User">
                    <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                </div>
            </div>
            
            <div class="sections-container">
                <!-- Section Vivants -->
                <div class="section">
                    <h2><i class="fas fa-heart" style="color: green;"></i> Vivants</h2>
                    <?php
                    // Pagination pour les vivants
                    $page_vivants = isset($_GET['page_vivants']) ? (int)$_GET['page_vivants'] : 1;
                    $limit = 10; // Nombre d'éléments par page
                    $offset_vivants = ($page_vivants - 1) * $limit;

                    // Requête SQL pour les vivants avec pagination
                    $sql_vivants = "SELECT * FROM PERSONNE WHERE statut = 1 LIMIT $limit OFFSET $offset_vivants";
                    $stmt_vivants = $conn->query($sql_vivants);
                    $vivants = $stmt_vivants->fetchAll(PDO::FETCH_ASSOC);

                    // Compter le nombre total de vivants
                    $sql_total_vivants = "SELECT COUNT(*) AS total FROM PERSONNE WHERE statut = 1";
                    $total_vivants = $conn->query($sql_total_vivants)->fetch()['total'];

                    // Afficher le tableau des vivants
                    echo "<table>
                            <thead>
                                <tr>
                                    <th>IM</th>
                                    <th>Nom</th>
                                    <th>Prénoms</th>
                                </tr>
                            </thead>
                            <tbody>";
                    foreach ($vivants as $personne) {
                        echo "<tr>
                                <td>".htmlspecialchars($personne['IM'])."</td>
                                <td>".htmlspecialchars($personne['Nom'])."</td>
                                <td>".htmlspecialchars($personne['Prenoms'])."</td>
                              </tr>";
                    }
                    echo "</tbody></table>";

                    // Afficher la pagination pour les vivants
                    $total_pages_vivants = ceil($total_vivants / $limit);
                    echo "<div class='pagination'>";
                    for ($i = 1; $i <= $total_pages_vivants; $i++) {
                        $active = ($i == $page_vivants) ? 'active' : '';
                        $page_decedes = isset($_GET['page_decedes']) ? $_GET['page_decedes'] : 1;
                        echo "<a href='?page_vivants=$i&page_decedes=$page_decedes' class='$active'>$i</a>";
                    }
                    echo "</div>";

                    echo "<p class='total'>Total des vivants : ".htmlspecialchars($total_vivants)."</p>";
                    ?>
                </div>

                <!-- Section Décédés -->
                <div class="section">
                    <h2><i class="fas fa-cross" style="color: var(--accent);"></i> Décédés</h2>
                    <?php
                    // Pagination pour les décédés
                    $page_decedes = isset($_GET['page_decedes']) ? (int)$_GET['page_decedes'] : 1;
                    $offset_decedes = ($page_decedes - 1) * $limit;

                    // Requête SQL pour les décédés avec pagination
                    $sql_decedes = "SELECT * FROM PERSONNE WHERE statut = 0 LIMIT $limit OFFSET $offset_decedes";
                    $stmt_decedes = $conn->query($sql_decedes);
                    $decedes = $stmt_decedes->fetchAll(PDO::FETCH_ASSOC);

                    // Compter le nombre total de décédés
                    $sql_total_decedes = "SELECT COUNT(*) AS total FROM PERSONNE WHERE statut = 0";
                    $total_decedes = $conn->query($sql_total_decedes)->fetch()['total'];

                    // Afficher le tableau des décédés
                    echo "<table>
                            <thead>
                                <tr>
                                    <th>IM</th>
                                    <th>Nom</th>
                                    <th>Prénoms</th>
                                </tr>
                            </thead>
                            <tbody>";
                    foreach ($decedes as $personne) {
                        echo "<tr>
                                <td>".htmlspecialchars($personne['IM'])."</td>
                                <td>".htmlspecialchars($personne['Nom'])."</td>
                                <td>".htmlspecialchars($personne['Prenoms'])."</td>
                              </tr>";
                    }
                    echo "</tbody></table>";

                    // Afficher la pagination pour les décédés
                    $total_pages_decedes = ceil($total_decedes / $limit);
                    echo "<div class='pagination'>";
                    for ($i = 1; $i <= $total_pages_decedes; $i++) {
                        $active = ($i == $page_decedes) ? 'active' : '';
                        $page_vivants = isset($_GET['page_vivants']) ? $_GET['page_vivants'] : 1;
                        echo "<a href='?page_decedes=$i&page_vivants=$page_vivants' class='$active'>$i</a>";
                    }
                    echo "</div>";

                    echo "<p class='total'>Total des décédés : ".htmlspecialchars($total_decedes)."</p>";
                    ?>
                </div>
            </div>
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