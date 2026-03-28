<?php
// magasinier/inventaire.php - Liste des inventaires
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('MAGASINIER');

$message = '';
$error = '';

// Récupérer les inventaires
$inventaires = [];
try {
    $stmt = $pdo->query("
        SELECT i.*, e.nom as entrepot_nom,
               (SELECT COUNT(*) FROM lignes_inventaire WHERE inventaire_id = i.id AND statut = 'compte') as comptes,
               (SELECT COUNT(*) FROM lignes_inventaire WHERE inventaire_id = i.id) as total
        FROM inventaires i
        LEFT JOIN entrepots e ON i.entrepot_id = e.id
        ORDER BY i.created_at DESC
    ");
    $inventaires = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Erreur: " . $e->getMessage();
    $inventaires = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventaire - Magasinier</title>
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
        .table th { padding: 14px 16px; font-size: 12px; font-weight: 700; background: #f8fafc; color: #4a5568; text-transform: uppercase; border-bottom: 2px solid #e9ecef; text-align: left; }
        .table td { padding: 14px 16px; font-size: 13px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        .badge-warning { background: #fef3c7; color: #b45309; padding: 5px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .badge-success { background: #dcfce7; color: #166534; padding: 5px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .progress { height: 6px; border-radius: 3px; background: #e9ecef; overflow: hidden; }
        .progress-bar { background: #3498db; border-radius: 3px; }
        .btn-primary { background: #3498db; border: none; color: white; padding: 5px 12px; font-size: 12px; border-radius: 6px; text-decoration: none; display: inline-block; }
        .btn-primary:hover { background: #2980b9; }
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
        <li><a href="inventaire.php" class="active"><i class="fas fa-clipboard-list"></i> Inventaire</a></li>
        <li><a href="stocks.php"><i class="fas fa-chart-line"></i> Consulter stocks</a></li>
        <li><a href="transferts.php"><i class="fas fa-exchange-alt"></i> Transferts</a></li>
    </ul>
    <div class="sidebar-footer"><a href="../logout.php" class="text-white-50"><i class="fas fa-sign-out-alt me-2"></i> Déconnexion</a></div>
</div>

<div class="main-content">
    <?php if ($message): ?><div class="alert alert-success"><?= $message ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
    
    <h1 class="mb-4"><i class="fas fa-clipboard-list me-2" style="color: #3498db;"></i>Gestion des inventaires</h1>
    
    <div class="card">
        <div class="card-header"><h5><i class="fas fa-list me-2"></i>Liste des inventaires</h5></div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Entrepôt</th>
                        <th>Type</th>
                        <th>Date début</th>
                        <th>Progression</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($inventaires)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">
                            <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                            Aucun inventaire trouvé
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($inventaires as $i): 
                            $progress = $i['total'] > 0 ? round(($i['comptes'] / $i['total']) * 100) : 0;
                        ?>
                        <tr>
                            <td class="fw-bold">#<?= $i['id'] ?></td>
                            <td><?= htmlspecialchars($i['entrepot_nom']) ?></td>
                            <td><?= $i['type'] == 'global' ? 'Global' : 'Tournant' ?></td>
                            <td><?= date('d/m/Y', strtotime($i['date_debut'])) ?></td>
                            <td style="width: 150px;">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1">
                                        <div class="progress-bar" style="width: <?= $progress ?>%"></div>
                                    </div>
                                    <small><?= $progress ?>%</small>
                                </div>
                            </td>
                            <td>
                                <span class="<?= $i['statut'] == 'en_cours' ? 'badge-warning' : 'badge-success' ?>" style="padding: 5px 12px; border-radius: 20px;">
                                    <?= $i['statut'] == 'en_cours' ? 'En cours' : 'Terminé' ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($i['statut'] == 'en_cours'): ?>
                                    <a href="inventaire_compter.php?id=<?= $i['id'] ?>" class="btn btn-primary">
                                        <i class="fas fa-calculator"></i> Compter
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">Terminé</span>
                                <?php endif; ?>
                            </td>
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