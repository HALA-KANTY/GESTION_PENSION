<?php
require_once 'config.php';

// Initialisation des variables
$error_message = '';
$success_message = '';
$is_login = !(isset($_GET['action']) && $_GET['action'] == 'signup');

// Traitement du formulaire de connexion
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $username = sanitizeInput($_POST['username']);
    $password = trim($_POST['password']); // On ne sanitize pas le mot de passe

    if (empty($username) || empty($password)) {
        $error_message = 'Veuillez remplir tous les champs.';
    } else {
        try {
            $sql = "SELECT id, username, password, email FROM utilisateurs WHERE username = :username";
            $stmt = $conn->prepare($sql);
            $stmt->bindParam(':username', $username, PDO::PARAM_STR);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                $user = $stmt->fetch();
                if (password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['email'] = $user['email'];
                    
                    // Régénération de l'ID de session pour prévenir les attaques de fixation
                    session_regenerate_id(true);
                    
                    header('Location: dashboard.php');
                    exit();
                } else {
                    $error_message = 'Identifiants incorrects.';
                }
            } else {
                $error_message = 'Identifiants incorrects.';
            }
        } catch(PDOException $e) {
            error_log("Login error: " . $e->getMessage());
            $error_message = APP_DEBUG ? "Erreur: " . $e->getMessage() : "Une erreur est survenue.";
        }
    }
}

// Traitement du formulaire d'inscription
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['register'])) {
    $username = sanitizeInput($_POST['username']);
    $password = trim($_POST['password']);
    $email = sanitizeInput($_POST['email']);

    if (empty($username) || empty($password) || empty($email)) {
        $error_message = 'Veuillez remplir tous les champs.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Email invalide.';
    } elseif (strlen($password) < 8) {
        $error_message = 'Le mot de passe doit contenir au moins 8 caractères.';
    } else {
        // Vérification si l'utilisateur existe déjà
        try {
            $check_sql = "SELECT id FROM utilisateurs WHERE username = :username OR email = :email";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->execute([':username' => $username, ':email' => $email]);
            
            if ($check_stmt->rowCount() > 0) {
                $error_message = 'Un utilisateur avec ce nom ou email existe déjà.';
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $insert_sql = "INSERT INTO utilisateurs (username, password, email) VALUES (:username, :password, :email)";
                $insert_stmt = $conn->prepare($insert_sql);
                
                $insert_stmt->bindParam(':username', $username, PDO::PARAM_STR);
                $insert_stmt->bindParam(':password', $hashed_password, PDO::PARAM_STR);
                $insert_stmt->bindParam(':email', $email, PDO::PARAM_STR);

                if ($insert_stmt->execute()) {
                    $success_message = 'Compte créé avec succès. Vous pouvez maintenant vous connecter.';
                    $is_login = true;
                }
            }
        } catch(PDOException $e) {
            error_log("Registration error: " . $e->getMessage());
            $error_message = APP_DEBUG ? "Erreur: " . $e->getMessage() : "Erreur lors de la création du compte.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_login ? 'Connexion' : 'Inscription'; ?></title>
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
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
        }
        
        body {
            display: flex;
            min-height: 100vh;
            background-color: var(--secondary);
            justify-content: center;
            align-items: center;
            padding: 20px;
            overflow-x: hidden;
        }
        
        .main-container {
            width: 100%;
            max-width: 1000px;
            display: flex;
            background: white;
            border-radius: 10px;
            box-shadow: 10px 5px 15px rgba(0, 0, 0, 0.53);
            overflow: hidden;
            min-height: 500px;
            position: relative;
        }
        
        .form-section {
            flex: 1;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: white;
            transition: all 0.5s ease-in-out;
            position: absolute;
            width: 50%;
            height: 100%;
        }
        
        .welcome-section {
            flex: 1;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background-color: var(--primary);
            color: white;
            text-align: center;
            transition: all 0.5s ease-in-out;
            position: absolute;
            width: 50%;
            height: 100%;
        }
        
        .login-view .form-section {
            left: 0;
        }
        
        .login-view .welcome-section {
            left: 50%;
        }
        
        .signup-view .form-section {
            left: 50%;
        }
        
        .signup-view .welcome-section {
            left: 0;
        }
        
        .form-container {
            width: 100%;
            max-width: 350px;
            margin: 0 auto;
        }
        
        h1 {
            margin-bottom: 1.5rem;
            color: var(--primary);
            text-align: center;
        }
        
        .welcome-section h1 {
            color: white;
        }
        
        .form-group {
            position: relative;
            margin-bottom: 1.5rem;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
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
            background: white;
            padding: 0 5px;
        }
        
        .form-group input:focus + label,
        .form-group input:not(:placeholder-shown) + label {
            top: -10px;
            left: 10px;
            font-size: 0.8rem;
            color: var(--primary);
        }
        
        button {
            width: 100%;
            padding: 12px;
            background-color: var(--accent);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            margin-top: 1rem;
            transition: opacity 0.3s;
        }
        
        button:hover {
            opacity: 0.9;
        }
        
        .switch-form {
            text-align: center;
            margin-top: 1.5rem;
            color: #777;
        }
        
        .switch-form a {
            color: var(--accent);
            text-decoration: none;
            font-weight: bold;
            transition: color 0.3s;
        }
        
        .switch-form a:hover {
            color: #e0352d;
        }
        
        .error-message {
            color: var(--accent);
            margin-bottom: 1rem;
            text-align: center;
            padding: 10px;
            background: rgba(254, 59, 50, 0.1);
            border-radius: 5px;
        }
        
        .success-message {
            color: #28a745;
            margin-bottom: 1rem;
            text-align: center;
            padding: 10px;
            background: rgba(40, 167, 69, 0.1);
            border-radius: 5px;
        }
        
        .welcome-content {
            max-width: 350px;
            margin: 0 auto;
        }
        
        .welcome-content p {
            margin-bottom: 2rem;
            line-height: 1.6;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .main-container {
                flex-direction: column;
                min-height: auto;
            }
            
            .form-section, .welcome-section {
                position: relative;
                width: 100%;
                height: auto;
                left: 0 !important;
                padding: 30px 20px;
            }
            
            .welcome-section {
                order: -1;
            }
        }
    </style>
</head>
<body class="<?php echo $is_login ? 'login-view' : 'signup-view'; ?>">
    <div class="main-container">
        <!-- Section formulaire -->
        <div class="form-section">
            <div class="form-container">
               
                
                <?php if ($is_login) : ?>
                    <h1>Se connecter</h1>
                    <form action="" method="post">
                        <div class="form-group">
                            <input required id="username" type="text" name="username" placeholder=" "/>
                            <label for="username">Nom d'utilisateur</label>
                        </div>
                        
                        <div class="form-group">
                            <input required id="password" type="password" name="password" placeholder=" "/>
                            <label for="password">Mot de passe</label>
                        </div>
                        
                        <button type="submit" name="login">Se connecter</button>
                    </form>
                    
                    <div class="switch-form">
                        Pas de compte ? <a href="?action=signup">S'inscrire</a>
                    </div>
                <?php else : ?>
                    <h1>Créer un compte</h1>
                    <form action="" method="post">
                        <div class="form-group">
                            <input required id="username" type="text" name="username" placeholder=" "/>
                            <label for="username">Nom d'utilisateur</label>
                        </div>
                        
                        <div class="form-group">
                            <input required id="email" type="email" name="email" placeholder=" "/>
                            <label for="email">Email</label>
                        </div>
                        
                        <div class="form-group">
                            <input required id="password" type="password" name="password" placeholder=" "/>
                            <label for="password">Mot de passe</label>
                        </div>
                        
                        <button type="submit" name="register">S'inscrire</button>
                    </form>
                    
                    <div class="switch-form">
                        Déjà un compte ? <a href="?action=login">Se connecter</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Section de bienvenue -->
        <div class="welcome-section">
            <div class="welcome-content">
                <h1><?php echo $is_login ? 'Content de vous revoir' : 'Bienvenue !'; ?></h1>
                <p>
                    <?php echo $is_login 
                       ? 'Entrez vos informations de connexion pour accéder à votre compte et gérer vos pensions de retraite.' 
                        : 'Créez un compte pour commencer à utiliser notre plateforme de gestion des pensions de retraite.'; ?>
                </p>
            </div>
        </div>
    </div>
    <div class="toast-container" id="toastContainer"></div>
    <script>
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
        <?php if (!empty($error_message)) : ?>
            showToast('<?php echo addslashes($error_message); ?>', 'error');
        <?php endif; ?>
        
        <?php if (!empty($success_message)) : ?>
            showToast('<?php echo addslashes($success_message); ?>', 'success');
        <?php endif; ?>
    });
</script>
</body>
</html>