<?php
// magasinier/commande_preparer.php - Préparation d'une commande
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('MAGASINIER');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$message = '';
$error = '';

// Traiter la préparation
if (isset($_POST['preparer'])) {
    try {
        $pdo->beginTransaction();
        
        $quantites = $_POST['quantites'] ?? [];
        
        // Récupérer les lignes de commande
        $stmt = $pdo->prepare("
            SELECT lc.*, p.reference, p.libelle as nom 
            FROM lignes_commande lc
            JOIN produits p ON lc.produit_id = p.id
            WHERE lc.commande_id = ?
        ");
        $stmt->execute([$id]);
        $lignes = $stmt->fetchAll();
        
        // Vérifier les stocks
        foreach ($lignes as $ligne) {
            $quantite_prelevee = intval($quantites[$ligne['id']] ?? 0);
            if ($quantite_prelevee > 0) {
                // Vérifier le stock disponible
                $stmt = $pdo->prepare("
                    SELECT quantite_disponible FROM stocks 
                    WHERE produit_id = ? AND entrepot_id = (SELECT entrepot_id FROM commandes WHERE id = ?)
                ");
                $stmt->execute([$ligne['produit_id'], $id]);
                $stock = $stmt->fetchColumn();
                
                if ($stock < $quantite_prelevee) {
                    throw new Exception("Stock insuffisant pour " . $ligne['nom']);
                }
            }
        }
        
        // Mettre à jour les stocks
        foreach ($lignes as $ligne) {
            $quantite_prelevee = intval($quantites[$ligne['id']] ?? 0);
            if ($quantite_prelevee > 0) {
                // Mettre à jour le stock
                $stmt = $pdo->prepare("
                    UPDATE stocks 
                    SET quantite_disponible = quantite_disponible - ?,
                        dernier_mouvement = NOW()
                    WHERE produit_id = ? AND entrepot_id = (SELECT entrepot_id FROM commandes WHERE id = ?)
                ");
                $stmt->execute([$quantite_prelevee, $ligne['produit_id'], $id]);
                
                // Enregistrer le mouvement de stock
                $stmt = $pdo->prepare("
                    INSERT INTO mouvements_stock (produit_id, entrepot_id, type, quantite, utilisateur_id, reference_doc, commentaire)
                    VALUES (?, (SELECT entrepot_id FROM commandes WHERE id = ?), 'sortie', ?, ?, ?, 'Préparation commande')
                ");
                $stmt->execute([$ligne['produit_id'], $id, $quantite_prelevee, $_SESSION['user_id'], "CMD-" . $id]);
                
                // Mettre à jour la ligne de commande
                $stmt = $pdo->prepare("
                    UPDATE lignes_commande 
                    SET quantite_preparee = quantite_preparee + ? 
                    WHERE id = ?
                ");
                $stmt->execute([$quantite_prelevee, $ligne['id']]);
            }
        }
        
        // Vérifier si toute la commande est préparée
        $stmt = $pdo->prepare("
            SELECT SUM(quantite) as total, SUM(quantite_preparee) as preparee 
            FROM lignes_commande 
            WHERE commande_id = ?
        ");
        $stmt->execute([$id]);
        $totaux = $stmt->fetch();
        
        if ($totaux['preparee'] >= $totaux['total']) {
            $new_statut = 'expediee';
            $message_commande = "Commande entièrement préparée et expédiée !";
        } else {
            $new_statut = 'preparation';
            $message_commande = "Préparation partielle enregistrée. Il reste des articles à préparer.";
        }
        
        // Mettre à jour le statut de la commande
        $stmt = $pdo->prepare("UPDATE commandes SET statut = ? WHERE id = ?");
        $stmt->execute([$new_statut, $id]);
        
        $pdo->commit();
        $_SESSION['message'] = $message_commande;
        header("Location: commandes.php");
        exit();
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = $e->getMessage();
    }
}

// Récupérer les détails de la commande
$commande = null;
$lignes = [];
try {
    $stmt = $pdo->prepare("
        SELECT c.*, cl.nom as client_nom, cl.prenom as client_prenom,
               cl.adresse, cl.ville, cl.code_postal, cl.telephone
        FROM commandes c
        LEFT JOIN clients cl ON c.client_id = cl.id
        WHERE c.id = ?
    ");
    $stmt->execute([$id]);
    $commande = $stmt->fetch();
    
    if ($commande) {
        $stmt = $pdo->prepare("
            SELECT lc.*, p.reference, p.libelle as nom, p.prix_unitaire,
                   COALESCE(s.quantite_disponible, 0) as stock_disponible
            FROM lignes_commande lc
            JOIN produits p ON lc.produit_id = p.id
            LEFT JOIN stocks s ON p.id = s.produit_id AND s.entrepot_id = ?
            WHERE lc.commande_id = ?
        ");
        $stmt->execute([$commande['entrepot_id'], $id]);
        $lignes = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    $error = "Erreur de chargement: " . $e->getMessage();
}

if (!$commande) {
    header("Location: commandes.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Préparer commande - Magasinier</title>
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
            padding: 12px 16px; 
            font-size: 12px; 
            font-weight: 700; 
            background: #f8fafc; 
            color: #4a5568; 
            text-transform: uppercase; 
            border-bottom: 2px solid #e9ecef; 
            text-align: left; 
        }
        .table td { 
            padding: 12px 16px; 
            font-size: 13px; 
            border-bottom: 1px solid #f1f5f9; 
            vertical-align: middle; 
        }
        .table tbody tr:hover { background: #f8fafc; }
        .stock-insuffisant { color: #dc2626; font-weight: bold; }
        .stock-suffisant { color: #16a34a; }
        .badge-warning { background: #fef3c7; color: #b45309; padding: 5px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-block; }
        .btn-success { background: #27ae60; border: none; color: white; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-size: 14px; }
        .btn-success:hover { background: #229954; }
        .btn-secondary { background: #6c757d; border: none; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; display: inline-block; font-size: 14px; }
        .btn-secondary:hover { background: #5a6268; }
        .form-control { width: 100px; display: inline-block; }
        .text-muted { font-size: 11px; }
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; } }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-header"><h5><i class="fas fa-chart-line me-2"></i>Magasinier</h5><small>WarehousePro</small></div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php"><i class="fas fa-chart-pie"></i> Tableau de bord</a></li>
        <li><a href="receptions.php"><i class="fas fa-truck-loading"></i> Réceptions</a></li>
        <li><a href="commandes.php" class="active"><i class="fas fa-shopping-cart"></i> Préparer commandes</a></li>
        <li><a href="inventaire.php"><i class="fas fa-clipboard-list"></i> Inventaire</a></li>
        <li><a href="stocks.php"><i class="fas fa-chart-line"></i> Consulter stocks</a></li>
        <li><a href="transferts.php"><i class="fas fa-exchange-alt"></i> Transferts</a></li>
    </ul>
    <div class="sidebar-footer"><a href="../logout.php" class="text-white-50"><i class="fas fa-sign-out-alt me-2"></i> Déconnexion</a></div>
</div>

<div class="main-content">
    <?php if ($message): ?><div class="alert alert-success"><?= $message ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-box-open me-2" style="color: #3498db;"></i>Préparer la commande</h1>
        <a href="commandes.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Retour</a>
    </div>
    
    <div class="card">
        <div class="card-header"><h5><i class="fas fa-info-circle"></i> Informations client</h5></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4"><strong>Client:</strong><br><?= htmlspecialchars($commande['client_nom'] . ' ' . $commande['client_prenom']) ?></div>
                <div class="col-md-4"><strong>Téléphone:</strong><br><?= htmlspecialchars($commande['telephone'] ?? '-') ?></div>
                <div class="col-md-4"><strong>Référence commande:</strong><br><code><?= htmlspecialchars($commande['reference']) ?></code></div>
                <div class="col-12 mt-2"><strong>Adresse de livraison:</strong><br><?= nl2br(htmlspecialchars($commande['adresse'] . ', ' . $commande['ville'] . ' ' . $commande['code_postal'])) ?></div>
            </div>
        </div>
    </div>
    
    <form method="POST">
        <div class="card">
            <div class="card-header"><h5><i class="fas fa-boxes"></i> Articles à préparer</h5></div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        32
                            <th>Référence</th>
                            <th>Produit</th>
                            <th class="text-center">Quantité commandée</th>
                            <th class="text-center">Déjà préparée</th>
                            <th class="text-center">Stock disponible</th>
                            <th class="text-center">À prélever</th>
                        </thead>
                    <tbody>
                        <?php foreach ($lignes as $ligne): 
                            $reste_a_preparer = $ligne['quantite'] - $ligne['quantite_preparee'];
                            $stock_suffisant = $ligne['stock_disponible'] >= $reste_a_preparer;
                            $max_prelevable = min($reste_a_preparer, $ligne['stock_disponible']);
                        ?>
                        <tr>
                            <td><code><?= htmlspecialchars($ligne['reference']) ?></code></td>
                            <td><strong><?= htmlspecialchars($ligne['nom']) ?></strong></td>
                            <td class="text-center"><?= $ligne['quantite'] ?></td>
                            <td class="text-center"><?= $ligne['quantite_preparee'] ?></td>
                            <td class="text-center <?= $stock_suffisant ? 'stock-suffisant' : 'stock-insuffisant' ?>">
                                <?= $ligne['stock_disponible'] ?> unités
                                <?php if (!$stock_suffisant): ?>
                                    <br><small class="text-danger">⚠ Stock insuffisant!</small>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if ($reste_a_preparer > 0): ?>
                                    <input type="number" 
                                           name="quantites[<?= $ligne['id'] ?>]" 
                                           class="form-control" 
                                           value="<?= $max_prelevable ?>" 
                                           min="0" 
                                           max="<?= $max_prelevable ?>"
                                           style="width: 80px; display: inline-block; text-align: center;">
                                    <div class="text-muted mt-1">Max: <?= $max_prelevable ?></div>
                                <?php else: ?>
                                    <span class="text-success"><i class="fas fa-check-circle"></i> Complet</span>
                                    <input type="hidden" name="quantites[<?= $ligne['id'] ?>]" value="0">
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </div>
            </div>
        </div>
        
        <div class="text-end mt-3">
            <button type="submit" name="preparer" class="btn btn-success btn-lg" onclick="return confirm('Confirmer la préparation de cette commande ?')">
                <i class="fas fa-check-circle"></i> Enregistrer la préparation
            </button>
        </div>
    </form>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>