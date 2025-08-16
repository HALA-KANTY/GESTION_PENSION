<?php
require_once 'config.php';

// Vérification de l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

// Fonctions de récupération de données
function getTotalPensionnaires($conn) {
    $stmt = $conn->query("SELECT COUNT(*) AS total FROM personne");
    return $stmt->fetch()['total'];
}

function getPensionnairesVivants($conn) {
    $stmt = $conn->query("SELECT COUNT(*) AS vivants FROM personne WHERE statut = 1");
    return $stmt->fetch()['vivants'];
}

function getPensionnairesDecedes($conn) {
    $stmt = $conn->query("SELECT COUNT(*) AS decedes FROM personne WHERE statut = 0");
    return $stmt->fetch()['decedes'];
}

function getMontantTotalMois($conn) {
    $stmt = $conn->query("SELECT SUM(montant_payer) AS total_mois FROM payer WHERE MONTH(date) = MONTH(CURRENT_DATE())");
    $result = $stmt->fetch()['total_mois'];
    return $result ? $result : 0;
}

function getConjointsPensionnaires($conn) {
    $stmt = $conn->query("SELECT COUNT(*) AS conjoints FROM conjoint");
    return $stmt->fetch()['conjoints'];
}

function getDerniersPaiements($conn) {
    $stmt = $conn->query("SELECT p.IM, p.Nom, py.montant_payer, py.date FROM payer py JOIN personne p ON py.IM = p.IM ORDER BY py.date DESC LIMIT 5");
    return $stmt->fetchAll();
}

$data = [
    'total_pensionnaires' => getTotalPensionnaires($conn),
    'pensionnaires_vivants' => getPensionnairesVivants($conn),
    'pensionnaires_decedes' => getPensionnairesDecedes($conn),
    'montant_total_mois' => getMontantTotalMois($conn),
    'conjoints_pensionnaires' => getConjointsPensionnaires($conn),
    'derniers_paiements' => getDerniersPaiements($conn),
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo APP_NAME; ?></title>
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
        
        .sidebar-header h2 {
            font-size: 1.2rem;
            margin: 0;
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
        .menu-toggle i{
            pointer-events: none;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background-color: var(--white);
            border-radius: 8px;
            padding: 20px;
            box-shadow: var(--shadow);
            transition: transform 0.3s;
            border-left: 4px solid var(--accent);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card i {
            font-size: 2rem;
            color: var(--accent);
            margin-bottom: 15px;
        }
        
        .stat-card h2 {
            font-size: 1rem;
            color: var(--dark-gray);
            margin-bottom: 10px;
            font-weight: 600;
        }
        
        .stat-card p {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
        }
        
        /* Recent Payments Table */
        .recent-payments {
            background-color: var(--white);
            border-radius: 8px;
            padding: 20px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }
        
        .recent-payments h2 {
            color: var(--primary);
            margin-bottom: 20px;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        table {
            width: 100%;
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
            font-weight: 600;
        }
        
        tr:hover {
            background-color: rgba(254, 59, 50, 0.05);
        }
        
        /* Responsive Styles */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                width: 280px;
            }
            
            .sidebar.active {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                width: 100%;
            }
            
            .menu-toggle {
                display: block;
            }
            
            .header h1 {
                font-size: 1.5rem;
            }
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
            
            table {
                display: block;
                overflow-x: auto;
            }
        }
        
        @media (max-width: 576px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .user-info {
                margin-top: 0;
            }
            
            .menu-toggle {
                margin-right: 0;
                margin-bottom: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <img src="icone/logo.png" alt="Logo">
                <!-- <h2><?php echo APP_NAME; ?></h2> -->
            </div>
            
            <nav class="nav-menu">
                <a href="#" class="nav-item active">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Tableau de bord</span>
                </a>
                <a href="tarif/gestion_tarif2.php" class="nav-item">
                    <i class="fas fa-money-bill-wave"></i>
                    <span>Tarifs</span>
                </a>
                <a href="personne/gestion_personne2.php" class="nav-item">
                    <i class="fas fa-users"></i>
                    <span>Personnes</span>
                </a>
                <a href="payer/gestion_payer.php" class="nav-item">
                    <i class="fas fa-credit-card"></i>
                    <span>Paiements</span>
                </a>
                <a href="conjoint/deces.php" class="nav-item">
                    <i class="fas fa-cross"></i>
                    <span>Gérer un Décès</span>
                </a>
                <a href="statistiques/liste_statut.php" class="nav-item">
                    <i class="fas fa-list"></i>
                    <span>Liste par Statut</span>
                </a>
                <a href="statistiques/histogramme.php" class="nav-item">
                    <i class="fas fa-chart-bar"></i>
                    <span>Histogramme</span>
                </a>
                
                <a href="logout.php" class="nav-item logout-btn" onclick="return confirmLogout()">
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
                    <h1>Tableau de Bord</h1>
                </div>
                <div class="user-info">
                    <img src="icone/user.png" alt="User">
                    <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                </div>
            </div>
            
            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-users"></i>
                    <h2>Total Pensionnaires</h2>
                    <p><?php echo $data['total_pensionnaires']; ?></p>
                </div>
                
                <div class="stat-card">
                    <i class="fas fa-heart"></i>
                    <h2>Pensionnaires Vivants</h2>
                    <p><?php echo $data['pensionnaires_vivants']; ?></p>
                </div>
                
                <div class="stat-card">
                    <i class="fas fa-cross"></i>
                    <h2>Pensionnaires Décédés</h2>
                    <p><?php echo $data['pensionnaires_decedes']; ?></p>
                </div>
                
                <div class="stat-card">
                    <i class="fas fa-money-bill-wave"></i>
                    <h2>Montant Payé Ce Mois</h2>
                    <p><?php echo number_format($data['montant_total_mois'], 0, ',', ' '); ?> Ar</p>
                </div>
                
                <div class="stat-card">
                    <i class="fas fa-hand-holding-heart"></i>
                    <h2>Conjoints Pensionnaires</h2>
                    <p><?php echo $data['conjoints_pensionnaires']; ?></p>
                </div>
            </div>
            
            <!-- Recent Payments -->
            <div class="recent-payments">
                <h2><i class="fas fa-history"></i> Derniers Paiements</h2>
                <table>
                    <thead>
                        <tr>
                            <th>IM</th>
                            <th>Nom</th>
                            <th>Date</th>
                            <th>Montant</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($data['derniers_paiements'] as $paiement): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($paiement['IM']); ?></td>
                                <td><?php echo htmlspecialchars($paiement['Nom']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($paiement['date'])); ?></td>
                                <td><?php echo number_format($paiement['montant_payer'], 0, ',', ' '); ?> Ar</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    
    <script>
        // Toggle mobile menu
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');
        
        menuToggle.addEventListener('click', () => {
            sidebar.classList.toggle('active');
        });
        
        // Close menu when clicking outside on mobile
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 992) {
                if (!sidebar.contains(e.target) && e.target !== menuToggle) {
                    sidebar.classList.remove('active');
                }
            }
        });
        
        function confirmLogout() {
            return confirm("Voulez-vous vraiment vous déconnecter ?");
        }
        
        // Adjust sidebar height on resize
        window.addEventListener('resize', () => {
            if (window.innerWidth > 992) {
                sidebar.classList.remove('active');
            }
        });
    </script>
</body>
</html>