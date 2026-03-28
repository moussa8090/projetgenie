<?php
// magasinier/receptions.php - Version magasinier (simplifiée)
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('MAGASINIER');

$message = '';
$error = '';

// Récupérer UNIQUEMENT les réceptions en attente (brouillon)
// Le magasinier ne voit que ce qu'il doit traiter
$receptions = [];
try {
    $stmt = $pdo->query("
        SELECT r.*, f.nom as fournisseur_nom, e.nom as entrepot_nom
        FROM receptions r
        LEFT JOIN fournisseurs f ON r.fournisseur_id = f.id
        LEFT JOIN entrepots e ON r.entrepot_id = e.id
        WHERE r.statut = 'brouillon'
        ORDER BY r.date_reception ASC
    ");
    $receptions = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Erreur: " . $e->getMessage();
    $receptions = [];
}

// Compter les réceptions terminées pour l'info (optionnel)
$terminees = 0;
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM receptions WHERE statut = 'complete'");
    $terminees = $stmt->fetchColumn();
} catch (PDOException $e) {
    $terminees = 0;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réceptions - Magasinier</title>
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
        .badge-warning { background: #fef3c7; color: #b45309; padding: 5px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-block; }
        .badge-success { background: #dcfce7; color: #166534; padding: 5px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-block; }
        .btn-sm { padding: 5px 12px; font-size: 12px; border-radius: 6px; }
        .btn-outline-primary { border: 1px solid #3498db; color: #3498db; background: transparent; text-decoration: none; display: inline-block; }
        .btn-outline-primary:hover { background: #3498db; color: white; }
        .stats-mini { background: #f1f5f9; border-radius: 12px; padding: 15px; margin-bottom: 20px; display: flex; gap: 20px; }
        .stats-mini-item { flex: 1; text-align: center; }
        .stats-mini-value { font-size: 24px; font-weight: bold; }
        .alert-info { background: #dbeafe; color: #1e40af; border: none; border-radius: 12px; }
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; } }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-header"><h5><i class="fas fa-chart-line me-2"></i>Magasinier</h5><small>WarehousePro</small></div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php"><i class="fas fa-chart-pie"></i> Tableau de bord</a></li>
        <li><a href="receptions.php" class="active"><i class="fas fa-truck-loading"></i> Réceptions</a></li>
        <li><a href="commandes.php"><i class="fas fa-shopping-cart"></i> Préparer commandes</a></li>
        <li><a href="inventaire.php"><i class="fas fa-clipboard-list"></i> Inventaire</a></li>
        <li><a href="stocks.php"><i class="fas fa-chart-line"></i> Consulter stocks</a></li>
        <li><a href="transferts.php"><i class="fas fa-exchange-alt"></i> Transferts</a></li>
    </ul>
    <div class="sidebar-footer"><a href="../logout.php" class="text-white-50"><i class="fas fa-sign-out-alt me-2"></i> Déconnexion</a></div>
</div>

<div class="main-content">
    <?php if ($message): ?><div class="alert alert-success"><?= $message ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
    
    <!-- En-tête spécifique magasinier -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1><i class="fas fa-truck-loading me-2" style="color: #3498db;"></i>Réceptions à traiter</h1>
        <div class="text-muted">
            <i class="fas fa-info-circle"></i> Seules les réceptions en attente sont affichées
        </div>
    </div>
    
    <!-- Mini statistiques -->
    <div class="stats-mini">
        <div class="stats-mini-item">
            <div class="stats-mini-value text-warning"><?= count($receptions) ?></div>
            <div class="text-muted">En attente de traitement</div>
        </div>
        <div class="stats-mini-item">
            <div class="stats-mini-value text-success"><?= $terminees ?></div>
            <div class="text-muted">Déjà traitées</div>
        </div>
    </div>
    
    <!-- Message d'information pour le magasinier -->
    <div class="alert alert-info mb-3">
        <i class="fas fa-clipboard-list me-2"></i>
        <strong>Votre mission :</strong> Traiter les réceptions en attente. Cliquez sur "Voir" pour valider la réception et mettre à jour les stocks.
    </div>
    
    <div class="card">
        <div class="card-header">
            <h5><i class="fas fa-list me-2"></i>Liste des réceptions à traiter</h5>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    32
                        <th>Référence</th>
                        <th>Fournisseur</th>
                        <th>Entrepôt</th>
                        <th>Date</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </thead>
                <tbody>
                    <?php if (empty($receptions)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">
                            <i class="fas fa-check-circle fa-2x mb-2 d-block text-success"></i>
                            Aucune réception en attente ! Toutes les réceptions ont été traitées.
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($receptions as $r): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($r['reference']) ?></code></td>
                            <td><?= htmlspecialchars($r['fournisseur_nom'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($r['entrepot_nom'] ?? '-') ?></td>
                            <td><?= date('d/m/Y', strtotime($r['date_reception'])) ?></td>
                            <td>
                                <span class="badge-warning">
                                    <i class="fas fa-clock"></i> À traiter
                                </span>
                            </td>
                            <td>
                                <a href="reception_details.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-check-circle"></i> Traiter
                                </a>
                            </td>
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