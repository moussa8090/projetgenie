<?php
// magasinier/transfert_executer.php - Exécution d'un transfert
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('MAGASINIER');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$message = '';
$error = '';

// Traiter l'exécution du transfert
if (isset($_POST['executer'])) {
    try {
        $pdo->beginTransaction();
        
        // Récupérer le transfert
        $stmt = $pdo->prepare("SELECT * FROM transferts WHERE id = ? AND statut = 'en_attente'");
        $stmt->execute([$id]);
        $t = $stmt->fetch();
        
        if ($t) {
            // Vérifier le stock source
            $stmt = $pdo->prepare("SELECT quantite_disponible FROM stocks WHERE produit_id = ? AND entrepot_id = ?");
            $stmt->execute([$t['produit_id'], $t['entrepot_source']]);
            $stock_source = $stmt->fetchColumn();
            
            if ($stock_source < $t['quantite']) {
                throw new Exception("Stock insuffisant dans l'entrepôt source. Disponible: $stock_source, Demandé: {$t['quantite']}");
            }
            
            // Retirer du stock source
            $stmt = $pdo->prepare("
                UPDATE stocks 
                SET quantite_disponible = quantite_disponible - ?,
                    dernier_mouvement = NOW()
                WHERE produit_id = ? AND entrepot_id = ?
            ");
            $stmt->execute([$t['quantite'], $t['produit_id'], $t['entrepot_source']]);
            
            // Ajouter au stock destination
            $stmt = $pdo->prepare("SELECT id FROM stocks WHERE produit_id = ? AND entrepot_id = ?");
            $stmt->execute([$t['produit_id'], $t['entrepot_destination']]);
            
            if ($stmt->fetch()) {
                $stmt = $pdo->prepare("
                    UPDATE stocks 
                    SET quantite_disponible = quantite_disponible + ?,
                        dernier_mouvement = NOW()
                    WHERE produit_id = ? AND entrepot_id = ?
                ");
                $stmt->execute([$t['quantite'], $t['produit_id'], $t['entrepot_destination']]);
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO stocks (produit_id, entrepot_id, quantite_disponible, dernier_mouvement)
                    VALUES (?, ?, ?, NOW())
                ");
                $stmt->execute([$t['produit_id'], $t['entrepot_destination'], $t['quantite']]);
            }
            
            // Enregistrer les mouvements
            $stmt = $pdo->prepare("
                INSERT INTO mouvements_stock (produit_id, entrepot_id, type, quantite, utilisateur_id, reference_doc, commentaire)
                VALUES (?, ?, 'sortie', ?, ?, ?, 'Transfert sortant')
            ");
            $stmt->execute([$t['produit_id'], $t['entrepot_source'], $t['quantite'], $_SESSION['user_id'], $t['reference']]);
            
            $stmt = $pdo->prepare("
                INSERT INTO mouvements_stock (produit_id, entrepot_id, type, quantite, utilisateur_id, reference_doc, commentaire)
                VALUES (?, ?, 'entree', ?, ?, ?, 'Transfert entrant')
            ");
            $stmt->execute([$t['produit_id'], $t['entrepot_destination'], $t['quantite'], $_SESSION['user_id'], $t['reference']]);
            
            // Mettre à jour le statut du transfert (sans completed_at)
            $stmt = $pdo->prepare("UPDATE transferts SET statut = 'complete' WHERE id = ?");
            $stmt->execute([$id]);
            
            $pdo->commit();
            $_SESSION['message'] = "Transfert exécuté avec succès !";
            header("Location: transferts.php");
            exit();
        } else {
            throw new Exception("Transfert non trouvé ou déjà traité");
        }
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = $e->getMessage();
    }
}

// Récupérer les détails du transfert
$transfert = null;
try {
    $stmt = $pdo->prepare("
        SELECT t.*, 
               p.reference as produit_ref, 
               p.libelle as produit_nom,
               e1.nom as source_nom, 
               e2.nom as dest_nom 
        FROM transferts t 
        JOIN produits p ON t.produit_id = p.id 
        JOIN entrepots e1 ON t.entrepot_source = e1.id 
        JOIN entrepots e2 ON t.entrepot_destination = e2.id 
        WHERE t.id = ? AND t.statut = 'en_attente'
    ");
    $stmt->execute([$id]);
    $transfert = $stmt->fetch();
} catch (PDOException $e) {
    $error = "Erreur de chargement: " . $e->getMessage();
}

if (!$transfert) {
    header("Location: transferts.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exécuter transfert - Magasinier</title>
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
        .btn-success { background: #27ae60; border: none; color: white; padding: 10px 20px; border-radius: 8px; cursor: pointer; font-size: 14px; }
        .btn-success:hover { background: #229954; }
        .btn-secondary { background: #6c757d; border: none; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; display: inline-block; font-size: 14px; }
        .btn-secondary:hover { background: #5a6268; }
        .alert-warning { background: #fef3c7; color: #b45309; border: none; border-radius: 12px; padding: 15px; }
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
        <li><a href="stocks.php"><i class="fas fa-chart-line"></i> Consulter stocks</a></li>
        <li><a href="transferts.php" class="active"><i class="fas fa-exchange-alt"></i> Transferts</a></li>
    </ul>
    <div class="sidebar-footer"><a href="../logout.php" class="text-white-50"><i class="fas fa-sign-out-alt me-2"></i> Déconnexion</a></div>
</div>

<div class="main-content">
    <?php if ($message): ?><div class="alert alert-success"><?= $message ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-exchange-alt me-2" style="color: #3498db;"></i>Exécuter le transfert</h1>
        <a href="transferts.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Retour</a>
    </div>
    
    <div class="card">
        <div class="card-header"><h5><i class="fas fa-info-circle"></i> Détails du transfert</h5></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4"><strong>Référence:</strong><br><?= htmlspecialchars($transfert['reference']) ?></div>
                <div class="col-md-4"><strong>Produit:</strong><br><?= htmlspecialchars($transfert['produit_nom']) ?> (<?= htmlspecialchars($transfert['produit_ref']) ?>)</div>
                <div class="col-md-4"><strong>Quantité:</strong><br><span class="fw-bold text-primary"><?= $transfert['quantite'] ?> unités</span></div>
                <div class="col-md-6 mt-3"><strong>Entrepôt source:</strong><br><?= htmlspecialchars($transfert['source_nom']) ?></div>
                <div class="col-md-6 mt-3"><strong>Entrepôt destination:</strong><br><?= htmlspecialchars($transfert['dest_nom']) ?></div>
                <?php if ($transfert['motif']): ?>
                <div class="col-12 mt-3"><strong>Motif:</strong><br><?= nl2br(htmlspecialchars($transfert['motif'])) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header"><h5><i class="fas fa-check-circle"></i> Confirmation</h5></div>
        <div class="card-body">
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i> 
                Attention : L'exécution de ce transfert va déplacer <strong><?= $transfert['quantite'] ?> unités</strong> 
                de "<strong><?= htmlspecialchars($transfert['source_nom']) ?></strong>" vers "<strong><?= htmlspecialchars($transfert['dest_nom']) ?></strong>".
                Cette action est irréversible.
            </div>
            <form method="POST">
                <button type="submit" name="executer" class="btn btn-success btn-lg" onclick="return confirm('Confirmer l\'exécution de ce transfert ?')">
                    <i class="fas fa-play"></i> Exécuter le transfert
                </button>
            </form>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>