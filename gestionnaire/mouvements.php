<?php
// gestionnaire/mouvements.php - Gestion des mouvements de stock
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('GESTIONNAIRE');

$message = '';
$error = '';

// Récupérer les mouvements de stock
$mouvements = [];
try {
    $stmt = $pdo->query("
        SELECT m.*, 
               p.libelle as produit_nom, 
               p.reference as produit_ref,
               e.nom as entrepot_nom,
               u.nom as utilisateur_nom,
               u.prenom as utilisateur_prenom
        FROM mouvements_stock m
        LEFT JOIN produits p ON m.produit_id = p.id
        LEFT JOIN entrepots e ON m.entrepot_id = e.id
        LEFT JOIN utilisateurs u ON m.utilisateur_id = u.id
        ORDER BY m.date_mvt DESC
        LIMIT 100
    ");
    $mouvements = $stmt->fetchAll();
} catch (PDOException $e) { 
    $mouvements = []; 
    $error = "Erreur chargement: " . $e->getMessage();
}

// Statistiques
$total_mouvements = count($mouvements);
$entrees = 0;
$sorties = 0;
$transferts = 0;
$inventaires = 0;

foreach ($mouvements as $m) {
    if ($m['type'] == 'entree') $entrees++;
    elseif ($m['type'] == 'sortie') $sorties++;
    elseif ($m['type'] == 'transfert') $transferts++;
    elseif ($m['type'] == 'inventaire') $inventaires++;
}

// Récupérer les types de mouvements pour le filtre
$types = ['entree', 'sortie', 'transfert', 'inventaire'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mouvements de stock - Gestionnaire</title>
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
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 16px; padding: 20px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05); transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.1); }
        .stat-value { font-size: 32px; font-weight: bold; margin-bottom: 8px; color: #2c3e50; }
        .stat-label { color: #6c757d; font-size: 13px; }
        
        .card { background: white; border-radius: 16px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.05); overflow: hidden; margin-bottom: 20px; }
        .card-header { background: white; border-bottom: 1px solid #e9ecef; padding: 18px 24px; }
        .card-header h5 { margin: 0; font-size: 18px; font-weight: 600; color: #2c3e50; }
        
        .table-responsive { overflow-x: auto; }
        .table { width: 100%; margin-bottom: 0; border-collapse: collapse; }
        .table th { padding: 14px 16px; font-size: 12px; font-weight: 700; background: #f8fafc; color: #4a5568; text-transform: uppercase; border-bottom: 2px solid #e9ecef; text-align: left; }
        .table td { padding: 14px 16px; font-size: 13px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        .table tbody tr:hover { background: #f8fafc; }
        .table code { background: #f1f3f5; padding: 4px 8px; border-radius: 6px; font-size: 12px; }
        
        .badge { padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-block; }
        .badge-entree { background: #d4edda; color: #155724; }
        .badge-sortie { background: #fee2e2; color: #dc2626; }
        .badge-transfert { background: #dbeafe; color: #1e40af; }
        .badge-inventaire { background: #fef3c7; color: #b45309; }
        
        .filter-bar { background: white; border-radius: 12px; padding: 15px 20px; margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        .filter-btn { padding: 6px 16px; border-radius: 20px; border: 1px solid #e2e8f0; background: white; cursor: pointer; transition: all 0.2s; }
        .filter-btn.active { background: #3498db; color: white; border-color: #3498db; }
        .filter-btn:hover { background: #e2e8f0; }
        
        .alert { border-radius: 12px; padding: 12px 20px; margin-bottom: 20px; border: none; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-danger { background: #f8d7da; color: #721c24; }
        
        .btn-sm { padding: 4px 8px; font-size: 12px; border-radius: 6px; margin: 0 2px; cursor: pointer; }
        .btn-outline-primary { border: 1px solid #3498db; color: #3498db; background: transparent; }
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
        <li><a href="stocks.php"><i class="fas fa-chart-line"></i> Stocks</a></li>
        <li><a href="receptions.php"><i class="fas fa-truck-loading"></i> Réceptions</a></li>
        <li><a href="commandes.php"><i class="fas fa-shopping-cart"></i> Commandes</a></li>
        <li><a href="clients.php"><i class="fas fa-users"></i> Clients</a></li>
        <li><a href="fournisseurs.php"><i class="fas fa-building"></i> Fournisseurs</a></li>
        <li><a href="retours.php"><i class="fas fa-undo-alt"></i> Retours</a></li>
        <li><a href="mouvements.php" class="active"><i class="fas fa-history"></i> Mouvements</a></li>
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
        <h1><i class="fas fa-history me-2" style="color: #3498db;"></i>Mouvements de stock</h1>
    </div>
    
    <?php if ($message): ?>
        <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    
    <div class="stats-grid">
        <div class="stat-card"><div class="stat-value"><?= $total_mouvements ?></div><div class="stat-label">Total mouvements</div></div>
        <div class="stat-card"><div class="stat-value text-success"><?= $entrees ?></div><div class="stat-label">Entrées</div></div>
        <div class="stat-card"><div class="stat-value text-danger"><?= $sorties ?></div><div class="stat-label">Sorties</div></div>
        <div class="stat-card"><div class="stat-value text-primary"><?= $transferts ?></div><div class="stat-label">Transferts</div></div>
    </div>
    
    <div class="filter-bar">
        <strong>Filtrer par type :</strong>
        <button class="filter-btn active" onclick="filterMouvements('all')">Tous</button>
        <button class="filter-btn" onclick="filterMouvements('entree')">Entrées</button>
        <button class="filter-btn" onclick="filterMouvements('sortie')">Sorties</button>
        <button class="filter-btn" onclick="filterMouvements('transfert')">Transferts</button>
        <button class="filter-btn" onclick="filterMouvements('inventaire')">Inventaires</button>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h5><i class="fas fa-list me-2"></i>Historique des mouvements</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-striped" id="mouvementsTable">
                <thead>
                    32
                        <th>Date</th>
                        <th>Type</th>
                        <th>Produit</th>
                        <th>Référence</th>
                        <th>Entrepôt</th>
                        <th>Quantité</th>
                        <th>Document</th>
                        <th>Utilisateur</th>
                        <th>Commentaire</th>
                    32
                </thead>
                <tbody>
                    <?php if (empty($mouvements)): ?>
                        2
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="fas fa-history fa-3x mb-3 d-block"></i>
                                Aucun mouvement de stock trouvé
                            2
                        2
                    <?php else: ?>
                        <?php foreach ($mouvements as $m): 
                            $badge_class = match($m['type']) {
                                'entree' => 'badge-entree',
                                'sortie' => 'badge-sortie',
                                'transfert' => 'badge-transfert',
                                'inventaire' => 'badge-inventaire',
                                default => ''
                            };
                            $badge_label = match($m['type']) {
                                'entree' => 'Entrée',
                                'sortie' => 'Sortie',
                                'transfert' => 'Transfert',
                                'inventaire' => 'Inventaire',
                                default => $m['type']
                            };
                            $quantite_class = $m['type'] == 'entree' ? 'text-success' : ($m['type'] == 'sortie' ? 'text-danger' : 'text-primary');
                            $quantite_sign = $m['type'] == 'entree' ? '+' : ($m['type'] == 'sortie' ? '-' : '↺');
                        ?>
                        <tr class="mouvement-row" data-type="<?= $m['type'] ?>">
                            <td class="text-muted"><?= date('d/m/Y H:i', strtotime($m['date_mvt'])) ?></td>
                            <td><span class="badge <?= $badge_class ?>"><?= $badge_label ?></span></td>
                            <td><strong><?= htmlspecialchars($m['produit_nom'] ?? '-') ?></strong></td>
                            <td><code><?= htmlspecialchars($m['produit_ref'] ?? '-') ?></code></td>
                            <td><?= htmlspecialchars($m['entrepot_nom'] ?? '-') ?></td>
                            <td class="<?= $quantite_class ?> fw-bold"><?= $quantite_sign ?> <?= number_format($m['quantite']) ?> unités</td>
                            <td><?= htmlspecialchars($m['reference_doc'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($m['utilisateur_nom'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($m['commentaire'] ?? '-') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
             </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function filterMouvements(type) {
        // Mettre à jour l'état actif des boutons
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        event.target.classList.add('active');
        
        // Filtrer les lignes du tableau
        const rows = document.querySelectorAll('.mouvement-row');
        rows.forEach(row => {
            if (type === 'all') {
                row.style.display = '';
            } else {
                if (row.dataset.type === type) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            }
        });
    }
</script>
</body>
</html>