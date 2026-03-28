<?php
// gestionnaire/commandes.php - Gestion des commandes (CORRIGÉ AVEC MODALES)
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('GESTIONNAIRE');

$message = '';
$error = '';

// ========== AJOUTER COMMANDE ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $client_id = intval($_POST['client_id'] ?? 0);
    $entrepot_id = intval($_POST['entrepot_id'] ?? 0);
    $date_commande = $_POST['date_commande'] ?? date('Y-m-d');
    $notes = trim($_POST['notes'] ?? '');
    $produits = $_POST['produits'] ?? [];
    $quantites = $_POST['quantites'] ?? [];
    
    if ($client_id <= 0 || $entrepot_id <= 0 || empty($produits)) {
        $error = "Veuillez remplir tous les champs obligatoires";
    } else {
        try {
            $ref = 'CMD-' . date('Ymd') . '-' . rand(1000, 9999);
            $total = 0;
            
            $stmt = $pdo->prepare("INSERT INTO commandes (reference, client_id, entrepot_id, date_commande, statut, notes, total_ht, total_ttc, created_by, created_at) VALUES (?, ?, ?, ?, 'brouillon', ?, 0, 0, ?, NOW())");
            $stmt->execute([$ref, $client_id, $entrepot_id, $date_commande, $notes, $_SESSION['user_id']]);
            $commande_id = $pdo->lastInsertId();
            
            foreach ($produits as $i => $produit_id) {
                if ($produit_id > 0 && $quantites[$i] > 0) {
                    $stmt = $pdo->prepare("SELECT prix_unitaire FROM produits WHERE id = ?");
                    $stmt->execute([$produit_id]);
                    $prix = $stmt->fetchColumn();
                    $total_ligne = $prix * $quantites[$i];
                    $total += $total_ligne;
                    
                    $stmt = $pdo->prepare("INSERT INTO lignes_commande (commande_id, produit_id, quantite, prix_unitaire, total_ligne) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([$commande_id, $produit_id, $quantites[$i], $prix, $total_ligne]);
                }
            }
            
            $stmt = $pdo->prepare("UPDATE commandes SET total_ht = ?, total_ttc = ? WHERE id = ?");
            $stmt->execute([$total, $total, $commande_id]);
            
            $_SESSION['message'] = "Commande créée avec succès";
            header('Location: commandes.php');
            exit();
        } catch (PDOException $e) {
            $error = "Erreur: " . $e->getMessage();
        }
    }
}

// ========== MODIFIER COMMANDE ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $commande_id = intval($_POST['commande_id'] ?? 0);
    $client_id = intval($_POST['client_id'] ?? 0);
    $entrepot_id = intval($_POST['entrepot_id'] ?? 0);
    $date_commande = $_POST['date_commande'] ?? date('Y-m-d');
    $notes = trim($_POST['notes'] ?? '');
    $produits = $_POST['produits'] ?? [];
    $quantites = $_POST['quantites'] ?? [];
    
    if ($commande_id <= 0 || $client_id <= 0 || $entrepot_id <= 0) {
        $error = "Veuillez remplir tous les champs obligatoires";
    } else {
        try {
            // Vérifier que la commande est en brouillon
            $stmt = $pdo->prepare("SELECT statut FROM commandes WHERE id = ?");
            $stmt->execute([$commande_id]);
            $statut = $stmt->fetchColumn();
            
            if ($statut !== 'brouillon') {
                $error = "Seules les commandes en brouillon peuvent être modifiées";
            } else {
                // Mettre à jour la commande
                $stmt = $pdo->prepare("UPDATE commandes SET client_id = ?, entrepot_id = ?, date_commande = ?, notes = ? WHERE id = ?");
                $stmt->execute([$client_id, $entrepot_id, $date_commande, $notes, $commande_id]);
                
                // Supprimer les anciennes lignes
                $stmt = $pdo->prepare("DELETE FROM lignes_commande WHERE commande_id = ?");
                $stmt->execute([$commande_id]);
                
                // Ajouter les nouvelles lignes
                $total = 0;
                foreach ($produits as $i => $produit_id) {
                    if ($produit_id > 0 && $quantites[$i] > 0) {
                        $stmt = $pdo->prepare("SELECT prix_unitaire FROM produits WHERE id = ?");
                        $stmt->execute([$produit_id]);
                        $prix = $stmt->fetchColumn();
                        $total_ligne = $prix * $quantites[$i];
                        $total += $total_ligne;
                        
                        $stmt = $pdo->prepare("INSERT INTO lignes_commande (commande_id, produit_id, quantite, prix_unitaire, total_ligne) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([$commande_id, $produit_id, $quantites[$i], $prix, $total_ligne]);
                    }
                }
                
                $stmt = $pdo->prepare("UPDATE commandes SET total_ht = ?, total_ttc = ? WHERE id = ?");
                $stmt->execute([$total, $total, $commande_id]);
                
                $_SESSION['message'] = "Commande modifiée avec succès";
                header('Location: commandes.php');
                exit();
            }
        } catch (PDOException $e) {
            $error = "Erreur: " . $e->getMessage();
        }
    }
}

// ========== CHANGER STATUT ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $id = intval($_POST['commande_id'] ?? 0);
    $new_statut = $_POST['new_statut'] ?? '';
    
    if ($id <= 0 || empty($new_statut)) {
        $error = "Paramètres invalides";
    } else {
        try {
            // Vérifier le statut actuel
            $stmt = $pdo->prepare("SELECT statut FROM commandes WHERE id = ?");
            $stmt->execute([$id]);
            $current_statut = $stmt->fetchColumn();
            
            // Logique de changement de statut
            $allowed_transitions = [
                'brouillon' => ['confirmee'],
                'confirmee' => ['preparation', 'livree'],
                'preparation' => ['livree'],
                'livree' => []
            ];
            
            if (in_array($new_statut, $allowed_transitions[$current_statut] ?? [])) {
                $stmt = $pdo->prepare("UPDATE commandes SET statut = ? WHERE id = ?");
                $stmt->execute([$new_statut, $id]);
                $_SESSION['message'] = "Commande " . getStatusLabel($new_statut) . " avec succès";
            } else {
                $error = "Transition de statut non autorisée";
            }
            
            header('Location: commandes.php');
            exit();
        } catch (PDOException $e) {
            $error = "Erreur lors du changement de statut";
        }
    }
}

// ========== SUPPRIMER COMMANDE ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = intval($_POST['commande_id'] ?? 0);
    
    if ($id <= 0) {
        $error = "ID de commande invalide";
    } else {
        try {
            // Vérifier que la commande est en brouillon
            $stmt = $pdo->prepare("SELECT statut FROM commandes WHERE id = ?");
            $stmt->execute([$id]);
            $statut = $stmt->fetchColumn();
            
            if ($statut !== 'brouillon') {
                $error = "Seules les commandes en brouillon peuvent être supprimées";
            } else {
                $stmt = $pdo->prepare("DELETE FROM lignes_commande WHERE commande_id = ?");
                $stmt->execute([$id]);
                $stmt = $pdo->prepare("DELETE FROM commandes WHERE id = ?");
                $stmt->execute([$id]);
                $_SESSION['message'] = "Commande supprimée avec succès";
            }
            header('Location: commandes.php');
            exit();
        } catch (PDOException $e) {
            $error = "Erreur lors de la suppression";
        }
    }
}

// Fonction helper pour les labels de statut
function getStatusLabel($statut) {
    $labels = [
        'brouillon' => 'Brouillon',
        'confirmee' => 'Confirmée',
        'preparation' => 'En préparation',
        'livree' => 'Livrée'
    ];
    return $labels[$statut] ?? $statut;
}

if (isset($_SESSION['message'])) { 
    $message = $_SESSION['message']; 
    unset($_SESSION['message']); 
}

// Récupérer les commandes
$commandes = [];
try {
    $stmt = $pdo->query("SELECT c.*, cl.nom as client_nom, cl.prenom as client_prenom, cl.email as client_email, cl.telephone as client_telephone, e.nom as entrepot_nom FROM commandes c LEFT JOIN clients cl ON c.client_id = cl.id LEFT JOIN entrepots e ON c.entrepot_id = e.id ORDER BY c.created_at DESC");
    $commandes = $stmt->fetchAll();
} catch (PDOException $e) { 
    $commandes = []; 
}

// Récupérer les clients
$clients = [];
try {
    $stmt = $pdo->query("SELECT id, nom, prenom FROM clients WHERE actif = 1 ORDER BY nom");
    $clients = $stmt->fetchAll();
} catch (PDOException $e) { 
    $clients = []; 
}

// Récupérer les entrepôts
$entrepots = [];
try {
    $stmt = $pdo->query("SELECT id, nom FROM entrepots WHERE actif = 1 ORDER BY nom");
    $entrepots = $stmt->fetchAll();
} catch (PDOException $e) { 
    $entrepots = []; 
}

// Récupérer les produits
$produits = [];
try {
    $stmt = $pdo->query("SELECT id, reference, libelle as nom, prix_unitaire FROM produits WHERE actif = 1 ORDER BY libelle");
    $produits = $stmt->fetchAll();
} catch (PDOException $e) { 
    $produits = [];
    $error = "Erreur chargement produits: " . $e->getMessage();
}

// Récupérer une commande spécifique pour modification (AJAX)
if (isset($_GET['get_commande']) && is_numeric($_GET['get_commande'])) {
    $commande_id = intval($_GET['get_commande']);
    try {
        $stmt = $pdo->prepare("SELECT * FROM commandes WHERE id = ?");
        $stmt->execute([$commande_id]);
        $commande = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $stmt = $pdo->prepare("SELECT lc.*, p.reference, p.libelle as nom FROM lignes_commande lc LEFT JOIN produits p ON lc.produit_id = p.id WHERE lc.commande_id = ?");
        $stmt->execute([$commande_id]);
        $lignes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        header('Content-Type: application/json');
        echo json_encode(['commande' => $commande, 'lignes' => $lignes]);
        exit();
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['error' => $e->getMessage()]);
        exit();
    }
}

// Récupérer les détails d'une commande pour visualisation (AJAX)
if (isset($_GET['view_commande']) && is_numeric($_GET['view_commande'])) {
    $commande_id = intval($_GET['view_commande']);
    try {
        $stmt = $pdo->prepare("SELECT c.*, cl.nom as client_nom, cl.prenom as client_prenom, cl.email as client_email, cl.telephone as client_telephone, e.nom as entrepot_nom FROM commandes c LEFT JOIN clients cl ON c.client_id = cl.id LEFT JOIN entrepots e ON c.entrepot_id = e.id WHERE c.id = ?");
        $stmt->execute([$commande_id]);
        $commande = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $stmt = $pdo->prepare("SELECT lc.*, p.reference, p.libelle as nom FROM lignes_commande lc LEFT JOIN produits p ON lc.produit_id = p.id WHERE lc.commande_id = ?");
        $stmt->execute([$commande_id]);
        $lignes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        header('Content-Type: application/json');
        echo json_encode(['commande' => $commande, 'lignes' => $lignes]);
        exit();
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['error' => $e->getMessage()]);
        exit();
    }
}

// Statistiques
$total = count($commandes);
$brouillon = $confirmee = $preparation = $livree = 0;
foreach ($commandes as $c) {
    if ($c['statut'] == 'brouillon') $brouillon++;
    elseif ($c['statut'] == 'confirmee') $confirmee++;
    elseif ($c['statut'] == 'preparation') $preparation++;
    elseif ($c['statut'] == 'livree') $livree++;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Commandes - Gestionnaire</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* ==================== RESET & VARIABLES ==================== */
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
        
        /* ==================== SIDEBAR ==================== */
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
        
        /* ==================== MAIN CONTENT ==================== */
        .main-content { 
            margin-left: 260px; 
            padding: 30px; 
            min-height: 100vh;
        }
        
        /* ==================== BOUTONS ==================== */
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
        
        /* ==================== STATS GRID ==================== */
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
        
        .stat-value.text-secondary { color: #6c757d; }
        .stat-value.text-primary { color: #3498db; }
        .stat-value.text-warning { color: #f39c12; }
        .stat-value.text-success { color: #27ae60; }
        
        /* ==================== BADGES ==================== */
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }
        
        .badge-brouillon { 
            background: #e2e8f0; 
            color: #475569; 
        }
        
        .badge-confirmee { 
            background: #dbeafe; 
            color: #1e40af; 
        }
        
        .badge-preparation { 
            background: #fef3c7; 
            color: #b45309; 
        }
        
        .badge-livree { 
            background: #dcfce7; 
            color: #166534; 
        }
        
        /* ==================== CARD ==================== */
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
        
        /* ==================== TABLE ==================== */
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
        
        /* ==================== ALERTS ==================== */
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
        
        /* ==================== BUTTONS ACTIONS ==================== */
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
        
        .btn-outline-success {
            border: 1px solid #27ae60;
            color: #27ae60;
            background: transparent;
        }
        
        .btn-outline-success:hover {
            background: #27ae60;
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
        
        /* ==================== MODAL ==================== */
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
        
        .produit-row {
            background: #f8fafc;
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 10px;
        }
        
        .detail-row {
            display: flex;
            padding: 8px 0;
            border-bottom: 1px solid #e9ecef;
        }
        
        .detail-label {
            width: 120px;
            font-weight: 600;
            color: #4a5568;
        }
        
        .detail-value {
            flex: 1;
            color: #2c3e50;
        }
        
        /* ==================== RESPONSIVE ==================== */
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
        <li><a href="produits.php"><i class="fas fa-box"></i> Produits</a></li>
        <li><a href="stocks.php"><i class="fas fa-chart-line"></i> Stocks</a></li>
        <li><a href="receptions.php"><i class="fas fa-truck-loading"></i> Réceptions</a></li>
        <li><a href="commandes.php" class="active"><i class="fas fa-shopping-cart"></i> Commandes</a></li>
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
        <h1><i class="fas fa-shopping-cart me-2" style="color: #3498db;"></i>Gestion des Commandes</h1>
        <button class="btn-add" onclick="openAddModal()">
            <i class="fas fa-plus me-2"></i>Nouvelle commande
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
            <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-value"><?= $total ?></div>
            <div class="text-muted">Total commandes</div>
        </div>
        <div class="stat-card">
            <div class="stat-value text-secondary"><?= $brouillon ?></div>
            <div class="text-muted">Brouillons</div>
        </div>
        <div class="stat-card">
            <div class="stat-value text-primary"><?= $confirmee ?></div>
            <div class="text-muted">Confirmées</div>
        </div>
        <div class="stat-card">
            <div class="stat-value text-warning"><?= $preparation ?></div>
            <div class="text-muted">En préparation</div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h5><i class="fas fa-list me-2"></i>Liste des commandes</h5>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Client</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($commandes)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                <i class="fas fa-shopping-cart fa-2x mb-2 d-block"></i>
                                Aucune commande trouvée
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($commandes as $c): 
                            $badge_class = match($c['statut']) { 
                                'brouillon' => 'badge-brouillon', 
                                'confirmee' => 'badge-confirmee', 
                                'preparation' => 'badge-preparation', 
                                'livree' => 'badge-livree', 
                                default => 'badge-brouillon' 
                            };
                        ?>
                        <tr>
                            <td><code><?= htmlspecialchars($c['reference']) ?></code></td>
                            <td>
                                <strong><?= htmlspecialchars($c['client_nom'] ?? '-') ?></strong>
                                <?php if (!empty($c['client_prenom'])): ?>
                                    <?= htmlspecialchars($c['client_prenom']) ?>
                                <?php endif; ?>
                            </td>
                            <td><?= date('d/m/Y', strtotime($c['date_commande'])) ?></td>
                            <td class="fw-bold"><?= number_format($c['total_ttc'], 2) ?> €</td>
                            <td>
                                <span class="badge <?= $badge_class ?>">
                                    <?= ucfirst($c['statut']) ?>
                                </span>
                            </td>
                            <td class="actions">
                                <button class="btn btn-sm btn-outline-primary" onclick="viewCommande(<?= $c['id'] ?>)" title="Voir détails">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <?php if ($c['statut'] == 'brouillon'): ?>
                                    <button class="btn btn-sm btn-outline-warning" onclick="editCommande(<?= $c['id'] ?>)" title="Modifier">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-success" onclick="confirmCommande(<?= $c['id'] ?>)" title="Confirmer">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger" onclick="deleteCommande(<?= $c['id'] ?>)" title="Supprimer">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                <?php elseif ($c['statut'] == 'confirmee'): ?>
                                    <button class="btn btn-sm btn-outline-warning" onclick="updateStatus(<?= $c['id'] ?>, 'preparation')" title="Passer en préparation">
                                        <i class="fas fa-boxes"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-success" onclick="updateStatus(<?= $c['id'] ?>, 'livree')" title="Marquer comme livrée">
                                        <i class="fas fa-truck"></i>
                                    </button>
                                <?php elseif ($c['statut'] == 'preparation'): ?>
                                    <button class="btn btn-sm btn-outline-success" onclick="updateStatus(<?= $c['id'] ?>, 'livree')" title="Marquer comme livrée">
                                        <i class="fas fa-check-double"></i>
                                    </button>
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

<!-- Modal AJOUTER -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" id="addForm">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-plus-circle me-2 text-primary"></i>Nouvelle commande
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Client <span class="text-danger">*</span></label>
                            <select name="client_id" class="form-select" required>
                                <option value="">-- Sélectionner un client --</option>
                                <?php foreach ($clients as $cl): ?>
                                    <option value="<?= $cl['id'] ?>">
                                        <?= htmlspecialchars($cl['nom'] . ' ' . $cl['prenom']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Entrepôt <span class="text-danger">*</span></label>
                            <select name="entrepot_id" class="form-select" required>
                                <option value="">-- Sélectionner un entrepôt --</option>
                                <?php foreach ($entrepots as $e): ?>
                                    <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Date commande</label>
                            <input type="date" name="date_commande" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="Notes supplémentaires..."></textarea>
                        </div>
                    </div>
                    
                    <hr>
                    <h6 class="mb-3"><i class="fas fa-boxes me-2"></i>Produits commandés</h6>
                    <div id="produits_container_add">
                        <div class="row produit-row mb-2 align-items-center">
                            <div class="col-md-7">
                                <select name="produits[]" class="form-select">
                                    <option value="">-- Sélectionner un produit --</option>
                                    <?php foreach ($produits as $p): ?>
                                        <option value="<?= $p['id'] ?>">
                                            <?= htmlspecialchars($p['reference'] . ' - ' . $p['nom']) ?> (<?= number_format($p['prix_unitaire'], 2) ?> €)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <input type="number" name="quantites[]" class="form-control" placeholder="Quantité" min="1">
                            </div>
                            <div class="col-md-2">
                                <button type="button" class="btn btn-danger btn-sm w-100" onclick="removeProductRow(this)">
                                    <i class="fas fa-trash"></i> Supprimer
                                </button>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary mt-2" onclick="addProductRow('add')">
                        <i class="fas fa-plus me-1"></i>Ajouter un produit
                    </button>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Créer la commande</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal MODIFIER -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" id="editForm">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="commande_id" id="edit_commande_id">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-edit me-2 text-warning"></i>Modifier la commande
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Client <span class="text-danger">*</span></label>
                            <select name="client_id" id="edit_client_id" class="form-select" required>
                                <option value="">-- Sélectionner un client --</option>
                                <?php foreach ($clients as $cl): ?>
                                    <option value="<?= $cl['id'] ?>">
                                        <?= htmlspecialchars($cl['nom'] . ' ' . $cl['prenom']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Entrepôt <span class="text-danger">*</span></label>
                            <select name="entrepot_id" id="edit_entrepot_id" class="form-select" required>
                                <option value="">-- Sélectionner un entrepôt --</option>
                                <?php foreach ($entrepots as $e): ?>
                                    <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Date commande</label>
                            <input type="date" name="date_commande" id="edit_date_commande" class="form-control">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" id="edit_notes" class="form-control" rows="2" placeholder="Notes supplémentaires..."></textarea>
                        </div>
                    </div>
                    
                    <hr>
                    <h6 class="mb-3"><i class="fas fa-boxes me-2"></i>Produits commandés</h6>
                    <div id="produits_container_edit"></div>
                    <button type="button" class="btn btn-sm btn-outline-primary mt-2" onclick="addProductRow('edit')">
                        <i class="fas fa-plus me-1"></i>Ajouter un produit
                    </button>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-warning">Enregistrer les modifications</button>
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
                    <i class="fas fa-eye me-2 text-primary"></i>Détails de la commande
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

<!-- Modal CONFIRMATION SUPPRESSION -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="commande_id" id="delete_commande_id">
                <div class="modal-header">
                    <h5 class="modal-title text-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>Confirmer la suppression
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Êtes-vous sûr de vouloir supprimer cette commande ?</p>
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

<!-- Modal CHANGEMENT STATUT -->
<div class="modal fade" id="statusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="commande_id" id="status_commande_id">
                <input type="hidden" name="new_statut" id="status_new_statut">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-sync-alt me-2 text-primary"></i>Changer le statut
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Êtes-vous sûr de vouloir changer le statut de cette commande ?</p>
                    <p id="status_message"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Confirmer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Variables globales pour les modales
    let addModal, editModal, viewModal, deleteModal, statusModal;
    
    // Initialisation des modales
    document.addEventListener('DOMContentLoaded', function() {
        addModal = new bootstrap.Modal(document.getElementById('addModal'));
        editModal = new bootstrap.Modal(document.getElementById('editModal'));
        viewModal = new bootstrap.Modal(document.getElementById('viewModal'));
        deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
        statusModal = new bootstrap.Modal(document.getElementById('statusModal'));
    });
    
    // Ouvrir modal d'ajout
    function openAddModal() { 
        addModal.show(); 
    }
    
    // Ajouter une ligne de produit
    function addProductRow(type) {
        const container = document.getElementById(`produits_container_${type}`);
        const newRow = document.createElement('div');
        newRow.className = 'row produit-row mb-2 align-items-center';
        newRow.innerHTML = `
            <div class="col-md-7">
                <select name="produits[]" class="form-select">
                    <option value="">-- Sélectionner un produit --</option>
                    <?php foreach ($produits as $p): ?>
                        <option value="<?= $p['id'] ?>">
                            <?= htmlspecialchars($p['reference'] . ' - ' . $p['nom']) ?> (<?= number_format($p['prix_unitaire'], 2) ?> €)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <input type="number" name="quantites[]" class="form-control" placeholder="Quantité" min="1">
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-danger btn-sm w-100" onclick="removeProductRow(this)">
                    <i class="fas fa-trash"></i> Supprimer
                </button>
            </div>
        `;
        container.appendChild(newRow);
    }
    
    // Supprimer une ligne de produit
    function removeProductRow(btn) { 
        btn.closest('.produit-row').remove(); 
    }
    
    // Visualiser une commande
    function viewCommande(id) {
        const modalBody = document.getElementById('viewModalBody');
        modalBody.innerHTML = `
            <div class="text-center py-4">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Chargement...</span>
                </div>
                <p class="mt-2">Chargement des détails...</p>
            </div>
        `;
        viewModal.show();
        
        fetch(`?view_commande=${id}`)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    modalBody.innerHTML = `<div class="alert alert-danger">Erreur: ${data.error}</div>`;
                    return;
                }
                
                const commande = data.commande;
                const lignes = data.lignes;
                
                let html = `
                    <div class="mb-4">
                        <h6 class="mb-3">Informations générales</h6>
                        <div class="detail-row">
                            <div class="detail-label">Référence:</div>
                            <div class="detail-value"><code>${commande.reference}</code></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Client:</div>
                            <div class="detail-value"><strong>${commande.client_nom || '-'} ${commande.client_prenom || ''}</strong><br>
                            ${commande.client_email ? `📧 ${commande.client_email}<br>` : ''}
                            ${commande.client_telephone ? `📞 ${commande.client_telephone}` : ''}
                            </div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Entrepôt:</div>
                            <div class="detail-value">${commande.entrepot_nom || '-'}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Date commande:</div>
                            <div class="detail-value">${new Date(commande.date_commande).toLocaleDateString('fr-FR')}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Statut:</div>
                            <div class="detail-value">
                                <span class="badge ${getBadgeClass(commande.statut)}">
                                    ${getStatusLabel(commande.statut)}
                                </span>
                            </div>
                        </div>
                        ${commande.notes ? `
                        <div class="detail-row">
                            <div class="detail-label">Notes:</div>
                            <div class="detail-value">${commande.notes}</div>
                        </div>
                        ` : ''}
                    </div>
                    
                    <h6 class="mb-3">Produits commandés</h6>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Référence</th>
                                    <th>Produit</th>
                                    <th class="text-end">Quantité</th>
                                    <th class="text-end">Prix unitaire</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                `;
                
                let total = 0;
                lignes.forEach(ligne => {
                    total += parseFloat(ligne.total_ligne);
                    html += `
                        <tr>
                            <td><code>${ligne.reference || '-'}</code></td>
                            <td>${ligne.nom || '-'}</td>
                            <td class="text-end">${ligne.quantite}</td>
                            <td class="text-end">${parseFloat(ligne.prix_unitaire).toFixed(2)} €</td>
                            <td class="text-end fw-bold">${parseFloat(ligne.total_ligne).toFixed(2)} €</td>
                        </tr>
                    `;
                });
                
                html += `
                            </tbody>
                            <tfoot>
                                <tr class="table-active">
                                    <td colspan="4" class="text-end fw-bold">Total TTC:</td>
                                    <td class="text-end fw-bold">${total.toFixed(2)} €</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                `;
                
                modalBody.innerHTML = html;
            })
            .catch(error => {
                modalBody.innerHTML = `<div class="alert alert-danger">Erreur de chargement: ${error.message}</div>`;
            });
    }
    
    // Modifier une commande
    function editCommande(id) {
        const container = document.getElementById('produits_container_edit');
        container.innerHTML = '';
        
        editModal.show();
        
        fetch(`?get_commande=${id}`)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    alert('Erreur: ' + data.error);
                    editModal.hide();
                    return;
                }
                
                const commande = data.commande;
                const lignes = data.lignes;
                
                document.getElementById('edit_commande_id').value = commande.id;
                document.getElementById('edit_client_id').value = commande.client_id;
                document.getElementById('edit_entrepot_id').value = commande.entrepot_id;
                document.getElementById('edit_date_commande').value = commande.date_commande;
                document.getElementById('edit_notes').value = commande.notes || '';
                
                // Ajouter les lignes existantes
                lignes.forEach(ligne => {
                    addProductRowWithData('edit', ligne.produit_id, ligne.quantite);
                });
            })
            .catch(error => {
                alert('Erreur de chargement: ' + error.message);
                editModal.hide();
            });
    }
    
    // Ajouter une ligne de produit avec des données pré-remplies
    function addProductRowWithData(type, produit_id, quantite) {
        const container = document.getElementById(`produits_container_${type}`);
        const newRow = document.createElement('div');
        newRow.className = 'row produit-row mb-2 align-items-center';
        
        let options = '';
        <?php foreach ($produits as $p): ?>
            if (produit_id == <?= $p['id'] ?>) {
                options += `<option value="<?= $p['id'] ?>" selected>
                    <?= htmlspecialchars($p['reference'] . ' - ' . $p['nom']) ?> (<?= number_format($p['prix_unitaire'], 2) ?> €)
                </option>`;
            } else {
                options += `<option value="<?= $p['id'] ?>">
                    <?= htmlspecialchars($p['reference'] . ' - ' . $p['nom']) ?> (<?= number_format($p['prix_unitaire'], 2) ?> €)
                </option>`;
            }
        <?php endforeach; ?>
        
        newRow.innerHTML = `
            <div class="col-md-7">
                <select name="produits[]" class="form-select">
                    <option value="">-- Sélectionner un produit --</option>
                    ${options}
                </select>
            </div>
            <div class="col-md-3">
                <input type="number" name="quantites[]" class="form-control" placeholder="Quantité" min="1" value="${quantite}">
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-danger btn-sm w-100" onclick="removeProductRow(this)">
                    <i class="fas fa-trash"></i> Supprimer
                </button>
            </div>
        `;
        container.appendChild(newRow);
    }
    
    // Confirmer une commande
    function confirmCommande(id) {
        if (confirm('Confirmer cette commande ? Elle ne pourra plus être modifiée par la suite.')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="commande_id" value="${id}">
                <input type="hidden" name="new_statut" value="confirmee">
            `;
            document.body.appendChild(form);
            form.submit();
        }
    }
    
    // Changer le statut d'une commande
    function updateStatus(id, newStatut) {
        const statusMessages = {
            'preparation': 'Passer cette commande en préparation ?',
            'livree': 'Marquer cette commande comme livrée ?'
        };
        
        document.getElementById('status_commande_id').value = id;
        document.getElementById('status_new_statut').value = newStatut;
        document.getElementById('status_message').innerHTML = statusMessages[newStatut] || 'Changer le statut de cette commande ?';
        statusModal.show();
    }
    
    // Supprimer une commande
    function deleteCommande(id) {
        document.getElementById('delete_commande_id').value = id;
        deleteModal.show();
    }
    
    // Helper functions
    function getStatusLabel(statut) {
        const labels = {
            'brouillon': 'Brouillon',
            'confirmee': 'Confirmée',
            'preparation': 'En préparation',
            'livree': 'Livrée'
        };
        return labels[statut] || statut;
    }
    
    function getBadgeClass(statut) {
        const classes = {
            'brouillon': 'badge-brouillon',
            'confirmee': 'badge-confirmee',
            'preparation': 'badge-preparation',
            'livree': 'badge-livree'
        };
        return classes[statut] || 'badge-brouillon';
    }
</script>
</body>
</html>