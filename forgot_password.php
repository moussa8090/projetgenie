<?php
// forgot_password.php - Réinitialisation simple du mot de passe
require_once 'config/database.php';
require_once 'config/auth.php';

// Rediriger si déjà connecté
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($email)) {
        $error = 'Veuillez saisir votre adresse email';
    } elseif (empty($new_password)) {
        $error = 'Veuillez saisir un nouveau mot de passe';
    } elseif (strlen($new_password) < 4) {
        $error = 'Le mot de passe doit contenir au moins 4 caractères';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Les mots de passe ne correspondent pas';
    } else {
        try {
            // Vérifier si l'email existe
            $stmt = $pdo->prepare("SELECT id, nom FROM utilisateurs WHERE email = ? AND actif = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Mettre à jour le mot de passe
                $stmt = $pdo->prepare("UPDATE utilisateurs SET mdp_hash = ? WHERE email = ?");
                $stmt->execute([$new_password, $email]);
                
                $success = "Votre mot de passe a été réinitialisé avec succès !";
                // Rediriger vers la page de connexion après 2 secondes
                header("refresh:2;url=login.php");
            } else {
                $error = "Aucun compte trouvé avec cette adresse email";
            }
        } catch (PDOException $e) {
            $error = "Erreur technique, veuillez réessayer plus tard.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réinitialiser mot de passe - Gestion Stock</title>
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
        .reset-card {
            background: white;
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            max-width: 450px;
            width: 100%;
            margin: 0 auto;
        }
        .reset-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .reset-header h2 {
            color: #1e293b;
            font-weight: 700;
            margin-top: 15px;
            margin-bottom: 5px;
        }
        .reset-header p {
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
        .btn-reset {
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
        .btn-reset:hover {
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
        .alert-success {
            background: #dcfce7;
            border: 1px solid #bbf7d0;
            color: #166534;
        }
        .back-link {
            text-align: center;
            margin-top: 20px;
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
    <div class="reset-card">
        <div class="reset-header">
            <i class="fas fa-key fa-3x" style="color: #3498db;"></i>
            <h2>Réinitialiser le mot de passe</h2>
            <p>Entrez votre email et votre nouveau mot de passe</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle me-2"></i><?= $success ?>
                <div class="mt-2">Redirection vers la page de connexion...</div>
            </div>
        <?php endif; ?>
        
        <?php if (!$success): ?>
        <form method="POST">
            <div class="mb-3">
                <input type="email" name="email" class="form-control" placeholder="Votre adresse email" required autofocus>
            </div>
            <div class="mb-3">
                <input type="password" name="new_password" class="form-control" placeholder="Nouveau mot de passe" required minlength="4">
            </div>
            <div class="mb-4">
                <input type="password" name="confirm_password" class="form-control" placeholder="Confirmer le mot de passe" required>
            </div>
            <button type="submit" class="btn-reset">
                <i class="fas fa-save me-2"></i>Réinitialiser
            </button>
        </form>
        <?php endif; ?>
        
        <div class="back-link">
            <a href="login.php">
                <i class="fas fa-arrow-left me-1"></i>Retour à la connexion
            </a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>