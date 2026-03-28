<?php
// login.php (à la racine)
require_once 'config/database.php';
require_once 'config/auth.php';

// Rediriger si déjà connecté
if (isset($_SESSION['user_id'])) {
    $role = strtolower($_SESSION['role']);
    switch ($role) {
        case 'admin':
            header('Location: admin/dashboard.php');
            break;
        case 'gestionnaire':
            header('Location: gestionnaire/dashboard.php');
            break;
        case 'magasinier':
            header('Location: magasinier/dashboard.php');
            break;
        default:
            header('Location: index.php');
            break;
    }
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Veuillez remplir tous les champs';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = ? AND actif = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && $password == $user['mdp_hash']) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_nom'] = $user['nom'];
                $_SESSION['user_prenom'] = $user['prenom'] ?? '';
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['role'] = strtolower($user['role']);
                
                switch (strtolower($user['role'])) {
                    case 'admin':
                        header('Location: admin/dashboard.php');
                        break;
                    case 'gestionnaire':
                        header('Location: gestionnaire/dashboard.php');
                        break;
                    case 'magasinier':
                        header('Location: magasinier/dashboard.php');
                        break;
                    default:
                        header('Location: index.php');
                        break;
                }
                exit();
            } else {
                $error = 'Email ou mot de passe incorrect';
            }
        } catch (PDOException $e) {
            $error = 'Erreur de connexion: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Gestion Stock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            font-family: 'Segoe UI', system-ui, sans-serif;
            margin: 0;
            padding: 20px;
        }
        .login-card {
            background: white;
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            max-width: 450px;
            width: 100%;
            margin: 0 auto;
        }
        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .login-header h2 {
            color: #1e293b;
            font-weight: 700;
            margin-top: 15px;
            margin-bottom: 5px;
        }
        .login-header p {
            color: #64748b;
            font-size: 0.9rem;
        }
        .form-control {
            border-radius: 12px;
            padding: 12px 16px;
            border: 2px solid #e2e8f0;
            width: 100%;
            transition: all 0.3s;
        }
        .form-control:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52,152,219,0.1);
            outline: none;
        }
        .btn-login {
            background: #3498db;
            border: none;
            border-radius: 12px;
            padding: 12px;
            font-weight: 600;
            font-size: 1rem;
            width: 100%;
            transition: all 0.3s;
            color: white;
        }
        .btn-login:hover {
            background: #2980b9;
            transform: translateY(-2px);
            cursor: pointer;
        }
        .alert {
            border-radius: 12px;
            padding: 12px 16px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }
        .alert-danger {
            background: #fee2e2;
            border: 1px solid #fecaca;
            color: #dc2626;
        }
        .forgot-link {
            text-align: center;
            margin-top: 15px;
            margin-bottom: 15px;
        }
        .forgot-link a {
            color: #64748b;
            text-decoration: none;
            font-size: 0.85rem;
            transition: color 0.3s;
        }
        .forgot-link a:hover {
            color: #3498db;
            text-decoration: underline;
        }
        .register-link {
            text-align: center;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px solid #e2e8f0;
        }
        .register-link a {
            color: #3498db;
            text-decoration: none;
            font-weight: 600;
        }
        .register-link a:hover {
            text-decoration: underline;
        }
        .back-link {
            text-align: center;
            margin-top: 15px;
        }
        .back-link a {
            color: #64748b;
            text-decoration: none;
            font-size: 0.85rem;
        }
        .back-link a:hover {
            color: #3498db;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="login-card">
        <div class="login-header">
            <i class="fas fa-warehouse fa-3x" style="color: #3498db;"></i>
            <h2>Connexion</h2>
            <p>Connectez-vous à votre espace</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="mb-3">
                <input type="email" name="email" class="form-control" placeholder="Email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
            </div>
            <div class="mb-4">
                <input type="password" name="password" class="form-control" placeholder="Mot de passe" required>
            </div>
            <button type="submit" class="btn-login">
                <i class="fas fa-sign-in-alt me-2"></i>Se connecter
            </button>
        </form>
        
        <!-- Lien Mot de passe oublié -->
        <div class="forgot-link">
            <a href="forgot_password.php">
                <i class="fas fa-key me-1"></i>Mot de passe oublié ?
            </a>
        </div>
        
        <div class="register-link">
            <p class="mb-0">Pas encore de compte ? <a href="register.php">S'inscrire</a></p>
        </div>
        <div class="back-link">
            <a href="index.php">
                <i class="fas fa-arrow-left me-1"></i>Retour à l'accueil
            </a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>