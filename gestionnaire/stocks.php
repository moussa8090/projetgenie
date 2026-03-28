<?php
// gestionnaire/stocks.php - État des stocks (CORRIGÉ)
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('GESTIONNAIRE');

$message = '';
$error = '';
$entrepot_id = isset($_GET['entrepot']) ? intval($_GET['entrepot']) : 0;
$categorie_id = isset($_GET['categorie']) ? intval($_GET['categorie']) : 0;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Récupérer les entrepôts pour filtre
$entrepots = [];
try {
    $stmt = $pdo->query("SELECT id, nom FROM entrepots WHERE actif = 1 ORDER BY nom");
    $entrepots = $stmt->fetchAll();
} catch (PDOException $e) {
    $entrepots = [];
}

// Récupérer les catégories pour filtre
$categories = [];
try {
    $stmt = $pdo->query("SELECT id, nom FROM categories WHERE actif = 1 ORDER BY nom");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

// Récupérer les stocks - CORRECTION
$stocks = [];
try {
    $sql = "
        SELECT 
            p.id as produit_id,
            p.reference,
            p.libelle as produit_nom,
            p.prix_unitaire,
            p.seuil_alerte,
            c.nom as categorie_nom,
            COALESCE(s.quantite_disponible, 0) as quantite,
            COALESCE(s.quantite_reservee, 0) as reservee,
            e.id as entrepot_id,
            e.nom as entrepot_nom
        FROM produits p
        CROSS JOIN entrepots e
        LEFT JOIN categories c ON p.categorie_id = c.id
        LEFT JOIN stocks s ON p.id = s.produit_id AND s.entrepot_id = e.id
        WHERE p.actif = 1
    ";
    
    if ($entrepot_id > 0) {
        $sql .= " AND e.id = $entrepot_id";
    }
    if ($categorie_id > 0) {
        $sql .= " AND p.categorie_id = $categorie_id";
    }
    if (!empty($search)) {
        $escaped_search = addslashes($search);
        $sql .= " AND (p.reference LIKE '%$escaped_search%' OR p.libelle LIKE '%$escaped_search%')";
    }
    
    $sql .= " ORDER BY p.libelle, e.nom";
    
    $stmt = $pdo->query($sql);
    $stocks = $stmt->fetchAll();
} catch (PDOException $e) {
    $stocks = [];
    $error = "Erreur chargement stocks: " . $e->getMessage();
}

// Statistiques
$total_stock = 0;
$valeur_stock = 0;
$alerte_stock = 0;
$rupture = 0;

foreach ($stocks as $s) {
    $total_stock += $s['quantite'];
    $valeur_stock += $s['quantite'] * ($s['prix_unitaire'] ?? 0);
    if ($s['quantite'] == 0) {
        $rupture++;
    } elseif ($s['quantite'] <= ($s['seuil_alerte'] ?? 5)) {
        $alerte_stock++;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>État des Stocks - Gestionnaire</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #f5f7fa; font-family: 'Segoe UI', sans-serif; }
        
        .sidebar {
            width: 260px;
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            background: linear-gradient(135deg, #2c3e50 0%, #1a2632 100%);
            color: white;
            z-index: 1000;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
        }
        .sidebar-header { padding: 25px 20px; border-bottom: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.2); }
        .sidebar-header h5 { font-weight: 600; }
        .sidebar-menu { list-style: none; padding: 0; margin: 0; flex: 1; padding-bottom: 20px; }
        .sidebar-menu li a { display: block; padding: 12px 20px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s; font-size: 14px; }
        .sidebar-menu li a:hover, .sidebar-menu li a.active { background: rgba(255,255,255,0.1); color: white; border-left: 3px solid #3498db; }
        .sidebar-menu li a i { width: 25px; margin-right: 10px; }
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.2); margin-top: auto; }
        
        .main-content { margin-left: 260px; padding: 30px; min-height: 100vh; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 16px; padding: 20px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05); transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.1); }
        .stat-value { font-size: 32px; font-weight: bold; margin-bottom: 8px; color: #2c3e50; }
        
        .filter-bar { background: white; border-radius: 16px; padding: 20px; margin-bottom: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .card { background: white; border-radius: 16px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.05); overflow: hidden; }
        .card-header { background: white; border-bottom: 1px solid #e9ecef; padding: 18px 24px; }
        .card-header h5 { margin: 0; font-size: 18px; font-weight: 600; color: #2c3e50; }
        
        .table-responsive { overflow-x: auto; }
        .table { width: 100%; margin-bottom: 0; border-collapse: collapse; }
        .table th { padding: 14px 16px; font-size: 12px; font-weight: 700; background: #f8fafc; color: #4a5568; text-transform: uppercase; border-bottom: 2px solid #e9ecef; text-align: left; }
        .table td { padding: 14px 16px; font-size: 13px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        .table tbody tr:hover { background: #f8fafc; }
        .table code { background: #f1f3f5; padding: 4px 8px; border-radius: 6px; font-size: 12px; }
        
        .stock-critical { color: #dc2626; font-weight: bold; }
        .stock-low { color: #f59e0b; font-weight: bold; }
        .stock-normal { color: #10b981; font-weight: bold; }
        
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-block; }
        .badge-danger { background: #fee2e2; color: #dc2626; }
        .badge-warning { background: #fef3c7; color: #b45309; }
        .badge-success { background: #d4edda; color: #155724; }
        
        .btn-outline-primary { border: 1px solid #3498db; color: #3498db; background: transparent; padding: 8px 20px; border-radius: 8px; text-decoration: none; }
        .btn-outline-primary:hover { background: #3498db; color: white; }
        
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; padding: 20px; } .stats-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-header">
        <h5><i class="fas fa-chart-line me-2"></i>Gestionnaire</h5>
        <small>WarehousePro</small>
    </div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php"><i class="fas fa-chart-pie"></i> Tableau de bord</a></li>
        <li><a href="produits.php"><i class="fas fa-box"></i> Produits</a></li>
        <li><a href="stocks.php" class="active"><i class="fas fa-chart-line"></i> Stocks</a></li>
        <li><a href="receptions.php"><i class="fas fa-truck-loading"></i> Réceptions</a></li>
        <li><a href="commandes.php"><i class="fas fa-shopping-cart"></i> Commandes</a></li>
        <li><a href="clients.php"><i class="fas fa-users"></i> Clients</a></li>
        <li><a href="fournisseurs.php"><i class="fas fa-building"></i> Fournisseurs</a></li>
        <li><a href="retours.php"><i class="fas fa-undo-alt"></i> Retours</a></li>
        <li><a href="mouvements.php"><i class="fas fa-history"></i> Mouvements</a></li>
        <li><a href="zones.php"><i class="fas fa-layer-group"></i> Zones</a></li>
        <li><a href="emplacements.php"><i class="fas fa-map-marker-alt"></i> Emplacements</a></li>
        <li><a href="categories.php"><i class="fas fa-tags"></i> Catégories</a></li>
        <li><a href="inventaire.php"><i class="fas fa-clipboard-list"></i> Inventaire</a></li>
        <li><a href="transferts.php"><i class="fas fa-exchange-alt"></i> Transferts</a></li>
        <li><a href="alertes.php"><i class="fas fa-bell"></i> Alertes</a></li>
    </ul>
    <div class="sidebar-footer">
        <a href="../logout.php" class="text-white-50"><i class="fas fa-sign-out-alt me-2"></i> Déconnexion</a>
    </div>
</div>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-chart-line me-2" style="color: #3498db;"></i>État des Stocks</h1>
        <a href="mouvements.php" class="btn btn-outline-primary">Historique mouvements</a>
    </div>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-value"><?= number_format($total_stock) ?></div>
            <div class="text-muted">Unités totales</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?= number_format($valeur_stock, 0, ',', ' ') ?> €</div>
            <div class="text-muted">Valeur totale</div>
        </div>
        <div class="stat-card">
            <div class="stat-value text-warning"><?= $alerte_stock ?></div>
            <div class="text-muted">Stock faible</div>
        </div>
        <div class="stat-card">
            <div class="stat-value text-danger"><?= $rupture ?></div>
            <div class="text-muted">En rupture</div>
        </div>
    </div>
    
    <div class="filter-bar">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <select name="entrepot" class="form-select" onchange="this.form.submit()">
                    <option value="0">Tous les entrepôts</option>
                    <?php foreach ($entrepots as $e): ?>
                        <option value="<?= $e['id'] ?>" <?= $entrepot_id == $e['id'] ? 'selected' : '' ?>><?= htmlspecialchars($e['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select name="categorie" class="form-select" onchange="this.form.submit()">
                    <option value="0">Toutes catégories</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $categorie_id == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="Rechercher par référence ou nom..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search me-2"></i>Filtrer</button>
            </div>
        </form>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h5><i class="fas fa-list me-2"></i>Liste des stocks</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    32
                        <th>Référence</th>
                        <th>Produit</th>
                        <th>Catégorie</th>
                        <th>Entrepôt</th>
                        <th>Stock</th>
                        <th>Réservé</th>
                        <th>Disponible</th>
                        <th>Seuil</th>
                        <th>Statut</th>
                    32
                </thead>
                <tbody>
                    <?php if (empty($stocks)): ?>
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="fas fa-box fa-3x mb-3 d-block"></i>
                                Aucun stock trouvé
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($stocks as $s): 
                            $disponible = $s['quantite'] - $s['reservee'];
                            $seuil = $s['seuil_alerte'] ?? 5;
                            
                            if ($s['quantite'] == 0) { 
                                $status_class = 'stock-critical'; 
                                $badge_class = 'badge-danger';
                                $status_text = 'Rupture'; 
                            } elseif ($s['quantite'] <= $seuil) { 
                                $status_class = 'stock-low'; 
                                $badge_class = 'badge-warning';
                                $status_text = 'Stock faible'; 
                            } else { 
                                $status_class = 'stock-normal'; 
                                $badge_class = 'badge-success';
                                $status_text = 'Normal'; 
                            }
                        ?>
                        <tr>
                            <td><code><?= htmlspecialchars($s['reference']) ?></code></td>
                            <td><strong><?= htmlspecialchars($s['produit_nom']) ?></strong></td>
                            <td><?= htmlspecialchars($s['categorie_nom'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($s['entrepot_nom']) ?></td>
                            <td class="fw-bold"><?= number_format($s['quantite']) ?></td>
                            <td><?= number_format($s['reservee']) ?></td>
                            <td class="fw-bold <?= $disponible <= $seuil ? 'text-danger' : 'text-success' ?>"><?= number_format($disponible) ?></td>
                            <td><?= $seuil ?></td>
                            <td><span class="badge <?= $badge_class ?>"><?= $status_text ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
             </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>