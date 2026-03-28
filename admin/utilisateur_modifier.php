<?php
// admin/utilisateur_modifier.php - Modifier un utilisateur
require_once '../config/database.php';
require_once '../config/auth.php';

if (!isset($_SESSION['user_id']) || !isAdmin()) {
    header('Location: ../login.php');
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header('Location: utilisateurs.php');
    exit();
}

// Récupérer l'utilisateur
$user = null;
try {
    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    if (!$user) {
        header('Location: utilisateurs.php');
        exit();
    }
} catch (PDOException $e) {
    header('Location: utilisateurs.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'magasinier';
    $telephone = trim($_POST['telephone'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');
    $actif = isset($_POST['actif']) ? 1 : 0;
    
    $errors = [];
    if (empty($nom)) $errors[] = "Le nom est requis";
    if (empty($email)) $errors[] = "L'email est requis";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email invalide";
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ? AND id != ?");
            $stmt->execute([$email, $id]);
            if ($stmt->rowCount() > 0) {
                $error = "Cet email est déjà utilisé par un autre utilisateur";
            } else {
                $stmt = $pdo->prepare("UPDATE utilisateurs SET nom = ?, prenom = ?, email = ?, role = ?, telephone = ?, adresse = ?, actif = ? WHERE id = ?");
                $stmt->execute([$nom, $prenom, $email, $role, $telephone, $adresse, $actif, $id]);
                header('Location: utilisateurs.php?success=1');
                exit();
            }
        } catch (PDOException $e) {
            $error = "Erreur lors de la modification";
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
    <title>Modifier utilisateur - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css");
    <style>
        body { background: #f5f7fa; font-family: 'Segoe UI', sans-serif; }
        .sidebar { width: 260px; position: fixed; left: 0; top: 0; height: 100vh; background: #2c3e50; color: white; z-index: 1000; }
        .sidebar-header { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header h5 { margin: 0; font-weight: 700; }
        .sidebar-menu { list-style: none; padding: 0; margin: 0; }
        .sidebar-menu li a { display: block; padding: 12px 20px; color: rgba(255,255,255,0.8); text-decoration: none; }
        .sidebar-menu li a:hover { background: rgba(255,255,255,0.1); color: white; }
        .sidebar-menu li a i { width: 25px; margin-right: 10px; }
        .sidebar-footer { position: absolute; bottom: 0; width: 100%; padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
        .main-content { margin-left: 260px; padding: 30px; min-height: 100vh; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .header h1 { font-size: 28px; font-weight: 700; color: #0f172a; }
        .form-card { background: white; border-radius: 16px; padding: 30px; max-width: 700px; margin: 0 auto; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .form-control { border-radius: 8px; border: 1px solid #e2e8f0; padding: 10px 15px; }
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; } }
    </style>
</head>
<body>
<div class="sidebar">
    <div class="sidebar-header"><h5><i class="fas fa-crown me-2"></i>Administrateur</h5><small><?= htmlspecialchars($_SESSION['user_nom']) ?></small></div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php"><i class="fas fa-chart-pie"></i> Tableau de bord</a></li>
        <li><a href="utilisateurs.php"><i class="fas fa-users"></i> Utilisateurs</a></li>
        <li><a href="entrepots.php"><i class="fas fa-warehouse"></i> Entrepôts</a></li>
        <li><a href="parametres.php"><i class="fas fa-cog"></i> Paramètres</a></li>
    </ul>
    <div class="sidebar-footer"><a href="../logout.php" class="text-white-50"><i class="fas fa-sign-out-alt me-2"></i> Déconnexion</a></div>
</div>
<div class="main-content">
    <div class="header"><h1>Modifier l'utilisateur</h1><a href="utilisateurs.php" class="btn btn-secondary">Retour</a></div>
    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
    <div class="form-card">
        <form method="POST">
            <div class="row">
                <div class="col-md-6 mb-3"><label class="form-label">Nom *</label><input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($user['nom']) ?>" required></div>
                <div class="col-md-6 mb-3"><label class="form-label">Prénom</label><input type="text" name="prenom" class="form-control" value="<?= htmlspecialchars($user['prenom'] ?? '') ?>"></div>
                <div class="col-md-12 mb-3"><label class="form-label">Email *</label><input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required></div>
                <div class="col-md-6 mb-3"><label class="form-label">Rôle</label><select name="role" class="form-control"><option value="magasinier" <?= $user['role'] == 'magasinier' ? 'selected' : '' ?>>Magasinier</option><option value="gestionnaire" <?= $user['role'] == 'gestionnaire' ? 'selected' : '' ?>>Gestionnaire</option><option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>Administrateur</option></select></div>
                <div class="col-md-6 mb-3"><label class="form-label">Téléphone</label><input type="tel" name="telephone" class="form-control" value="<?= htmlspecialchars($user['telephone'] ?? '') ?>"></div>
                <div class="col-md-12 mb-3"><label class="form-label">Adresse</label><textarea name="adresse" class="form-control" rows="2"><?= htmlspecialchars($user['adresse'] ?? '') ?></textarea></div>
                <div class="col-md-12 mb-3"><div class="form-check"><input type="checkbox" name="actif" class="form-check-input" value="1" <?= $user['actif'] ? 'checked' : '' ?>><label class="form-check-label">Utilisateur actif</label></div></div>
            </div>
            <div class="text-end"><button type="submit" class="btn btn-primary">Enregistrer</button><a href="utilisateurs.php" class="btn btn-secondary ms-2">Annuler</a></div>
        </form>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>