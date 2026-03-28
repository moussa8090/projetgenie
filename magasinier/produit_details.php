<?php
// magasinier/produit_details.php - Détails d'un produit
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('MAGASINIER');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$error = '';

$produit = null;
$mouvements = [];
try {
    $stmt = $pdo->prepare("
        SELECT p.*, c.nom as categorie_nom,
               COALESCE(SUM(s.quantite_disponible), 0) as stock_total
        FROM produits p
        LEFT JOIN categories c ON p.categorie_id = c.id
        LEFT JOIN stocks s ON p.id = s.produit_id
        WHERE p.id = ?
        GROUP BY p.id
    ");
    $stmt->execute([$id]);
    $produit = $stmt->fetch();
    
    if ($produit) {
        $stmt = $pdo->prepare("
            SELECT m.*, e.nom as entrepot_nom, u.nom as utilisateur_nom, u.prenom as utilisateur_prenom
            FROM mouvements_stock m
            LEFT JOIN entrepots e ON m.entrepot_id = e.id
            LEFT JOIN utilisateurs u ON m.utilisateur_id = u.id
            WHERE m.produit_id = ?
            ORDER BY m.date_mvt DESC
            LIMIT 20
        ");
        $stmt->execute([$id]);
        $mouvements = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    $error = "Erreur de chargement: " . $e->getMessage();
}

if (!$produit) {
    header("Location: stocks.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails produit - Magasinier</title>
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
        .stock-low { color: #f59e0b; font-weight: bold; }
        .stock-rupture { color: #dc2626; font-weight: bold; }
        .badge { padding: 5px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-block; }
        .badge-success { background: #dcfce7; color: #166534; }
        .badge-danger { background: #fee2e2; color: #dc2626; }
        .badge-warning { background: #fef3c7; color: #b45309; }
        .badge-info { background: #dbeafe; color: #1e40af; }
        .btn-secondary { background: #6c757d; border: none; color: white; padding: 8px 16px; border-radius: 8px; text-decoration: none; display: inline-block; font-size: 14px; }
        .btn-secondary:hover { background: #5a6268; }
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
    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-box me-2" style="color: #3498db;"></i>Détails du produit</h1>
        <a href="stocks.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Retour aux stocks</a>
    </div>
    
    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><h5><i class="fas fa-info-circle"></i> Informations générales</h5></div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-sm-4"><strong>Référence:</strong></div>
                        <div class="col-sm-8"><code><?= htmlspecialchars($produit['reference']) ?></code></div>
                        
                        <div class="col-sm-4 mt-2"><strong>Nom:</strong></div>
                        <div class="col-sm-8 mt-2"><?= htmlspecialchars($produit['libelle']) ?></div>
                        
                        <div class="col-sm-4 mt-2"><strong>Catégorie:</strong></div>
                        <div class="col-sm-8 mt-2"><?= htmlspecialchars($produit['categorie_nom'] ?? '-') ?></div>
                        
                        <div class="col-sm-4 mt-2"><strong>Prix unitaire:</strong></div>
                        <div class="col-sm-8 mt-2"><?= number_format($produit['prix_unitaire'], 2) ?> €</div>
                        
                        <div class="col-sm-4 mt-2"><strong>Seuil d'alerte:</strong></div>
                        <div class="col-sm-8 mt-2"><?= $produit['seuil_alerte'] ?> unités</div>
                        
                        <?php if ($produit['description']): ?>
                        <div class="col-sm-4 mt-2"><strong>Description:</strong></div>
                        <div class="col-sm-8 mt-2"><?= nl2br(htmlspecialchars($produit['description'])) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header"><h5><i class="fas fa-chart-line"></i> État du stock</h5></div>
                <div class="card-body">
                    <?php 
                        $stock_class = '';
                        $badge_class = '';
                        $statut = '';
                        if ($produit['stock_total'] <= 0) {
                            $stock_class = 'stock-rupture';
                            $badge_class = 'badge-danger';
                            $statut = 'Rupture de stock';
                        } elseif ($produit['stock_total'] <= $produit['seuil_alerte']) {
                            $stock_class = 'stock-low';
                            $badge_class = 'badge-warning';
                            $statut = 'Stock faible';
                        } else {
                            $badge_class = 'badge-success';
                            $statut = 'Stock normal';
                        }
                    ?>
                    <div class="text-center py-4">
                        <div class="display-1 fw-bold <?= $stock_class ?>"><?= number_format($produit['stock_total']) ?></div>
                        <div class="text-muted">unités disponibles</div>
                        <div class="mt-3"><span class="badge <?= $badge_class ?>"><?= $statut ?></span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card mt-3">
        <div class="card-header"><h5><i class="fas fa-history"></i> Historique des mouvements</h5></div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    32
                        <th>Date</th>
                        <th>Type</th>
                        <th>Entrepôt</th>
                        <th>Quantité</th>
                        <th>Référence</th>
                        <th>Utilisateur</th>
                    </thead>
                <tbody>
                    <?php if (empty($mouvements)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">
                            <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                            Aucun mouvement enregistré
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($mouvements as $m): 
                            $type_icon = '';
                            $type_class = '';
                            $type_label = '';
                            switch($m['type']) {
                                case 'entree':
                                    $type_icon = 'fa-arrow-down';
                                    $type_class = 'text-success';
                                    $type_label = 'Entrée';
                                    break;
                                case 'sortie':
                                    $type_icon = 'fa-arrow-up';
                                    $type_class = 'text-danger';
                                    $type_label = 'Sortie';
                                    break;
                                case 'transfert':
                                    $type_icon = 'fa-exchange-alt';
                                    $type_class = 'text-info';
                                    $type_label = 'Transfert';
                                    break;
                                case 'inventaire':
                                    $type_icon = 'fa-clipboard-list';
                                    $type_class = 'text-warning';
                                    $type_label = 'Inventaire';
                                    break;
                                default:
                                    $type_icon = 'fa-edit';
                                    $type_class = 'text-secondary';
                                    $type_label = ucfirst($m['type']);
                            }
                        ?>
                        <tr>
                            <td><small><?= date('d/m/Y H:i', strtotime($m['date_mvt'])) ?></small></td>
                            <td>
                                <i class="fas <?= $type_icon ?> <?= $type_class ?>"></i> 
                                <?= $type_label ?>
                            </td>
                            <td><?= htmlspecialchars($m['entrepot_nom'] ?? '-') ?></td>
                            <td class="fw-bold"><?= $m['quantite'] ?> unités</td>
                            <td><code><?= htmlspecialchars($m['reference_doc'] ?? '-') ?></code></td>
                            <td><?= htmlspecialchars($m['utilisateur_nom'] ?? '-') ?></td>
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