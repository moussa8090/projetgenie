<?php
// gestionnaire/alertes.php - Gestion des alertes
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('GESTIONNAIRE');

$message = '';
$error = '';

if (isset($_GET['traiter']) && is_numeric($_GET['traiter'])) {
    $id = intval($_GET['traiter']);
    try {
        $stmt = $pdo->prepare("UPDATE alertes SET est_resolue = 1, resolved_at = NOW(), resolved_by = ? WHERE id = ?");
        $stmt->execute([$_SESSION['user_id'], $id]);
        $_SESSION['message'] = "Alerte traitée";
        header('Location: alertes.php');
        exit();
    } catch (PDOException $e) { $error = "Erreur"; }
}
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = intval($_GET['delete']);
    try {
        $stmt = $pdo->prepare("DELETE FROM alertes WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['message'] = "Alerte supprimée";
        header('Location: alertes.php');
        exit();
    } catch (PDOException $e) { $error = "Erreur"; }
}

if (isset($_SESSION['message'])) { $message = $_SESSION['message']; unset($_SESSION['message']); }

$alertes = [];
try {
    $stmt = $pdo->query("SELECT a.*, p.nom as produit_nom, p.reference as produit_ref, e.nom as entrepot_nom FROM alertes a LEFT JOIN produits p ON a.produit_id = p.id LEFT JOIN entrepots e ON a.entrepot_id = e.id ORDER BY a.created_at DESC");
    $alertes = $stmt->fetchAll();
} catch (PDOException $e) { $alertes = []; }

$total = count($alertes);
$actives = 0;
$critiques = 0;
foreach ($alertes as $a) { if (!$a['est_resolue']) $actives++; if ($a['niveau'] == 'critique') $critiques++; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alertes - Gestionnaire</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f5f7fa; font-family: 'Segoe UI', sans-serif; }
        .sidebar { width: 260px; position: fixed; left: 0; top: 0; height: 100vh; background: #2c3e50; color: white;z-index: 1000;
    display: flex;flex-direction: column;overflow-y: auto; }
        .sidebar-header { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-menu {list-style: none;padding: 0;margin: 0;flex: 1;overflow-y: auto;padding-bottom: 20px;}
        .sidebar-menu li a { display: block; padding: 12px 20px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s; }
        .sidebar-menu li a:hover, .sidebar-menu li a.active { background: rgba(255,255,255,0.1); color: white; }
        .sidebar-menu li a i { width: 25px; margin-right: 10px; }
        .sidebar-footer {padding: 20px;border-top: 1px solid rgba(255,255,255,0.1);background: #2c3e50;position: sticky;bottom: 0;margin-top: auto;}
        .main-content { margin-left: 260px; padding: 30px; min-height: 100vh; }
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 16px; padding: 20px; text-align: center; }
        .alert-card { background: white; border-radius: 12px; padding: 20px; margin-bottom: 15px; border-left: 4px solid; transition: all 0.3s; }
        .alert-card:hover { transform: translateX(5px); }
        .alert-critical { border-left-color: #dc2626; background: #fef2f2; }
        .alert-warning { border-left-color: #f59e0b; background: #fffbeb; }
        .alert-info { border-left-color: #3b82f6; background: #eff6ff; }
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; } }
    </style>
</head>
<body>
<div class="sidebar">
    <div class="sidebar-header"><h5><i class="fas fa-chart-line me-2"></i>Gestionnaire</h5><small>WarehousePro</small></div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php"><i class="fas fa-chart-pie"></i> Tableau de bord</a></li>
        <li><a href="produits.php"><i class="fas fa-box"></i> Produits</a></li>
        <li><a href="stocks.php"><i class="fas fa-chart-line"></i> Stocks</a></li>
        <li><a href="receptions.php"><i class="fas fa-truck-loading"></i> Réceptions</a></li>
        <li><a href="commandes.php"><i class="fas fa-shopping-cart"></i> Commandes</a></li>
        <li><a href="clients.php"><i class="fas fa-users"></i> Clients</a></li>
        <li><a href="fournisseurs.php"><i class="fas fa-building"></i> Fournisseurs</a></li>
        <li><a href="retours.php"><i class="fas fa-undo-alt"></i> Retours</a></li>
        <li><a href="zones.php"><i class="fas fa-layer-group"></i> Zones</a></li>
        <li><a href="emplacements.php"><i class="fas fa-map-marker-alt"></i> Emplacements</a></li>
        <li><a href="categories.php"><i class="fas fa-tags"></i> Catégories</a></li>
        <li><a href="inventaire.php"><i class="fas fa-clipboard-list"></i> Inventaire</a></li>
        <li><a href="transferts.php"><i class="fas fa-exchange-alt"></i> Transferts</a></li>
        <li><a href="alertes.php" class="active"><i class="fas fa-bell"></i> Alertes</a></li>
    </ul>
    <div class="sidebar-footer"><a href="../logout.php" class="text-white-50"><i class="fas fa-sign-out-alt me-2"></i> Déconnexion</a></div>
</div>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-bell me-2" style="color: #f59e0b;"></i>Gestion des Alertes</h1>
    </div>
    
    <?php if ($message): ?><div class="alert alert-success"><?= $message ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
    
    <div class="stats-grid">
        <div class="stat-card"><div class="h2"><?= $total ?></div><div class="text-muted">Total alertes</div></div>
        <div class="stat-card"><div class="h2 text-warning"><?= $actives ?></div><div class="text-muted">Alertes actives</div></div>
        <div class="stat-card"><div class="h2 text-danger"><?= $critiques ?></div><div class="text-muted">Critiques</div></div>
    </div>
    
    <?php if (empty($alertes)): ?>
        <div class="text-center py-5 bg-white rounded-4"><i class="fas fa-check-circle fa-4x text-success mb-3"></i><h4>Aucune alerte</h4><p class="text-muted">Tous les stocks sont dans les normes</p></div>
    <?php else: ?>
        <?php foreach ($alertes as $a): $alert_class = $a['niveau'] == 'critique' ? 'alert-critical' : ($a['niveau'] == 'warning' ? 'alert-warning' : 'alert-info'); ?>
        <div class="alert-card <?= $alert_class ?>">
            <div class="d-flex justify-content-between align-items-start">
                <div class="flex-grow-1">
                    <div class="d-flex align-items-center gap-2 mb-2"><span class="badge <?= $a['niveau'] == 'critique' ? 'bg-danger' : ($a['niveau'] == 'warning' ? 'bg-warning' : 'bg-info') ?>"><?= strtoupper($a['niveau']) ?></span><span class="badge bg-secondary"><?= $a['type'] == 'rupture' ? 'Rupture' : 'Stock faible' ?></span></div>
                    <div class="fw-bold mb-1"><?= htmlspecialchars($a['produit_nom'] ?? 'Produit inconnu') ?></div>
                    <div class="small text-muted mb-2">Réf: <?= htmlspecialchars($a['produit_ref'] ?? '-') ?> | Entrepôt: <?= htmlspecialchars($a['entrepot_nom'] ?? '-') ?></div>
                    <div class="mb-2"><?= htmlspecialchars($a['message']) ?></div>
                    <div class="small text-muted"><i class="far fa-clock me-1"></i><?= date('d/m/Y H:i', strtotime($a['created_at'])) ?></div>
                </div>
                <div class="ms-3">
                    <?php if (!$a['est_resolue']): ?>
                        <a href="?traiter=<?= $a['id'] ?>" class="btn btn-sm btn-success" onclick="return confirm('Marquer cette alerte comme traitée ?')"><i class="fas fa-check me-1"></i>Traiter</a>
                        <a href="?delete=<?= $a['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Supprimer cette alerte ?')"><i class="fas fa-trash"></i></a>
                    <?php else: ?>
                        <span class="badge bg-success">Traitée</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>