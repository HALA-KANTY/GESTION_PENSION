<?php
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

// Récupérer le nombre total de tarifs
$totalTarifs = $conn->query("SELECT COUNT(*) FROM TARIF")->fetchColumn();
$totalPages = ceil($totalTarifs / $elementsParPage);

// Récupérer les tarifs pour la page actuelle
$tarifs = $conn->query("SELECT * FROM TARIF LIMIT $elementsParPage OFFSET $offset")->fetchAll(PDO::FETCH_ASSOC);

// Traitement des opérations CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['ajouter'])) {
        $num_tarif = $_POST['num_tarif'];
        $diplome = $_POST['diplome'];
        $categorie = $_POST['categorie'];
        $montant = $_POST['montant'];

        try {
            $sql = "INSERT INTO TARIF (num_tarif, diplome, categorie, montant) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$num_tarif, $diplome, $categorie, $montant]);
            $_SESSION['toast'] = [
                'message' => 'Tarif ajouté avec succès !',
                'type' => 'success'
            ];
            header('Location: gestion_tarif2.php');
            exit();
        } catch (PDOException $e) {
            $_SESSION['toast'] = [
                'message' => 'Erreur: ' . $e->getMessage(),
                'type' => 'error'
            ];
            header('Location: gestion_tarif2.php');
            exit();
        }
    } elseif (isset($_POST['modifier'])) {
        $num_tarif = $_POST['num_tarif'];
        $diplome = $_POST['diplome'];
        $categorie = $_POST['categorie'];
        $montant = $_POST['montant'];

        try {
            $sql = "UPDATE TARIF SET diplome=?, categorie=?, montant=? WHERE num_tarif=?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$diplome, $categorie, $montant, $num_tarif]);
            $_SESSION['toast'] = [
                'message' => 'Tarif modifié avec succès !',
                'type' => 'success'
            ];
            header('Location: gestion_tarif2.php');
            exit();
        } catch (PDOException $e) {
            $_SESSION['toast'] = [
                'message' => 'Erreur: ' . $e->getMessage(),
                'type' => 'error'
            ];
            header('Location: gestion_tarif2.php');
            exit();
        }
    }
}

if (isset($_GET['supprimer'])) {
    $num_tarif = $_GET['supprimer'];
    
    try {
        $sql = "DELETE FROM TARIF WHERE num_tarif=?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$num_tarif]);
        $_SESSION['toast'] = [
            'message' => 'Tarif supprimé avec succès !',
            'type' => 'success'
        ];
    } catch (PDOException $e) {
        $_SESSION['toast'] = [
            'message' => 'Erreur: ' . $e->getMessage(),
            'type' => 'error'
        ];
    }
    header('Location: gestion_tarif2.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Tarifs - <?php echo APP_NAME; ?></title>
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
        
        /* Table Styles */
        .table-responsive {
            overflow-x: auto;
            border-radius: 8px;
            box-shadow: var(--shadow);
            background: white;
            margin-bottom: 20px;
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
            max-width: 500px;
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
        
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--light-gray);
            border-radius: 5px;
            font-size: 1rem;
        }
        
        .form-group input:focus {
            border-color: var(--primary);
            outline: none;
        }
        
        .form-group label {
            position: absolute;
            top: 12px;
            left: 12px;
            color: #777;
            transition: all 0.3s;
            pointer-events: none;
            background: var(--white);
            padding: 0 5px;
        }
        
        .form-group input:focus + label,
        .form-group input:not(:placeholder-shown) + label {
            top: -10px;
            left: 10px;
            font-size: 0.8rem;
            color: var(--primary);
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
            .table-responsive {
                border: 1px solid var(--light-gray);
            }
            
            table {
                min-width: 100%;               
            }
            tr {
                display: block;
                margin-bottom: 25px;
                border: 1px solid var(--light-gray);
                border-radius: 5px;
            }
            
           td {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 10px;
                text-align: center;
                border-bottom: 1px solid var(--light-gray);
            }
            
           td::before {
                content: attr(data-label);
                font-weight: bold;
                margin-right: 15px;
                text-align: center;
            }
            
           .action-buttons {
                display: flex;
                justify-content: flex-end;
            }
            
            .action-buttons::before {
                content: "";
                font-weight: bold;
                color: var(--primary);
                margin-right: auto;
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
                <a href="gestion_tarif2.php" class="nav-item active">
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
                    <h1>Gestion des Tarifs</h1>
                </div>
                <div class="user-info">
                    <img src="../icone/user.png" alt="User">
                    <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                </div>
            </div>
            
            <button onclick="openModal('add-modal')" class="add-btn">
                <i class="fas fa-plus"></i> Ajouter un Tarif
            </button>
            
            <!-- Tableau des tarifs -->
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Numéro</th>
                            <th>Diplôme</th>
                            <th>Catégorie</th>
                            <th>Montant</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tarifs as $tarif): ?>
                        <tr>
                            <td data-label="Numéro"><?= htmlspecialchars($tarif['num_tarif']) ?></td>
                            <td data-label="Diplôme"><?= htmlspecialchars($tarif['diplome']) ?></td>
                            <td data-label="Catégorie"><?= htmlspecialchars($tarif['categorie']) ?></td>
                            <td data-label="Montant"><?= number_format(htmlspecialchars($tarif['montant']), 0, ',', ' ') ?> AR</td>
                            <td data-label="Actions">
                                <div class="action-buttons">
                                    <button onclick="openEditModal(
                                        '<?= $tarif['num_tarif'] ?>',
                                        '<?= htmlspecialchars($tarif['diplome'], ENT_QUOTES) ?>',
                                        '<?= htmlspecialchars($tarif['categorie'], ENT_QUOTES) ?>',
                                        '<?= htmlspecialchars($tarif['montant']) ?>'
                                    )" class="action-btn" title="Modifier">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="?supprimer=<?= $tarif['num_tarif'] ?>" onclick="return confirm('Confirmer la suppression ?')" class="action-btn" title="Supprimer">
                                        <i class="fas fa-trash-alt"></i>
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
                <h2><i class="fas fa-plus-circle"></i> Nouveau Tarif</h2>
                <button class="close-btn" onclick="closeModal('add-modal')">&times;</button>
            </div>
            <form method="post">
                <div class="form-group">
                    <input type="text" id="num_tarif" name="num_tarif" placeholder=" " required>
                    <label for="num_tarif">Numéro de tarif</label>
                </div>
                <div class="form-group">
                    <input type="text" id="diplome" name="diplome" placeholder=" " required>
                    <label for="diplome">Diplôme</label>
                </div>
                <div class="form-group">
                    <input type="text" id="categorie" name="categorie" placeholder=" " required>
                    <label for="categorie">Catégorie</label>
                </div>
                <div class="form-group">
                    <input type="number" id="montant" name="montant" placeholder=" " required>
                    <label for="montant">Montant</label>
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
                <h2><i class="fas fa-edit"></i> Modifier Tarif</h2>
                <button class="close-btn" onclick="closeModal('edit-modal')">&times;</button>
            </div>
            <form method="post">
                <input type="hidden" id="edit_num_tarif" name="num_tarif">
                <div class="form-group">
                    <input type="text" id="edit_diplome" name="diplome" placeholder=" " required>
                    <label for="edit_diplome">Diplôme</label>
                </div>
                <div class="form-group">
                    <input type="text" id="edit_categorie" name="categorie" placeholder=" " required>
                    <label for="edit_categorie">Catégorie</label>
                </div>
                <div class="form-group">
                    <input type="number" id="edit_montant" name="montant" placeholder=" " required>
                    <label for="edit_montant">Montant</label>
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
        
        function openEditModal(numTarif, diplome, categorie, montant) {
            document.getElementById('edit_num_tarif').value = numTarif;
            document.getElementById('edit_diplome').value = diplome;
            document.getElementById('edit_categorie').value = categorie;
            document.getElementById('edit_montant').value = montant;
            
            // Mise à jour des labels pour les champs pré-remplis
            const editFormGroups = document.querySelectorAll('#edit-modal .form-group');
            editFormGroups.forEach(group => {
                const input = group.querySelector('input');
                if (input.value) {
                    const label = group.querySelector('label');
                    label.style.top = '-10px';
                    label.style.left = '10px';
                    label.style.fontSize = '0.8rem';
                    label.style.color = 'var(--primary)';
                }
            });
            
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