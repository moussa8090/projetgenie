<?php
require_once 'config/database.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (isset($_SESSION['user_id'])) {
    $role = strtolower($_SESSION['role']);
    switch ($role) {
        case 'admin': header('Location: admin/dashboard.php'); break;
        case 'gestionnaire': header('Location: gestionnaire/dashboard.php'); break;
        case 'magasinier': header('Location: magasinier/dashboard.php'); break;
        default: header('Location: index.php'); break;
    }
    exit();
}

$error = ''; 
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $telephone = trim($_POST['telephone'] ?? '');
    $role = $_POST['role'] ?? 'magasinier';
    
    $errors = [];
    if (empty($nom)) $errors[] = "Le nom est requis";
    if (empty($email)) $errors[] = "L'email est requis";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email invalide";
    if (empty($password)) $errors[] = "Le mot de passe est requis";
    if (strlen($password) < 4) $errors[] = "Mot de passe (min 4 caractères)";
    if ($password !== $confirm) $errors[] = "Les mots de passe ne correspondent pas";
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->rowCount() > 0) {
                $error = "Cet email est déjà utilisé";
            } else {
                $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom, prenom, email, mdp_hash, role, telephone, actif) VALUES (?, ?, ?, ?, ?, ?, 1)");
                $stmt->execute([$nom, $prenom, $email, $password, $role, $telephone]);
                $success = "Inscription réussie ! Redirection...";
                header("refresh:2;url=login.php");
            }
        } catch (PDOException $e) { 
            $error = "Erreur lors de l'inscription"; 
        }
    } else { 
        $error = implode('<br>', $errors); 
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - Gestion Stock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%); min-height: 100vh; display: flex; align-items: center; padding: 40px 0; }
        .register-card { background: white; border-radius: 20px; padding: 40px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); max-width: 500px; margin: 0 auto; }
        .form-control, .form-select { border-radius: 10px; padding: 12px 15px; border: 1px solid #ddd; }
        .btn-register { background: #3498db; border: none; border-radius: 10px; padding: 12px; font-weight: 600; width: 100%; }
        .btn-register:hover { background: #2980b9; transform: translateY(-2px); transition: all 0.3s; }
        @media (max-width: 576px) { .register-card { margin: 20px; padding: 25px; } }
    </style>
</head>
<body>
<div class="container">
    <div class="register-card">
        <div class="text-center mb-4">
            <i class="fas fa-user-plus fa-3x" style="color: #3498db;"></i>
            <h2 class="mt-3">Inscription</h2>
            <p class="text-muted">Créez votre compte</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <input type="text" name="nom" class="form-control" placeholder="Nom *" required>
                </div>
                <div class="col-md-6 mb-3">
                    <input type="text" name="prenom" class="form-control" placeholder="Prénom">
                </div>
            </div>
            
            <div class="mb-3">
                <input type="email" name="email" class="form-control" placeholder="Email *" required>
            </div>
            
            <div class="mb-3">
                <input type="tel" name="telephone" class="form-control" placeholder="Téléphone">
            </div>
            
            <div class="mb-3">
                <input type="password" name="password" class="form-control" placeholder="Mot de passe *" required minlength="4">
            </div>
            
            <div class="mb-3">
                <input type="password" name="confirm_password" class="form-control" placeholder="Confirmer le mot de passe *" required>
            </div>
            
            <!-- SELECT DEROULANT POUR LE ROLE -->
            <div class="mb-4">
                <label class="form-label fw-bold">Rôle</label>
                <select name="role" class="form-select">
                    <option value="magasinier">🏪 Magasinier</option>
                    <option value="gestionnaire">📊 Gestionnaire</option>
                    <option value="admin">👑 Administrateur</option>
                </select>
                <small class="text-muted">Choisissez le rôle qui vous correspond</small>
            </div>
            
            <button type="submit" class="btn btn-register text-white">
                <i class="fas fa-user-plus me-2"></i>S'inscrire
            </button>
        </form>
        
        <div class="text-center mt-3">
            <p class="mb-0">Déjà inscrit ? <a href="login.php">Se connecter</a></p>
        </div>
        <div class="text-center mt-2">
            <a href="index.php" class="text-muted small">← Retour à l'accueil</a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>