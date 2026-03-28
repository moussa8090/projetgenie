<?php
// magasinier/stocks.php - Consultation des stocks
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('MAGASINIER');

$message = '';
$error = '';
$filter = $_GET['filter'] ?? 'all';

$stocks = [];
try {
    $sql = "
        SELECT p.id, p.reference, p.libelle as nom, p.seuil_alerte,
               COALESCE(SUM(s.quantite_disponible), 0) as stock_total,
               c.nom as categorie_nom
        FROM produits p
        LEFT JOIN stocks s ON p.id = s.produit_id
        LEFT JOIN categories c ON p.categorie_id = c.id
        WHERE p.actif = 1
        GROUP BY p.id
    ";
    
    if ($filter == 'low') {
        $sql .= " HAVING stock_total > 0 AND stock_total <= seuil_alerte";
    } elseif ($filter == 'rupture') {
        $sql .= " HAVING stock_total <= 0";
    }
    
    $sql .= " ORDER BY stock_total ASC";
    
    $stmt = $pdo->query($sql);
    $stocks = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Erreur: " . $e->getMessage();
    $stocks = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consulter stocks - Magasinier</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #f5f7fa; font-family: 'Segoe UI', sans-serif; }
        .sidebar { width: 260px; position: fixed; left: 0; top: 0; height: 100vh; background: linear-gradient(135deg, #2c3e50 0%, #1a2632 100%); color: white; z-index: 1000; display: flex; flex-direction: column; overflow-y: auto; }
        .sidebar-header { padding: 25px 20px; border-bottom: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.2); }
        .sidebar-header h5 { font-weight: 600; margin-bottom: 5px; }
        .sidebar-menu { list-style: none; padding: 0; margin: 0; flex: 1; overflow-y: auto; padding-bottom: 20px; }
        .sidebar-menu li a { display: block; padding: 12px 20px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s; font-size: 14px; }
        .sidebar-menu li a:hover, .sidebar-menu li a.active { background: rgba(255,255,255,0.1); color: white; border-left: 3px solid #3498db; }
        .sidebar-menu li a i { width: 25px; margin-right: 10px; font-size: 16px; }
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.2); position: sticky; bottom: 0; margin-top: auto; }
        .main-content { margin-left: 260px; padding: 30px; min-height: 100vh; }
        .card { background: white; border-radius: 16px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.05); overflow: hidden; margin-bottom: 20px; }
        .card-header { background: white; border-bottom: 1px solid #e9ecef; padding: 18px 24px; }
        .card-header h5 { margin: 0; font-size: 18px; font-weight: 600; color: #2c3e50; }
        .table-responsive { overflow-x: auto; }
        .table { width: 100%; margin-bottom: 0; border-collapse: collapse; }
        .table th { 
            padding: 14px 16px; 
            font-size: 12px; 
            font-weight: 700; 
            background: #f8fafc; 
            color: #4a5568; 
            text-transform: uppercase; 
            border-bottom: 2px solid #e9ecef; 
            text-align: left; 
        }
        .table td { 
            padding: 14px 16px; 
            font-size: 13px; 
            border-bottom: 1px solid #f1f5f9; 
            vertical-align: middle; 
        }
        .table tbody tr:hover { background: #f8fafc; cursor: pointer; }
        .stock-low { color: #f59e0b; font-weight: bold; }
        .stock-rupture { color: #dc2626; font-weight: bold; }
        .filter-btn { 
            margin-right: 10px; 
            display: inline-block; 
            padding: 6px 16px; 
            border-radius: 20px; 
            text-decoration: none; 
            font-size: 13px; 
        }
        .btn-primary-filter { background: #3498db; color: white; border: none; }
        .btn-outline-filter { background: transparent; border: 1px solid #cbd5e1; color: #4a5568; }
        .btn-outline-filter:hover { background: #f1f5f9; }
        .badge { 
            padding: 5px 12px; 
            border-radius: 20px; 
            font-size: 11px; 
            font-weight: 600; 
            display: inline-block; 
        }
        .bg-success { background: #dcfce7; color: #166534; }
        .bg-warning { background: #fef3c7; color: #b45309; }
        .bg-danger { background: #fee2e2; color: #dc2626; }
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; } }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-header"><h5><i class="fas fa-chart-line me-2"></i>Magasinier</h5><small>WarehousePro</small></div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php"><i class="fas fa-chart-pie"></i> Tableau de bord</a></li>
        <li><a href="receptions.php"><i class="fas fa-truck-loading"></i> Réceptions</a></li>
        <li><a href="commandes.php"><i class="fas fa-shopping-cart"></i> Préparer commandes</a></li>
        <li><a href="inventaire.php"><i class="fas fa-clipboard-list"></i> Inventaire</a></li>
        <li><a href="stocks.php" class="active"><i class="fas fa-chart-line"></i> Consulter stocks</a></li>
        <li><a href="transferts.php"><i class="fas fa-exchange-alt"></i> Transferts</a></li>
    </ul>
    <div class="sidebar-footer"><a href="../logout.php" class="text-white-50"><i class="fas fa-sign-out-alt me-2"></i> Déconnexion</a></div>
</div>

<div class="main-content">
    <?php if ($message): ?><div class="alert alert-success"><?= $message ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-chart-line me-2" style="color: #3498db;"></i>Consultation des stocks</h1>
        <div>
            <a href="stocks.php" class="filter-btn <?= $filter == 'all' ? 'btn-primary-filter' : 'btn-outline-filter' ?>">Tous</a>
            <a href="stocks.php?filter=low" class="filter-btn <?= $filter == 'low' ? 'btn-primary-filter' : 'btn-outline-filter' ?>">Stock faible</a>
            <a href="stocks.php?filter=rupture" class="filter-btn <?= $filter == 'rupture' ? 'btn-primary-filter' : 'btn-outline-filter' ?>">Rupture</a>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header"><h5><i class="fas fa-list me-2"></i>État des stocks</h5></div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Produit</th>
                        <th>Catégorie</th>
                        <th class="text-center">Stock actuel</th>
                        <th class="text-center">Seuil alerte</th>
                        <th class="text-center">Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($stocks)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">
                            <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                            Aucun produit trouvé
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($stocks as $s): 
                            $status_class = '';
                            $badge_class = '';
                            $status = '';
                            if ($s['stock_total'] <= 0) {
                                $status = 'Rupture';
                                $status_class = 'stock-rupture';
                                $badge_class = 'bg-danger';
                            } elseif ($s['stock_total'] <= $s['seuil_alerte']) {
                                $status = 'Stock faible';
                                $status_class = 'stock-low';
                                $badge_class = 'bg-warning';
                            } else {
                                $status = 'Normal';
                                $badge_class = 'bg-success';
                            }
                        ?>
                        <tr onclick="window.location.href='produit_details.php?id=<?= $s['id'] ?>'">
                            <td><code><?= htmlspecialchars($s['reference']) ?></code></td>
                            <td><strong><?= htmlspecialchars($s['nom']) ?></strong></td>
                            <td><?= htmlspecialchars($s['categorie_nom'] ?? '-') ?></td>
                            <td class="text-center <?= $status_class ?>"><?= number_format($s['stock_total']) ?> unités</td>
                            <td class="text-center"><?= $s['seuil_alerte'] ?> unités</td>
                            <td class="text-center"><span class="badge <?= $badge_class ?>"><?= $status ?></span></td>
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