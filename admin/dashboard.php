<?php
// admin/dashboard.php - Dashboard administrateur dynamique
require_once '../config/database.php';
require_once '../config/auth.php';

if (!isset($_SESSION['user_id']) || !isAdmin()) {
    header('Location: ../login.php');
    exit();
}

$user_nom = $_SESSION['user_nom'];

// ========== STATISTIQUES DYNAMIQUES ==========

// Nombre d'utilisateurs
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM utilisateurs");
    $total_users = $stmt->fetchColumn();
} catch (PDOException $e) {
    $total_users = 0;
}

// Nombre d'utilisateurs actifs
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE actif = 1");
    $active_users = $stmt->fetchColumn();
} catch (PDOException $e) {
    $active_users = 0;
}

// Nombre de produits
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM produits");
    $total_products = $stmt->fetchColumn();
} catch (PDOException $e) {
    $total_products = 0;
}

// Nombre d'entrepôts
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM entrepots");
    $total_warehouses = $stmt->fetchColumn();
} catch (PDOException $e) {
    $total_warehouses = 0;
}

// Nombre d'entrepôts actifs
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM entrepots WHERE actif = 1");
    $active_warehouses = $stmt->fetchColumn();
} catch (PDOException $e) {
    $active_warehouses = 0;
}

// Stock total
try {
    $stmt = $pdo->query("SELECT SUM(quantite_disponible) FROM stocks");
    $total_stock = $stmt->fetchColumn() ?: 0;
} catch (PDOException $e) {
    $total_stock = 0;
}

// Alertes actives
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM alertes WHERE statut = 'active'");
    $active_alerts = $stmt->fetchColumn();
} catch (PDOException $e) {
    $active_alerts = 0;
}

// Derniers utilisateurs
$derniers_users = [];
try {
    $stmt = $pdo->query("SELECT id, nom, email, role, actif, created_at FROM utilisateurs ORDER BY id DESC LIMIT 5");
    $derniers_users = $stmt->fetchAll();
} catch (PDOException $e) {
    $derniers_users = [];
}

// Derniers entrepôts
$derniers_entrepots = [];
try {
    $stmt = $pdo->query("SELECT id, nom, code, localisation, capacite, actif FROM entrepots ORDER BY id DESC LIMIT 5");
    $derniers_entrepots = $stmt->fetchAll();
} catch (PDOException $e) {
    $derniers_entrepots = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Gestion Stock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f5f7fa; font-family: 'Segoe UI', sans-serif; }
        
        /* Sidebar */
        .sidebar { width: 260px; position: fixed; left: 0; top: 0; height: 100vh; background: #2c3e50; color: white; z-index: 1000; }
        .sidebar-header { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header h5 { margin: 0; font-weight: 700; }
        .sidebar-menu { list-style: none; padding: 0; margin: 0; }
        .sidebar-menu li a { display: block; padding: 12px 20px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s; }
        .sidebar-menu li a:hover, .sidebar-menu li a.active { background: rgba(255,255,255,0.1); color: white; }
        .sidebar-menu li a i { width: 25px; margin-right: 10px; }
        .sidebar-footer { position: absolute; bottom: 0; width: 100%; padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
        
        /* Main Content */
        .main-content { margin-left: 260px; padding: 30px; min-height: 100vh; }
        
        /* Header */
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .header h1 { font-size: 28px; font-weight: 700; color: #0f172a; margin: 0; }
        .user-info { display: flex; align-items: center; gap: 16px; background: white; padding: 8px 20px; border-radius: 40px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .user-avatar { width: 40px; height: 40px; background: linear-gradient(135deg, #3498db, #2c3e50); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; }
        
        /* Stats Cards */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 16px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-value { font-size: 32px; font-weight: 800; color: #2c3e50; }
        .stat-label { font-size: 12px; color: #64748b; margin-top: 5px; text-transform: uppercase; font-weight: 600; }
        .stat-icon { font-size: 28px; margin-bottom: 10px; }
        
        /* Cards Section */
        .section-card { background: white; border-radius: 16px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); overflow: hidden; margin-bottom: 30px; }
        .section-header { padding: 16px 20px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
        .section-header h3 { margin: 0; font-size: 16px; font-weight: 600; }
        .btn-link { color: #3498db; text-decoration: none; font-size: 13px; }
        .btn-link:hover { text-decoration: underline; }
        
        .table-custom { width: 100%; border-collapse: collapse; }
        .table-custom th { padding: 12px 16px; font-size: 11px; font-weight: 600; color: #64748b; text-transform: uppercase; background: #f8fafc; border-bottom: 1px solid #e2e8f0; }
        .table-custom td { padding: 12px 16px; font-size: 13px; border-bottom: 1px solid #f1f5f9; }
        
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .badge-admin { background: #fee2e2; color: #dc2626; }
        .badge-gestionnaire { background: #dcfce7; color: #166534; }
        .badge-magasinier { background: #e0e7ff; color: #4f46e5; }
        .badge-actif { background: #dcfce7; color: #166534; }
        .badge-inactif { background: #fee2e2; color: #dc2626; }
        
        @media (max-width: 1200px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; } .stats-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <div class="sidebar-header">
        <h5><i class="fas fa-crown me-2"></i>Administrateur</h5>
        <small class="text-white-50"><?= htmlspecialchars($user_nom) ?></small>
    </div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php" class="active"><i class="fas fa-chart-pie"></i> Tableau de bord</a></li>
        <li><a href="utilisateurs.php"><i class="fas fa-users"></i> Utilisateurs</a></li>
        <li><a href="entrepots.php"><i class="fas fa-warehouse"></i> Entrepôts</a></li>
        <li><a href="remises.php"><i class="fas fa-cog"></i> remises</a></li>
    </ul>
    <div class="sidebar-footer">
        <a href="../logout.php" class="text-white-50 text-decoration-none"><i class="fas fa-sign-out-alt me-2"></i> Déconnexion</a>
    </div>
</div>

<!-- Main Content -->
<div class="main-content">
    <div class="header">
        <h1><i class="fas fa-chart-pie me-2" style="color: #3498db;"></i>Dashboard Administrateur</h1>
        <div class="user-info">
            <span><?= htmlspecialchars($user_nom) ?></span>
            <div class="user-avatar"><?= strtoupper(substr($user_nom, 0, 1)) ?></div>
        </div>
    </div>
    
    <!-- Statistiques principales -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-users text-primary"></i></div>
            <div class="stat-value"><?= number_format($total_users) ?></div>
            <div class="stat-label">Utilisateurs</div>
            <small class="text-muted"><?= $active_users ?> actifs</small>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-box text-success"></i></div>
            <div class="stat-value"><?= number_format($total_products) ?></div>
            <div class="stat-label">Produits</div>
            <small class="text-muted"><?= number_format($total_stock) ?> unités</small>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-warehouse text-warning"></i></div>
            <div class="stat-value"><?= number_format($total_warehouses) ?></div>
            <div class="stat-label">Entrepôts</div>
            <small class="text-muted"><?= $active_warehouses ?> actifs</small>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-bell text-danger"></i></div>
            <div class="stat-value"><?= number_format($active_alerts) ?></div>
            <div class="stat-label">Alertes actives</div>
        </div>
    </div>
    
    <!-- Derniers utilisateurs -->
    <div class="section-card">
        <div class="section-header">
            <h3><i class="fas fa-user-plus me-2 text-primary"></i>Derniers utilisateurs</h3>
            <a href="utilisateurs.php" class="btn-link">Voir tout →</a>
        </div>
        <div class="table-responsive">
            <table class="table-custom">
                <thead>
                    <th>Nom</th><th>Email</th><th>Rôle</th><th>Statut</th><th>Date</th>
                </thead>
                <tbody>
                    <?php if (empty($derniers_users)): ?>
                        32<td colspan="5" class="text-center py-4 text-muted">Aucun utilisateur</td>
                    <?php else: ?>
                        <?php foreach ($derniers_users as $u): 
                            $badge_role = match(strtolower($u['role'])) {
                                'admin' => 'badge-admin',
                                'gestionnaire' => 'badge-gestionnaire',
                                default => 'badge-magasinier'
                            };
                        ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($u['nom']) ?></strong></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><span class="badge <?= $badge_role ?>"><?= ucfirst($u['role']) ?></span></td>
                            <td><span class="badge <?= $u['actif'] ? 'badge-actif' : 'badge-inactif' ?>"><?= $u['actif'] ? 'Actif' : 'Inactif' ?></span></td>
                            <td class="text-muted"><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Derniers entrepôts -->
    <div class="section-card">
        <div class="section-header">
            <h3><i class="fas fa-warehouse me-2 text-primary"></i>Derniers entrepôts</h3>
            <a href="entrepots.php" class="btn-link">Voir tout →</a>
        </div>
        <div class="table-responsive">
            <table class="table-custom">
                <thead>
                    <th>Nom</th><th>Code</th><th>Localisation</th><th>Statut</th>
                </thead>
                <tbody>
                    <?php if (empty($derniers_entrepots)): ?>
                        <tr><td colspan="4" class="text-center py-4 text-muted">Aucun entrepôt</td></tr>
                    <?php else: ?>
                        <?php foreach ($derniers_entrepots as $e): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($e['nom']) ?></strong></td>
                            <td><code><?= htmlspecialchars($e['code'] ?? '-') ?></code></td>
                            <td><?= htmlspecialchars($e['localisation'] ?? '-') ?></td>
                            <td><span class="badge <?= ($e['actif'] ?? 1) ? 'badge-actif' : 'badge-inactif' ?>"><?= ($e['actif'] ?? 1) ? 'Actif' : 'Inactif' ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>