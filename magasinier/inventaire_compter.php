<?php
// magasinier/inventaire_compter.php - Comptage des produits
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('MAGASINIER');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$message = '';
$error = '';

// Traiter le comptage
if (isset($_POST['compter'])) {
    try {
        $pdo->beginTransaction();
        
        $quantites = $_POST['quantites'] ?? [];
        
        foreach ($quantites as $ligne_id => $quantite_reelle) {
            $quantite_reelle = intval($quantite_reelle);
            $stmt = $pdo->prepare("
                SELECT li.*, p.id as produit_id, p.prix_unitaire, i.entrepot_id
                FROM lignes_inventaire li
                JOIN produits p ON li.produit_id = p.id
                JOIN inventaires i ON li.inventaire_id = i.id
                WHERE li.id = ? AND li.inventaire_id = ?
            ");
            $stmt->execute([$ligne_id, $id]);
            $ligne = $stmt->fetch();
            
            if ($ligne) {
                $ecart = $quantite_reelle - $ligne['quantite_theorique'];
                
                // Mettre à jour la ligne d'inventaire
                $stmt = $pdo->prepare("
                    UPDATE lignes_inventaire 
                    SET quantite_reelle = ?, ecart = ?, statut = 'compte', 
                        counted_by = ?, counted_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$quantite_reelle, $ecart, $_SESSION['user_id'], $ligne_id]);
                
                // Si l'écart est différent de 0, corriger le stock
                if ($ecart != 0) {
                    $stmt = $pdo->prepare("
                        UPDATE stocks 
                        SET quantite_disponible = quantite_disponible + ?
                        WHERE produit_id = ? AND entrepot_id = ?
                    ");
                    $stmt->execute([$ecart, $ligne['produit_id'], $ligne['entrepot_id']]);
                    
                    // Enregistrer le mouvement
                    $stmt = $pdo->prepare("
                        INSERT INTO mouvements_stock (produit_id, entrepot_id, type, quantite, utilisateur_id, reference_doc, commentaire)
                        VALUES (?, ?, 'inventaire', ?, ?, ?, 'Correction inventaire')
                    ");
                    $stmt->execute([$ligne['produit_id'], $ligne['entrepot_id'], abs($ecart), $_SESSION['user_id'], "INV-" . $id]);
                }
            }
        }
        
        $pdo->commit();
        $_SESSION['message'] = "Comptage enregistré avec succès";
        header("Location: inventaire.php");
        exit();
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = $e->getMessage();
    }
}

// Récupérer les lignes à compter
$inventaire = null;
$lignes = [];
try {
    $stmt = $pdo->prepare("
        SELECT i.*, e.nom as entrepot_nom
        FROM inventaires i
        LEFT JOIN entrepots e ON i.entrepot_id = e.id
        WHERE i.id = ?
    ");
    $stmt->execute([$id]);
    $inventaire = $stmt->fetch();
    
    if ($inventaire && $inventaire['statut'] == 'en_cours') {
        $stmt = $pdo->prepare("
            SELECT li.*, p.reference, p.libelle as nom
            FROM lignes_inventaire li
            JOIN produits p ON li.produit_id = p.id
            WHERE li.inventaire_id = ? AND li.statut = 'a_compter'
            ORDER BY p.libelle
        ");
        $stmt->execute([$id]);
        $lignes = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    $error = "Erreur de chargement: " . $e->getMessage();
}

if (!$inventaire || $inventaire['statut'] != 'en_cours') {
    header("Location: inventaire.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compter inventaire - Magasinier</title>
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
        .table td.text-center, .table th.text-center { text-align: center; }
        .btn-success { background: #27ae60; border: none; color: white; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-size: 14px; }
        .btn-success:hover { background: #229954; }
        .btn-secondary { background: #6c757d; border: none; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; display: inline-block; font-size: 14px; }
        .btn-secondary:hover { background: #5a6268; }
        .form-control { width: 120px; display: inline-block; text-align: center; }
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
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-clipboard-list me-2" style="color: #3498db;"></i>Compter l'inventaire</h1>
        <a href="inventaire.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Retour</a>
    </div>
    
    <div class="card">
        <div class="card-header"><h5><i class="fas fa-info-circle"></i> Informations</h5></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6"><strong>Entrepôt:</strong> <?= htmlspecialchars($inventaire['entrepot_nom']) ?></div>
                <div class="col-md-6"><strong>Date de début:</strong> <?= date('d/m/Y', strtotime($inventaire['date_debut'])) ?></div>
                <div class="col-12 mt-2"><strong>Type:</strong> <?= $inventaire['type'] == 'global' ? 'Inventaire global' : 'Inventaire tournant' ?></div>
            </div>
        </div>
    </div>
    
    <?php if (empty($lignes)): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> Félicitations ! Tous les produits ont déjà été comptés pour cet inventaire.
    </div>
    <?php else: ?>
    <form method="POST">
        <div class="card">
            <div class="card-header"><h5><i class="fas fa-calculator"></i> Produits à compter (<?= count($lignes) ?> produit<?= count($lignes) > 1 ? 's' : '' ?>)</h5></div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        32
                            <th>Référence</th>
                            <th>Produit</th>
                            <th class="text-center">Quantité théorique</th>
                            <th class="text-center">Quantité réelle</th>
                        </thead>
                    <tbody>
                        <?php foreach ($lignes as $ligne): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($ligne['reference']) ?></code></td>
                            <td><strong><?= htmlspecialchars($ligne['nom']) ?></strong></td>
                            <td class="text-center"><?= $ligne['quantite_theorique'] ?> unités</td>
                            <td class="text-center">
                                <input type="number" 
                                       name="quantites[<?= $ligne['id'] ?>]" 
                                       class="form-control" 
                                       value="<?= $ligne['quantite_theorique'] ?>" 
                                       min="0" 
                                       step="1"
                                       style="width: 120px; margin: 0 auto;">
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </div>
            </div>
        </div>
        
        <div class="text-end mt-3">
            <button type="submit" name="compter" class="btn btn-success btn-lg" onclick="return confirm('Confirmer le comptage de ces produits ?')">
                <i class="fas fa-save"></i> Enregistrer le comptage
            </button>
        </div>
    </form>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>