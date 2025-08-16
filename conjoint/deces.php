<?php 
include '../config.php';

// Vérification de l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $IM = $_POST['IM'];

    // Validation côté serveur : Vérifier si l'IM existe dans la table PERSONNE
    $sql_check_personne = "SELECT COUNT(*) FROM PERSONNE WHERE IM = :IM";
    $stmt_check_personne = $conn->prepare($sql_check_personne);
    $stmt_check_personne->execute([':IM' => $IM]);
    $personne_exists = $stmt_check_personne->fetchColumn();

    if ($personne_exists > 0) {
        // Vérifier si la personne est déjà décédée
        $sql_check_statut = "SELECT statut FROM PERSONNE WHERE IM = :IM";
        $stmt_check_statut = $conn->prepare($sql_check_statut);
        $stmt_check_statut->execute([':IM' => $IM]);
        $statut = $stmt_check_statut->fetchColumn();

        if ($statut == 1) { // 1 = Vivant, 0 = Décédé
            // Récupérer le montant de la pension
            $sql = "SELECT montant FROM TARIF WHERE num_tarif = (SELECT num_tarif FROM PERSONNE WHERE IM = :IM)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([':IM' => $IM]);
            $montant_pension = $stmt->fetchColumn();

            // Calculer 40% du montant
            $montant_conjoint = $montant_pension * 0.4;

            // Récupérer les informations du conjoint
            $sql = "SELECT NomConjoint, PrenomConjoint FROM PERSONNE WHERE IM = :IM";
            $stmt = $conn->prepare($sql);
            $stmt->execute([':IM' => $IM]);
            $conjoint = $stmt->fetch(PDO::FETCH_ASSOC);

            // Ajouter le conjoint à la table CONJOINT
            $sql = "INSERT INTO CONJOINT (numPension, NomConjoint, PrenomConjoint, montant)
                    VALUES (:numPension, :NomConjoint, :PrenomConjoint, :montant)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':numPension' => $IM,
                ':NomConjoint' => $conjoint['NomConjoint'],
                ':PrenomConjoint' => $conjoint['PrenomConjoint'],
                ':montant' => $montant_conjoint
            ]);

            // Mettre à jour le statut de la personne à "décédé"
            $sql = "UPDATE PERSONNE SET statut = 0 WHERE IM = :IM";
            $stmt = $conn->prepare($sql);
            $stmt->execute([':IM' => $IM]);
             $_SESSION['toast'] = [
    'message' => 'Décès géré avec succès. Le conjoint recevra 40% de la pension.',
    'type' => 'success'
];
          
            header('Location: deces.php');
            exit();
        } else {
             $_SESSION['toast'] = [
    'message' => 'Erreur : Cette personne est déjà marquée comme décédée.',
    'type' => 'error'
];
           
            header('Location: deces.php');
            exit();
        }
    } else {
          $_SESSION['toast'] = [
    'message' => 'Erreur : L\'identifiant (IM) n\'existe pas dans la table PERSONNE.',
    'type' => 'error'
];
        
        header('Location: deces.php');
        exit();
    }
}

// Récupérer tous les IM de la table PERSONNE
$sql = "SELECT IM, Nom, Prenoms FROM PERSONNE";
$stmt = $conn->query($sql);
$personnes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gérer un Décès - <?php echo APP_NAME; ?></title>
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
/* fin toast */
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
            padding: 30px;
            border-radius: 8px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--primary);
            font-weight: 500;
        }
        
        .form-group select, 
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--light-gray);
            border-radius: 5px;
            font-size: 1rem;
        }
        
        .form-group select:focus, 
        .form-group input:focus {
            border-color: var(--primary);
            outline: none;
        }
        
        .btn {
            background-color: var(--accent);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            font-size: 1rem;
            display: inline-block;
            margin-top: 10px;
        }
        
        .btn:hover {
            opacity: 0.9;
        }
        
        /* Info Container */
        .info-container {
            background-color: var(--white);
            padding: 30px;
            border-radius: 8px;
            box-shadow: var(--shadow);
            margin-top: 30px;
            max-width: 800px;
            margin: 30px auto 0;
        }
        
        .info-container h2 {
            color: var(--primary);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--light-gray);
        }
        
        /* Messages */
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        
        .alert-success {
            background-color: #d4edda;
            color: #155724;
        }
        
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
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
            .form-container,
            .info-container {
                padding: 20px;
            }
            
            .header h1 {
                font-size: 1.5rem;
            }
        }
        
        @media (max-width: 576px) {
            .header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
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
                <a href="deces.php" class="nav-item active">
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
                    <h1>Gérer un Décès</h1>
                </div>
                <div class="user-info">
                    <img src="../icone/user.png" alt="User">
                    <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                </div>
            </div>
            
            <!-- Messages d'alerte -->
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success">
                    <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-error">
                    <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
                </div>
            <?php endif; ?>
            
            <div class="form-container">
                <form method="post" onsubmit="return validerFormulaire()">
                    <div class="form-group">
                        <label for="IM">IM de la personne décédée :</label>
                        <select id="IM" name="IM" required onchange="afficherInformations()">
                            <option value="">Sélectionnez un IM</option>
                            <?php foreach ($personnes as $personne): ?>
                                <option value="<?= htmlspecialchars($personne['IM']) ?>">
                                    <?= htmlspecialchars($personne['IM']) ?> - <?= htmlspecialchars($personne['Nom']) ?> <?= htmlspecialchars($personne['Prenoms']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn">
                        <i class="fas fa-check"></i> Valider le décès
                    </button>
                </form>
            </div>
            
            <!-- Container pour afficher les informations -->
            <div id="infos-container" class="info-container" style="display: none;">
                <div id="infos-content"></div>
            </div>
        </main>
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
        
        // Fonction pour valider le formulaire avant soumission
        function validerFormulaire() {
            const IM = document.getElementById('IM').value;

            if (!IM || IM.trim() === '') {
                alert('Veuillez sélectionner un identifiant (IM) valide.');
                return false;
            }

            return confirm("Êtes-vous sûr de vouloir enregistrer ce décès ? Cette action est irréversible.");
        }

        // Fonction pour afficher les informations de la personne et de son conjoint
       function afficherInformations() {
    const IM = document.getElementById('IM').value;
    const infoContainer = document.getElementById('infos-container');
    const infoContent = document.getElementById('infos-content');

    if (IM) {
        fetch(`get_infos.php?IM=${IM}`)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    infoContent.innerHTML = `<p style="color: var(--accent);">${data.error}</p>`;
                    infoContainer.style.display = 'block';
                    return;
                }

                const montantPension = data.montant_pension;
                const montantConjoint = montantPension * 0.4;

                infoContent.innerHTML = `
                    <h2>Informations de la personne</h2>
                    <div class="form-group">
                        <label>Nom et Prénom :</label>
                        <input type="text" value="${data.nom || ''} ${data.prenom || ''}" readonly>
                    </div>
                    <div class="form-group">
                        <label>Montant de la pension :</label>
                        <input type="text" value="${data.montant_pension_formatted || '0'} Ar" readonly>
                    </div>
                    <h2>Informations du conjoint</h2>
                    <div class="form-group">
                        <label>Nom et Prénom du conjoint :</label>
                        <input type="text" value="${data.nom_conjoint || ''} ${data.prenom_conjoint || ''}" readonly>
                    </div>
                    <div class="form-group">
                        <label>Montant de la pension du conjoint (40%) :</label>
                        <input type="text" value="${montantConjoint.toFixed(0).replace(/\B(?=(\d{3})+(?!\d))/g, " ")} Ar" readonly>
                    </div>
                `;
                infoContainer.style.display = 'block';
            })
            .catch(error => {
                infoContent.innerHTML = `<p style="color: var(--accent);">Erreur: ${error.message}</p>`;
                infoContainer.style.display = 'block';
            });
    } else {
        infoContainer.style.display = 'none';
    }
}
        
        // Afficher les informations dès le chargement de la page si un IM est déjà sélectionné
        document.addEventListener('DOMContentLoaded', function () {
            const IM = document.getElementById('IM').value;
            if (IM) {
                afficherInformations();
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
          // scrippor les message 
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