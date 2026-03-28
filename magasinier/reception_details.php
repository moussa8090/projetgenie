<?php
// magasinier/reception_details.php - Détails d'une réception et validation
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('MAGASINIER');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$message = '';
$error = '';

// Traiter la validation de la réception
if (isset($_POST['valider'])) {
    try {
        $pdo->beginTransaction();
        
        // Récupérer les lignes de réception
        $stmt = $pdo->prepare("
            SELECT lr.*, p.reference, p.libelle as nom, p.prix_unitaire 
            FROM lignes_reception lr
            JOIN produits p ON lr.produit_id = p.id
            WHERE lr.reception_id = ?
        ");
        $stmt->execute([$id]);
        $lignes = $stmt->fetchAll();
        
        // Mettre à jour les stocks
        foreach ($lignes as $ligne) {
            // Vérifier si le produit existe déjà dans l'entrepôt
            $stmt = $pdo->prepare("
                SELECT id FROM stocks 
                WHERE produit_id = ? AND entrepot_id = (SELECT entrepot_id FROM receptions WHERE id = ?)
            ");
            $stmt->execute([$ligne['produit_id'], $id]);
            
            if ($stmt->fetch()) {
                // Mettre à jour le stock existant
                $stmt = $pdo->prepare("
                    UPDATE stocks 
                    SET quantite_disponible = quantite_disponible + ?,
                        dernier_mouvement = NOW()
                    WHERE produit_id = ? AND entrepot_id = (SELECT entrepot_id FROM receptions WHERE id = ?)
                ");
                $stmt->execute([$ligne['quantite_attendue'], $ligne['produit_id'], $id]);
            } else {
                // Créer un nouveau stock
                $stmt = $pdo->prepare("
                    INSERT INTO stocks (produit_id, entrepot_id, quantite_disponible, dernier_mouvement)
                    VALUES (?, (SELECT entrepot_id FROM receptions WHERE id = ?), ?, NOW())
                ");
                $stmt->execute([$ligne['produit_id'], $id, $ligne['quantite_attendue']]);
            }
            
            // Enregistrer le mouvement de stock
            $stmt = $pdo->prepare("
                INSERT INTO mouvements_stock (produit_id, entrepot_id, type, quantite, utilisateur_id, reference_doc, commentaire)
                VALUES (?, (SELECT entrepot_id FROM receptions WHERE id = ?), 'entree', ?, ?, ?, 'Réception fournisseur')
            ");
            $stmt->execute([$ligne['produit_id'], $id, $ligne['quantite_attendue'], $_SESSION['user_id'], "REC-" . $id]);
        }
        
        // Mettre à jour le statut de la réception
        $stmt = $pdo->prepare("UPDATE receptions SET statut = 'complete', validated_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);
        
        $pdo->commit();
        $_SESSION['message'] = "Réception validée avec succès ! Les stocks ont été mis à jour.";
        header("Location: receptions.php");
        exit();
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = "Erreur lors de la validation: " . $e->getMessage();
    }
}

// Récupérer les détails de la réception
$reception = null;
$lignes = [];
try {
    $stmt = $pdo->prepare("
        SELECT r.*, f.nom as fournisseur_nom, e.nom as entrepot_nom
        FROM receptions r
        LEFT JOIN fournisseurs f ON r.fournisseur_id = f.id
        LEFT JOIN entrepots e ON r.entrepot_id = e.id
        WHERE r.id = ?
    ");
    $stmt->execute([$id]);
    $reception = $stmt->fetch();
    
    if ($reception) {
        $stmt = $pdo->prepare("
            SELECT lr.*, p.reference, p.libelle as nom
            FROM lignes_reception lr
            JOIN produits p ON lr.produit_id = p.id
            WHERE lr.reception_id = ?
        ");
        $stmt->execute([$id]);
        $lignes = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    $error = "Erreur de chargement: " . $e->getMessage();
}

if (!$reception) {
    header("Location: receptions.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails réception - Magasinier</title>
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
        .btn-success { background: #27ae60; border: none; color: white; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-size: 14px; }
        .btn-success:hover { background: #229954; }
        .btn-secondary { background: #6c757d; border: none; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; display: inline-block; font-size: 14px; }
        .btn-secondary:hover { background: #5a6268; }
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
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-truck-loading me-2" style="color: #3498db;"></i>Détails de la réception</h1>
        <a href="receptions.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Retour</a>
    </div>
    
    <div class="card">
        <div class="card-header"><h5><i class="fas fa-info-circle"></i> Informations générales</h5></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3"><strong>Référence:</strong><br><?= htmlspecialchars($reception['reference']) ?></div>
                <div class="col-md-3"><strong>Fournisseur:</strong><br><?= htmlspecialchars($reception['fournisseur_nom'] ?? '-') ?></div>
                <div class="col-md-3"><strong>Entrepôt:</strong><br><?= htmlspecialchars($reception['entrepot_nom'] ?? '-') ?></div>
                <div class="col-md-3"><strong>Date:</strong><br><?= date('d/m/Y', strtotime($reception['date_reception'])) ?></div>
                <?php if (!empty($reception['notes']) && isset($reception['notes'])): ?>
                <div class="col-12 mt-3">
                    <strong>Notes:</strong><br><?= nl2br(htmlspecialchars($reception['notes'])) ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header"><h5><i class="fas fa-boxes"></i> Produits à recevoir</h5></div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    32
                        <th>Référence</th>
                        <th>Produit</th>
                        <th>Quantité attendue</th>
                    </thead>
                <tbody>
                    <?php if (empty($lignes)): ?>
                    <tr>
                        <td colspan="3" class="text-center py-4 text-muted">
                            <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                            Aucun produit dans cette réception
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($lignes as $l): ?>
                        <tr>
                            <td><code><?= htmlspecialchars($l['reference']) ?></code></td>
                            <td><strong><?= htmlspecialchars($l['nom']) ?></strong></td>
                            <td><?= $l['quantite_attendue'] ?> unités</td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <?php if ($reception['statut'] == 'brouillon'): ?>
    <div class="card">
        <div class="card-header"><h5><i class="fas fa-check-circle"></i> Valider la réception</h5></div>
        <div class="card-body">
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i> En validant cette réception, les stocks seront automatiquement mis à jour.
            </div>
            <form method="POST">
                <button type="submit" name="valider" class="btn btn-success" onclick="return confirm('Valider cette réception ? Les stocks seront mis à jour.')">
                    <i class="fas fa-check"></i> Valider la réception
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>