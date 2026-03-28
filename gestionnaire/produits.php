<?php
// gestionnaire/produits.php - Gestion complète des produits (CORRIGÉ)
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('GESTIONNAIRE');

$message = '';
$error = '';

// Créer le dossier d'upload s'il n'existe pas
$upload_dir = '../uploads/produits/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// ========== AJOUTER PRODUIT ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $reference = trim($_POST['reference'] ?? '');
    $libelle = trim($_POST['libelle'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categorie_id = !empty($_POST['categorie_id']) ? intval($_POST['categorie_id']) : null;
    $fournisseur_id = !empty($_POST['fournisseur_id']) ? intval($_POST['fournisseur_id']) : null;
    $prix_unitaire = floatval($_POST['prix_unitaire'] ?? 0);
    $seuil_alerte = intval($_POST['seuil_alerte'] ?? 5);
    $image_url = $_POST['image_url'] ?? '';
    
    $errors = [];
    if (empty($reference)) $errors[] = "La référence est requise";
    if (empty($libelle)) $errors[] = "Le nom est requis";
    if ($prix_unitaire <= 0) $errors[] = "Le prix unitaire doit être supérieur à 0";
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM produits WHERE reference = ?");
            $stmt->execute([$reference]);
            if ($stmt->rowCount() > 0) {
                $error = "Cette référence existe déjà";
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO produits (reference, libelle, description, categorie_id, fournisseur_id, 
                                         prix_unitaire, seuil_alerte, actif, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, 1, NOW())
                ");
                $stmt->execute([$reference, $libelle, $description, $categorie_id, $fournisseur_id,
                                $prix_unitaire, $seuil_alerte]);
                
                // Sauvegarder l'image si elle a été récupérée
                if (!empty($image_url)) {
                    $image_path = $upload_dir . $reference . '.jpg';
                    $image_content = @file_get_contents($image_url);
                    if ($image_content !== false) {
                        file_put_contents($image_path, $image_content);
                    }
                }
                
                $_SESSION['message'] = "Produit ajouté avec succès";
                header('Location: produits.php');
                exit();
            }
        } catch (PDOException $e) {
            $error = "Erreur lors de l'ajout: " . $e->getMessage();
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

// ========== MODIFIER PRODUIT ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = intval($_POST['id'] ?? 0);
    $reference = trim($_POST['reference'] ?? '');
    $libelle = trim($_POST['libelle'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categorie_id = !empty($_POST['categorie_id']) ? intval($_POST['categorie_id']) : null;
    $fournisseur_id = !empty($_POST['fournisseur_id']) ? intval($_POST['fournisseur_id']) : null;
    $prix_unitaire = floatval($_POST['prix_unitaire'] ?? 0);
    $seuil_alerte = intval($_POST['seuil_alerte'] ?? 5);
    $actif = isset($_POST['actif']) ? 1 : 0;
    $image_url = $_POST['image_url'] ?? '';
    
    $errors = [];
    if (empty($reference)) $errors[] = "La référence est requise";
    if (empty($libelle)) $errors[] = "Le nom est requis";
    if ($prix_unitaire <= 0) $errors[] = "Le prix unitaire doit être supérieur à 0";
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM produits WHERE reference = ? AND id != ?");
            $stmt->execute([$reference, $id]);
            if ($stmt->rowCount() > 0) {
                $error = "Cette référence est déjà utilisée par un autre produit";
            } else {
                $stmt = $pdo->prepare("
                    UPDATE produits 
                    SET reference = ?, libelle = ?, description = ?, categorie_id = ?, fournisseur_id = ?,
                        prix_unitaire = ?, seuil_alerte = ?, actif = ? 
                    WHERE id = ?
                ");
                $stmt->execute([$reference, $libelle, $description, $categorie_id, $fournisseur_id,
                                $prix_unitaire, $seuil_alerte, $actif, $id]);
                
                if (!empty($image_url)) {
                    $image_path = $upload_dir . $reference . '.jpg';
                    $image_content = @file_get_contents($image_url);
                    if ($image_content !== false) {
                        file_put_contents($image_path, $image_content);
                    }
                }
                
                $_SESSION['message'] = "Produit modifié avec succès";
                header('Location: produits.php');
                exit();
            }
        } catch (PDOException $e) {
            $error = "Erreur lors de la modification";
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

// ========== SUPPRIMER PRODUIT ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = intval($_POST['produit_id'] ?? 0);
    
    if ($id <= 0) {
        $error = "ID de produit invalide";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT SUM(quantite_disponible) as stock_total FROM stocks WHERE produit_id = ?");
            $stmt->execute([$id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            $stock_total = $result['stock_total'] ?? 0;
            
            if ($stock_total > 0) {
                $error = "Impossible de supprimer ce produit car il a du stock en inventaire";
            } else {
                $stmt = $pdo->prepare("SELECT reference FROM produits WHERE id = ?");
                $stmt->execute([$id]);
                $produit = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($produit) {
                    $image_path = $upload_dir . $produit['reference'] . '.jpg';
                    if (file_exists($image_path)) {
                        unlink($image_path);
                    }
                }
                
                $stmt = $pdo->prepare("DELETE FROM produits WHERE id = ?");
                $stmt->execute([$id]);
                $_SESSION['message'] = "Produit supprimé avec succès";
            }
            header('Location: produits.php');
            exit();
        } catch (PDOException $e) {
            $error = "Erreur lors de la suppression";
        }
    }
}

// ========== ACTIVER/DÉSACTIVER PRODUIT ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle') {
    $id = intval($_POST['produit_id'] ?? 0);
    $new_actif = intval($_POST['new_actif'] ?? 0);
    
    if ($id <= 0) {
        $error = "ID de produit invalide";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE produits SET actif = ? WHERE id = ?");
            $stmt->execute([$new_actif, $id]);
            $_SESSION['message'] = "Produit " . ($new_actif ? "activé" : "désactivé") . " avec succès";
            header('Location: produits.php');
            exit();
        } catch (PDOException $e) { 
            $error = "Erreur lors du changement de statut"; 
        }
    }
}

if (isset($_SESSION['message'])) { 
    $message = $_SESSION['message']; 
    unset($_SESSION['message']); 
}

// Récupérer les produits (VERSION CORRIGÉE)
$produits = [];
try {
    $stmt = $pdo->query("
        SELECT p.*, 
               c.nom as categorie_nom, 
               f.nom as fournisseur_nom,
               COALESCE((SELECT SUM(quantite_disponible) FROM stocks WHERE produit_id = p.id), 0) as stock_total
        FROM produits p
        LEFT JOIN categories c ON p.categorie_id = c.id
        LEFT JOIN fournisseurs f ON p.fournisseur_id = f.id
        ORDER BY p.id DESC
    ");
    $produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $produits = [];
    $error = "Erreur chargement produits: " . $e->getMessage();
}

// Récupérer un produit spécifique pour modification/visualisation (AJAX)
if (isset($_GET['get_produit']) && is_numeric($_GET['get_produit'])) {
    $produit_id = intval($_GET['get_produit']);
    try {
        $stmt = $pdo->prepare("
            SELECT p.*, c.nom as categorie_nom, f.nom as fournisseur_nom,
                   COALESCE((SELECT SUM(quantite_disponible) FROM stocks WHERE produit_id = p.id), 0) as stock_total
            FROM produits p
            LEFT JOIN categories c ON p.categorie_id = c.id
            LEFT JOIN fournisseurs f ON p.fournisseur_id = f.id
            WHERE p.id = ?
        ");
        $stmt->execute([$produit_id]);
        $produit = $stmt->fetch(PDO::FETCH_ASSOC);
        
        header('Content-Type: application/json');
        echo json_encode($produit);
        exit();
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['error' => $e->getMessage()]);
        exit();
    }
}

// ========== RÉCUPÉRATION AUTO D'IMAGE ==========
if (isset($_GET['fetch_image']) && !empty($_GET['query'])) {
    header('Content-Type: application/json');
    $query = trim($_GET['query']);
    
    if (empty($query)) {
        echo json_encode(['success' => false, 'message' => 'Requête vide']);
        exit();
    }
    
    $image_url = "https://source.unsplash.com/featured/300x300?" . urlencode($query);
    
    echo json_encode([
        'success' => true,
        'image_url' => $image_url,
        'query' => $query
    ]);
    exit();
}

// Récupérer les catégories
$categories = [];
try {
    $stmt = $pdo->query("SELECT id, nom FROM categories WHERE actif = 1 ORDER BY nom");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

// Récupérer les fournisseurs
$fournisseurs = [];
try {
    $stmt = $pdo->query("SELECT id, nom FROM fournisseurs WHERE actif = 1 ORDER BY nom");
    $fournisseurs = $stmt->fetchAll();
} catch (PDOException $e) {
    $fournisseurs = [];
}

// Statistiques
$total = count($produits);
$actifs = 0;
foreach ($produits as $p) {
    if ($p['actif']) $actifs++;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Produits - Gestionnaire</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body { 
            background: #f5f7fa; 
            font-family: 'Segoe UI', 'Roboto', sans-serif;
            overflow-x: hidden;
        }
        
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
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }
        
        .sidebar-header { 
            padding: 25px 20px; 
            border-bottom: 1px solid rgba(255,255,255,0.1);
            background: rgba(0,0,0,0.2);
        }
        
        .sidebar-header h5 {
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
            flex: 1;
            overflow-y: auto;
            padding-bottom: 20px;
        }
        
        .sidebar-menu li a { 
            display: block; 
            padding: 12px 20px; 
            color: rgba(255,255,255,0.8); 
            text-decoration: none; 
            transition: all 0.3s;
            font-size: 14px;
        }
        
        .sidebar-menu li a:hover, 
        .sidebar-menu li a.active { 
            background: rgba(255,255,255,0.1); 
            color: white;
            border-left: 3px solid #3498db;
        }
        
        .sidebar-menu li a i { 
            width: 25px; 
            margin-right: 10px;
            font-size: 16px;
        }
        
        .sidebar-footer {
            padding: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
            background: rgba(0,0,0,0.2);
            position: sticky;
            bottom: 0;
            margin-top: auto;
        }
        
        .main-content { 
            margin-left: 260px; 
            padding: 30px; 
            min-height: 100vh;
        }
        
        .btn-add { 
            background: #3498db; 
            color: white; 
            border: none; 
            padding: 10px 24px; 
            border-radius: 8px; 
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-add:hover { 
            background: #2980b9; 
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(52,152,219,0.3);
        }
        
        .stats-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
            gap: 20px; 
            margin-bottom: 30px; 
        }
        
        .stat-card { 
            background: white; 
            border-radius: 16px; 
            padding: 20px; 
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }
        
        .stat-value { 
            font-size: 32px; 
            font-weight: bold; 
            margin-bottom: 8px;
            color: #2c3e50;
        }
        
        .stat-value.text-success { color: #27ae60; }
        .stat-value.text-danger { color: #e74c3c; }
        
        .badge-actif {
            background: #d4edda;
            color: #155724;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }
        
        .badge-inactif {
            background: #f8d7da;
            color: #721c24;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }
        
        .card { 
            background: white; 
            border-radius: 16px; 
            border: none; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.05); 
            overflow: hidden;
            margin-bottom: 20px;
        }
        
        .card-header {
            background: white;
            border-bottom: 1px solid #e9ecef;
            padding: 18px 24px;
        }
        
        .card-header h5 {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
            color: #2c3e50;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        .table { 
            width: 100%;
            margin-bottom: 0;
            border-collapse: collapse;
        }
        
        .table th { 
            padding: 14px 16px; 
            font-size: 12px; 
            font-weight: 700; 
            background: #f8fafc;
            color: #4a5568;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #e9ecef;
            text-align: left;
        }
        
        .table td { 
            padding: 14px 16px; 
            font-size: 13px; 
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }
        
        .table tbody tr:hover {
            background: #f8fafc;
        }
        
        .table code {
            background: #f1f3f5;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
        }
        
        .product-image {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 8px;
        }
        
        .stock-low {
            color: #f59e0b;
            font-weight: bold;
        }
        
        .stock-rupture {
            color: #dc2626;
            font-weight: bold;
        }
        
        .alert {
            border-radius: 12px;
            padding: 12px 20px;
            margin-bottom: 20px;
            border: none;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
        }
        
        .btn-sm {
            padding: 4px 8px;
            font-size: 12px;
            border-radius: 6px;
            margin: 0 2px;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .btn-outline-primary {
            border: 1px solid #3498db;
            color: #3498db;
            background: transparent;
        }
        
        .btn-outline-primary:hover {
            background: #3498db;
            color: white;
        }
        
        .btn-outline-warning {
            border: 1px solid #f39c12;
            color: #f39c12;
            background: transparent;
        }
        
        .btn-outline-warning:hover {
            background: #f39c12;
            color: white;
        }
        
        .btn-outline-danger {
            border: 1px solid #e74c3c;
            color: #e74c3c;
            background: transparent;
        }
        
        .btn-outline-danger:hover {
            background: #e74c3c;
            color: white;
        }
        
        .btn-outline-info {
            border: 1px solid #17a2b8;
            color: #17a2b8;
            background: transparent;
        }
        
        .btn-outline-info:hover {
            background: #17a2b8;
            color: white;
        }
        
        .modal-content {
            border-radius: 16px;
            border: none;
        }
        
        .modal-header {
            background: #f8fafc;
            border-bottom: 1px solid #e9ecef;
            padding: 20px 24px;
        }
        
        .modal-body {
            padding: 24px;
            max-height: 70vh;
            overflow-y: auto;
        }
        
        .modal-footer {
            border-top: 1px solid #e9ecef;
            padding: 16px 24px;
        }
        
        .form-label {
            font-weight: 500;
            font-size: 13px;
            margin-bottom: 6px;
            color: #4a5568;
        }
        
        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            padding: 8px 12px;
            font-size: 14px;
            transition: all 0.2s;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52,152,219,0.1);
            outline: none;
        }
        
        .detail-row {
            display: flex;
            padding: 8px 0;
            border-bottom: 1px solid #e9ecef;
        }
        
        .detail-label {
            width: 140px;
            font-weight: 600;
            color: #4a5568;
        }
        
        .detail-value {
            flex: 1;
            color: #2c3e50;
        }
        
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
            animation: slideIn 0.3s ease-out;
        }
        
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @media (max-width: 768px) { 
            .sidebar { 
                transform: translateX(-100%); 
                transition: transform 0.3s;
            }
            .sidebar.active {
                transform: translateX(0);
            }
            .main-content { 
                margin-left: 0; 
                padding: 20px;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .table th, .table td {
                padding: 10px 12px;
            }
            .notification {
                left: 20px;
                right: 20px;
                min-width: auto;
            }
        }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-header">
        <h5><i class="fas fa-chart-line me-2"></i>Gestionnaire</h5>
        <small class="text-white-50">WarehousePro</small>
    </div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php"><i class="fas fa-chart-pie"></i> Tableau de bord</a></li>
        <li><a href="produits.php" class="active"><i class="fas fa-box"></i> Produits</a></li>
        <li><a href="stocks.php"><i class="fas fa-chart-line"></i> Stocks</a></li>
        <li><a href="receptions.php"><i class="fas fa-truck-loading"></i> Réceptions</a></li>
        <li><a href="commandes.php"><i class="fas fa-shopping-cart"></i> Commandes</a></li>
        <li><a href="clients.php"><i class="fas fa-users"></i> Clients</a></li>
        <li><a href="fournisseurs.php"><i class="fas fa-building"></i> Fournisseurs</a></li>
        <li><a href="retours.php"><i class="fas fa-undo-alt"></i> Retours</a></li>
        <li><a href="inventaire.php"><i class="fas fa-clipboard-list"></i> Inventaire</a></li>
        <li><a href="transferts.php"><i class="fas fa-exchange-alt"></i> Transferts</a></li>
        <li><a href="alertes.php"><i class="fas fa-bell"></i> Alertes</a></li>
    </ul>
    <div class="sidebar-footer">
        <a href="../logout.php" class="text-white-50 text-decoration-none">
            <i class="fas fa-sign-out-alt me-2"></i> Déconnexion
        </a>
    </div>
</div>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-box me-2" style="color: #3498db;"></i>Gestion des Produits</h1>
        <button class="btn-add" onclick="openAddModal()">
            <i class="fas fa-plus me-2"></i>Nouveau produit
        </button>
    </div>
    
    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i><?= $error ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-value"><?= $total ?></div>
            <div class="text-muted">Total produits</div>
        </div>
        <div class="stat-card">
            <div class="stat-value text-success"><?= $actifs ?></div>
            <div class="text-muted">Actifs</div>
        </div>
        <div class="stat-card">
            <div class="stat-value text-danger"><?= $total - $actifs ?></div>
            <div class="text-muted">Inactifs</div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h5><i class="fas fa-list me-2"></i>Liste des produits</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    
                        <th>Image</th>
                        <th>Référence</th>
                        <th>Produit</th>
                        <th>Catégorie</th>
                        <th>Prix unitaire</th>
                        <th>Stock</th>
                        <th>Seuil</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    
                </thead>
                <tbody>
                    <?php if (empty($produits)): ?>
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="fas fa-box fa-3x mb-3 d-block"></i>
                                Aucun produit trouvé<br>
                                <small>Cliquez sur "Nouveau produit" pour en ajouter</small>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($produits as $p): 
                            $stock_class = '';
                            $stock_total = floatval($p['stock_total'] ?? 0);
                            $seuil_alerte = intval($p['seuil_alerte'] ?? 0);
                            $image_path = "../uploads/produits/" . $p['reference'] . ".jpg";
                            
                            if ($stock_total <= 0) {
                                $stock_class = 'stock-rupture';
                            } elseif ($stock_total <= $seuil_alerte) {
                                $stock_class = 'stock-low';
                            }
                        ?>
                        <tr>
                            <td class="text-center">
                                <?php if (file_exists($image_path)): ?>
                                    <img src="<?= $image_path ?>" alt="<?= htmlspecialchars($p['libelle']) ?>" class="product-image">
                                <?php else: ?>
                                    <i class="fas fa-box fa-2x text-muted"></i>
                                <?php endif; ?>
                            </td>
                            <td><code><?= htmlspecialchars($p['reference'] ?? '-') ?></code></td>
                            <td>
                                <strong><?= htmlspecialchars($p['libelle'] ?? '-') ?></strong>
                                <?php if (!empty($p['description'])): ?>
                                    <br><small class="text-muted"><?= htmlspecialchars(substr($p['description'], 0, 60)) ?>...</small>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($p['categorie_nom'] ?? '-') ?></td>
                            <td class="fw-bold"><?= number_format(floatval($p['prix_unitaire'] ?? 0), 2) ?> €</td>
                            <td class="<?= $stock_class ?>"><?= number_format($stock_total) ?> unités</td>
                            <td><?= $seuil_alerte ?></td>
                            <td>
                                <span class="badge <?= ($p['actif'] ?? 0) ? 'bg-success' : 'bg-secondary' ?>">
                                    <?= ($p['actif'] ?? 0) ? 'Actif' : 'Inactif' ?>
                                </span>
                            </td>
                            <td class="actions">
                                <button onclick="viewProduit(<?= $p['id'] ?>)" class="btn btn-sm btn-outline-info" title="Voir détails">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button onclick="editProduit(<?= $p['id'] ?>)" class="btn btn-sm btn-outline-primary" title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button onclick="toggleProduit(<?= $p['id'] ?>, <?= $p['actif'] ?>)" class="btn btn-sm btn-outline-warning" title="<?= ($p['actif'] ?? 0) ? 'Désactiver' : 'Activer' ?>">
                                    <i class="fas <?= ($p['actif'] ?? 0) ? 'fa-ban' : 'fa-check' ?>"></i>
                                </button>
                                <button onclick="deleteProduit(<?= $p['id'] ?>)" class="btn btn-sm btn-outline-danger" title="Supprimer">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal AJOUTER -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" id="addForm" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-plus-circle me-2 text-primary"></i>Ajouter un produit
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Référence <span class="text-danger">*</span></label>
                            <input type="text" name="reference" id="add_reference" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Libellé <span class="text-danger">*</span></label>
                            <input type="text" name="libelle" id="add_libelle" class="form-control" required>
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Catégorie</label>
                            <select name="categorie_id" class="form-select">
                                <option value="">-- Sélectionner --</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Fournisseur</label>
                            <select name="fournisseur_id" class="form-select">
                                <option value="">-- Sélectionner --</option>
                                <?php foreach ($fournisseurs as $f): ?>
                                    <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Prix unitaire (€) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="prix_unitaire" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Seuil d'alerte</label>
                            <input type="number" name="seuil_alerte" class="form-control" value="5">
                        </div>
                    </div>
                    
                    <hr>
                    <h6 class="mb-3"><i class="fas fa-image me-2"></i>Image du produit</h6>
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <input type="file" name="image" id="product_image" class="form-control" accept="image/*">
                            <small class="text-muted">Ou laissez vide pour télécharger automatiquement</small>
                        </div>
                        <div class="col-md-4 mb-3">
                            <button type="button" class="btn btn-outline-primary w-100" onclick="autoFetchImage()">
                                <i class="fas fa-download me-1"></i>Récupérer image auto
                            </button>
                        </div>
                    </div>
                    <div id="image_preview_container" class="mt-2" style="display: none;">
                        <label class="form-label">Aperçu :</label>
                        <div class="border rounded p-2 text-center">
                            <img id="image_preview" src="" class="img-thumbnail" style="max-height: 150px;">
                            <input type="hidden" name="image_url" id="image_url">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Ajouter</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal MODIFIER -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" id="editForm" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-edit me-2 text-warning"></i>Modifier le produit
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Référence <span class="text-danger">*</span></label>
                            <input type="text" name="reference" id="edit_reference" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Libellé <span class="text-danger">*</span></label>
                            <input type="text" name="libelle" id="edit_libelle" class="form-control" required>
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" id="edit_description" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Catégorie</label>
                            <select name="categorie_id" id="edit_categorie_id" class="form-select">
                                <option value="">-- Sélectionner --</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Fournisseur</label>
                            <select name="fournisseur_id" id="edit_fournisseur_id" class="form-select">
                                <option value="">-- Sélectionner --</option>
                                <?php foreach ($fournisseurs as $f): ?>
                                    <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Prix unitaire (€) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="prix_unitaire" id="edit_prix_unitaire" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Seuil d'alerte</label>
                            <input type="number" name="seuil_alerte" id="edit_seuil_alerte" class="form-control">
                        </div>
                        <div class="col-12 mb-3">
                            <div class="form-check">
                                <input type="checkbox" name="actif" id="edit_actif" class="form-check-input" value="1">
                                <label class="form-check-label">Produit actif</label>
                            </div>
                        </div>
                    </div>
                    
                    <hr>
                    <h6 class="mb-3"><i class="fas fa-image me-2"></i>Image du produit</h6>
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <input type="file" name="image" id="edit_product_image" class="form-control" accept="image/*">
                            <small class="text-muted">Laissez vide pour conserver l'image actuelle</small>
                        </div>
                        <div class="col-md-4 mb-3">
                            <button type="button" class="btn btn-outline-primary w-100" onclick="autoFetchImageEdit()">
                                <i class="fas fa-download me-1"></i>Récupérer image auto
                            </button>
                        </div>
                    </div>
                    <div id="edit_image_preview_container" class="mt-2" style="display: none;">
                        <label class="form-label">Aperçu :</label>
                        <div class="border rounded p-2 text-center">
                            <img id="edit_image_preview" src="" class="img-thumbnail" style="max-height: 150px;">
                            <input type="hidden" name="image_url" id="edit_image_url">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal VISUALISATION -->
<div class="modal fade" id="viewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-box me-2 text-primary"></i>Détails du produit
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="viewModalBody">
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Chargement...</span>
                    </div>
                    <p class="mt-2">Chargement des détails...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal CONFIRMATION TOGGLE -->
<div class="modal fade" id="toggleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="toggleForm">
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="produit_id" id="toggle_produit_id">
                <input type="hidden" name="new_actif" id="toggle_new_actif">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-exchange-alt me-2 text-warning"></i>Changer le statut
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p id="toggle_message">Êtes-vous sûr de vouloir changer le statut de ce produit ?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-warning">Confirmer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal CONFIRMATION SUPPRESSION -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="produit_id" id="delete_produit_id">
                <div class="modal-header">
                    <h5 class="modal-title text-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>Confirmer la suppression
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Êtes-vous sûr de vouloir supprimer ce produit ?</p>
                    <p class="text-danger mb-0"><small>Cette action est irréversible.</small></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-danger">Supprimer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    let addModal, editModal, viewModal, deleteModal, toggleModal;
    
    document.addEventListener('DOMContentLoaded', function() {
        addModal = new bootstrap.Modal(document.getElementById('addModal'));
        editModal = new bootstrap.Modal(document.getElementById('editModal'));
        viewModal = new bootstrap.Modal(document.getElementById('viewModal'));
        deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
        toggleModal = new bootstrap.Modal(document.getElementById('toggleModal'));
    });
    
    function openAddModal() {
        document.getElementById('addForm').reset();
        document.getElementById('image_preview_container').style.display = 'none';
        document.getElementById('image_url').value = '';
        addModal.show();
    }
    
    function editProduit(id) {
        fetch('?get_produit=' + id)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    alert('Erreur: ' + data.error);
                    return;
                }
                
                document.getElementById('edit_id').value = data.id;
                document.getElementById('edit_reference').value = data.reference || '';
                document.getElementById('edit_libelle').value = data.libelle || '';
                document.getElementById('edit_description').value = data.description || '';
                document.getElementById('edit_categorie_id').value = data.categorie_id || '';
                document.getElementById('edit_fournisseur_id').value = data.fournisseur_id || '';
                document.getElementById('edit_prix_unitaire').value = data.prix_unitaire || 0;
                document.getElementById('edit_seuil_alerte').value = data.seuil_alerte || 5;
                document.getElementById('edit_actif').checked = data.actif == 1;
                document.getElementById('edit_image_preview_container').style.display = 'none';
                document.getElementById('edit_image_url').value = '';
                editModal.show();
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('Erreur lors du chargement des données');
            });
    }
    
    function viewProduit(id) {
        const modalBody = document.getElementById('viewModalBody');
        modalBody.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary"></div><p class="mt-2">Chargement...</p></div>';
        viewModal.show();
        
        fetch('?get_produit=' + id)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    modalBody.innerHTML = '<div class="alert alert-danger">Erreur: ' + data.error + '</div>';
                    return;
                }
                
                let imagePath = '../uploads/produits/' + data.reference + '.jpg';
                let imageHtml = '';
                
                fetch(imagePath, { method: 'HEAD' })
                    .then(response => {
                        if (response.ok) {
                            imageHtml = '<div class="detail-row"><div class="detail-label">Image:</div><div class="detail-value"><img src="' + imagePath + '" style="max-height: 150px; border-radius: 8px;"></div></div>';
                        }
                        let html = `
                            <div class="mb-4">
                                <h6 class="mb-3">Informations générales</h6>
                                ${imageHtml}
                                <div class="detail-row"><div class="detail-label">ID Produit:</div><div class="detail-value">#${data.id}</div></div>
                                <div class="detail-row"><div class="detail-label">Référence:</div><div class="detail-value"><code>${escapeHtml(data.reference || '-')}</code></div></div>
                                <div class="detail-row"><div class="detail-label">Libellé:</div><div class="detail-value"><strong>${escapeHtml(data.libelle || '-')}</strong></div></div>
                                <div class="detail-row"><div class="detail-label">Description:</div><div class="detail-value">${escapeHtml(data.description || '-')}</div></div>
                                <div class="detail-row"><div class="detail-label">Catégorie:</div><div class="detail-value">${escapeHtml(data.categorie_nom || '-')}</div></div>
                                <div class="detail-row"><div class="detail-label">Fournisseur:</div><div class="detail-value">${escapeHtml(data.fournisseur_nom || '-')}</div></div>
                            </div>
                            <h6 class="mb-3">Informations commerciales</h6>
                            <div class="detail-row"><div class="detail-label">Prix unitaire:</div><div class="detail-value">${parseFloat(data.prix_unitaire || 0).toFixed(2)} €</div></div>
                            <div class="detail-row"><div class="detail-label">Seuil d'alerte:</div><div class="detail-value">${data.seuil_alerte || 5} unités</div></div>
                            <h6 class="mb-3 mt-4">Statistiques de stock</h6>
                            <div class="detail-row"><div class="detail-label">Stock total:</div><div class="detail-value">${data.stock_total || 0} unités</div></div>
                            <div class="detail-row"><div class="detail-label">Statut:</div><div class="detail-value"><span class="${data.actif ? 'badge-actif' : 'badge-inactif'}">${data.actif ? 'Actif' : 'Inactif'}</span></div></div>
                        `;
                        modalBody.innerHTML = html;
                    });
            })
            .catch(error => {
                modalBody.innerHTML = '<div class="alert alert-danger">Erreur de chargement: ' + error.message + '</div>';
            });
    }
    
    function toggleProduit(id, actif) {
        document.getElementById('toggle_produit_id').value = id;
        document.getElementById('toggle_new_actif').value = actif ? 0 : 1;
        document.getElementById('toggle_message').innerHTML = actif ? 'Désactiver ce produit ?' : 'Activer ce produit ?';
        toggleModal.show();
    }
    
    function deleteProduit(id) {
        document.getElementById('delete_produit_id').value = id;
        deleteModal.show();
    }
    
    function autoFetchImage() {
        let productName = document.getElementById('add_libelle').value;
        if (!productName) {
            showNotification('Veuillez d\'abord saisir le nom du produit', 'warning');
            return;
        }
        
        const btn = event.target;
        const originalHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Recherche...';
        btn.disabled = true;
        
        fetch('?fetch_image=1&query=' + encodeURIComponent(productName))
            .then(response => response.json())
            .then(data => {
                if (data.success && data.image_url) {
                    document.getElementById('image_preview').src = data.image_url;
                    document.getElementById('image_preview_container').style.display = 'block';
                    document.getElementById('image_url').value = data.image_url;
                    showNotification('Image trouvée !', 'success');
                } else {
                    showNotification('Aucune image trouvée', 'warning');
                }
            })
            .catch(error => {
                showNotification('Erreur de récupération', 'danger');
            })
            .finally(() => {
                btn.innerHTML = originalHtml;
                btn.disabled = false;
            });
    }
    
    function autoFetchImageEdit() {
        let productName = document.getElementById('edit_libelle').value;
        if (!productName) {
            showNotification('Veuillez d\'abord saisir le nom du produit', 'warning');
            return;
        }
        
        const btn = event.target;
        const originalHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Recherche...';
        btn.disabled = true;
        
        fetch('?fetch_image=1&query=' + encodeURIComponent(productName))
            .then(response => response.json())
            .then(data => {
                if (data.success && data.image_url) {
                    document.getElementById('edit_image_preview').src = data.image_url;
                    document.getElementById('edit_image_preview_container').style.display = 'block';
                    document.getElementById('edit_image_url').value = data.image_url;
                    showNotification('Image trouvée !', 'success');
                } else {
                    showNotification('Aucune image trouvée', 'warning');
                }
            })
            .catch(error => {
                showNotification('Erreur de récupération', 'danger');
            })
            .finally(() => {
                btn.innerHTML = originalHtml;
                btn.disabled = false;
            });
    }
    
    function showNotification(message, type) {
        const notification = document.createElement('div');
        notification.className = `alert alert-${type} notification`;
        notification.innerHTML = message + '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        document.body.appendChild(notification);
        setTimeout(() => notification.remove(), 3000);
    }
    
    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/[&<>]/g, function(m) {
            if (m === '&') return '&amp;';
            if (m === '<') return '&lt;';
            if (m === '>') return '&gt;';
            return m;
        });
    }
</script>
</body>
</html>