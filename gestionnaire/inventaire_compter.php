<?php
// gestionnaire/inventaire_compter.php - Compter un inventaire
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('GESTIONNAIRE');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) { header('Location: inventaire.php'); exit(); }

// Récupérer l'inventaire
$inventaire = null;
try {
    $stmt = $pdo->prepare("SELECT i.*, e.nom as entrepot_nom FROM inventaires i LEFT JOIN entrepots e ON i.entrepot_id = e.id WHERE i.id = ?");
    $stmt->execute([$id]);
    $inventaire = $stmt->fetch();
    if (!$inventaire || $inventaire['statut'] != 'en_cours') { header('Location: inventaire.php'); exit(); }
} catch (PDOException $e) { header('Location: inventaire.php'); exit(); }

// Récupérer les lignes à compter
$lignes = [];
try {
    $stmt = $pdo->prepare("
        SELECT l.*, p.nom as produit_nom, p.reference as produit_ref
        FROM lignes_inventaire l
        JOIN produits p ON l.produit_id = p.id
        WHERE l.inventaire_id = ?
        ORDER BY l.statut ASC, p.nom ASC
    ");
    $stmt->execute([$id]);
    $lignes = $stmt->fetchAll();
} catch (PDOException $e) { $lignes = []; }

// Enregistrer un comptage
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ligne_id'])) {
    $ligne_id = intval($_POST['ligne_id']);
    $quantite_reelle = intval($_POST['quantite_reelle'] ?? 0);
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM lignes_inventaire WHERE id = ? AND inventaire_id = ?");
        $stmt->execute([$ligne_id, $id]);
        $ligne = $stmt->fetch();
        
        if ($ligne && $ligne['statut'] == 'a_compter') {
            $ecart = $quantite_reelle - $ligne['quantite_theorique'];
            $stmt = $pdo->prepare("
                UPDATE lignes_inventaire 
                SET quantite_reelle = ?, ecart = ?, statut = 'compte', counted_by = ?, counted_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$quantite_reelle, $ecart, $_SESSION['user_id'], $ligne_id]);
            $message = "Comptage enregistré";
            header("Location: inventaire_compter.php?id=$id");
            exit();
        }
    } catch (PDOException $e) { $error = "Erreur lors de l'enregistrement"; }
}

$total = count($lignes);
$comptes = 0;
foreach ($lignes as $l) { if ($l['statut'] == 'compte') $comptes++; }
$progression = $total > 0 ? round(($comptes / $total) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compter inventaire #<?= $id ?> - Gestionnaire</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f5f7fa; font-family: 'Segoe UI', sans-serif; }
        .sidebar { width: 260px; position: fixed; left: 0; top: 0; height: 100vh; background: #2c3e50; color: white; z-index: 1000; }
        .sidebar-header { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-menu { list-style: none; padding: 0; margin: 0; }
        .sidebar-menu li a { display: block; padding: 12px 20px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s; }
        .sidebar-menu li a:hover, .sidebar-menu li a.active { background: rgba(255,255,255,0.1); color: white; }
        .sidebar-menu li a i { width: 25px; margin-right: 10px; }
        .sidebar-footer { position: absolute; bottom: 0; width: 100%; padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
        .main-content { margin-left: 260px; padding: 30px; min-height: 100vh; }
        .product-card { background: white; border-radius: 12px; padding: 20px; margin-bottom: 15px; border-left: 4px solid #3498db; }
        .product-card.compte { background: #f8fafc; opacity: 0.7; border-left-color: #10b981; }
        .badge-a-compter { background: #fef3c7; color: #b45309; }
        .badge-compte { background: #dcfce7; color: #166534; }
        .ecart-positif { color: #10b981; }
        .ecart-negatif { color: #dc2626; }
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; } }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-header"><h5><i class="fas fa-chart-line me-2"></i>Gestionnaire</h5><small>WarehousePro</small></div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php"><i class="fas fa-chart-pie"></i> Tableau de bord</a></li>
        <li><a href="produits.php"><i class="fas fa-box"></i> Produits</a></li>
        <li><a href="stocks.php"><i class="fas fa-chart-line"></i> Stocks</a></li>
        <li><a href="receptions.php"><i class="fas fa-truck-loading"></i> Réceptions</a></li>
        <li><a href="commandes.php"><i class="fas fa-shopping-cart"></i> Commandes</a></li>
        <li><a href="clients.php"><i class="fas fa-users"></i> Clients</a></li>
        <li><a href="fournisseurs.php"><i class="fas fa-building"></i> Fournisseurs</a></li>
        <li><a href="retours.php"><i class="fas fa-undo-alt"></i> Retours</a></li>
        <li><a href="inventaire.php" class="active"><i class="fas fa-clipboard-list"></i> Inventaire</a></li>
        <li><a href="transferts.php"><i class="fas fa-exchange-alt"></i> Transferts</a></li>
        <li><a href="alertes.php"><i class="fas fa-bell"></i> Alertes</a></li>
    </ul>
    <div class="sidebar-footer"><a href="../logout.php" class="text-white-50"><i class="fas fa-sign-out-alt me-2"></i> Déconnexion</a></div>
</div>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-clipboard-list me-2" style="color: #3498db;"></i>Inventaire #<?= $id ?> - <?= htmlspecialchars($inventaire['entrepot_nom']) ?></h1>
        <a href="inventaire.php" class="btn btn-secondary">Retour</a>
    </div>
    
    <?php if (isset($message)): ?><div class="alert alert-success"><?= $message ?></div><?php endif; ?>
    <?php if (isset($error)): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
    
    <div class="card mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span>Progression du comptage</span>
                <span class="fw-bold"><?= $comptes ?> / <?= $total ?></span>
            </div>
            <div class="progress" style="height: 10px;"><div class="progress-bar bg-primary" style="width: <?= $progression ?>%"></div></div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-12">
            <?php foreach ($lignes as $l): $est_compte = $l['statut'] == 'compte'; ?>
            <div class="product-card <?= $est_compte ? 'compte' : '' ?>">
                <div class="row align-items-center">
                    <div class="col-md-4">
                        <div class="fw-bold"><?= htmlspecialchars($l['produit_nom']) ?></div>
                        <div class="small text-muted">Réf: <?= htmlspecialchars($l['produit_ref']) ?></div>
                    </div>
                    <div class="col-md-2">
                        <div class="text-muted">Stock théorique</div>
                        <div class="fw-bold"><?= $l['quantite_theorique'] ?> unités</div>
                    </div>
                    <div class="col-md-3">
                        <?php if ($est_compte): ?>
                            <div class="text-muted">Stock compté</div>
                            <div class="fw-bold"><?= $l['quantite_reelle'] ?> unités</div>
                            <?php if ($l['ecart'] != 0): ?>
                                <div class="small <?= $l['ecart'] > 0 ? 'ecart-positif' : 'ecart-negatif' ?>">
                                    <i class="fas fa-<?= $l['ecart'] > 0 ? 'arrow-up' : 'arrow-down' ?> me-1"></i>
                                    Écart: <?= $l['ecart'] > 0 ? '+' : '' ?><?= $l['ecart'] ?>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <form method="POST" class="d-flex gap-2">
                                <input type="hidden" name="ligne_id" value="<?= $l['id'] ?>">
                                <input type="number" name="quantite_reelle" class="form-control" placeholder="Quantité comptée" required min="0">
                                <button type="submit" class="btn btn-primary">Valider</button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-2 text-end">
                        <span class="badge <?= $est_compte ? 'badge-compte' : 'badge-a-compter' ?>">
                            <?= $est_compte ? 'Compté' : 'À compter' ?>
                        </span>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if ($comptes == $total): ?>
            <div class="text-end mt-4">
                <a href="?terminer=<?= $id ?>" class="btn btn-success" onclick="return confirm('Terminer cet inventaire ?')">
                    <i class="fas fa-check-circle me-2"></i>Terminer l'inventaire
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>