<?php
// gestionnaire/zones.php - Gestion des zones d'entrepôt (CORRIGÉ AVEC MODALES)
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('GESTIONNAIRE');

$message = '';
$error = '';

// ========== AJOUTER ZONE ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $code = trim($_POST['code'] ?? '');
    $nom = trim($_POST['nom'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $type_zone = $_POST['type_zone'] ?? 'stockage';
    $entrepot_id = intval($_POST['entrepot_id'] ?? 0);
    $capacite = intval($_POST['capacite'] ?? 0);
    
    if (empty($code) || empty($nom) || $entrepot_id <= 0) {
        $error = "Le code, le nom et l'entrepôt sont requis";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM zones WHERE code = ?");
            $stmt->execute([$code]);
            if ($stmt->rowCount() > 0) {
                $error = "Ce code de zone existe déjà";
            } else {
                $stmt = $pdo->prepare("INSERT INTO zones (code, nom, description, type_zone, entrepot_id, capacite, actif, created_at) VALUES (?, ?, ?, ?, ?, ?, 1, NOW())");
                $stmt->execute([$code, $nom, $description, $type_zone, $entrepot_id, $capacite]);
                $_SESSION['message'] = "Zone ajoutée avec succès";
                header('Location: zones.php');
                exit();
            }
        } catch (PDOException $e) { 
            $error = "Erreur: " . $e->getMessage(); 
        }
    }
}

// ========== MODIFIER ZONE ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = intval($_POST['id'] ?? 0);
    $code = trim($_POST['code'] ?? '');
    $nom = trim($_POST['nom'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $type_zone = $_POST['type_zone'] ?? 'stockage';
    $entrepot_id = intval($_POST['entrepot_id'] ?? 0);
    $capacite = intval($_POST['capacite'] ?? 0);
    $actif = isset($_POST['actif']) ? 1 : 0;
    
    if ($id <= 0) {
        $error = "ID de zone invalide";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE zones SET code = ?, nom = ?, description = ?, type_zone = ?, entrepot_id = ?, capacite = ?, actif = ? WHERE id = ?");
            $stmt->execute([$code, $nom, $description, $type_zone, $entrepot_id, $capacite, $actif, $id]);
            $_SESSION['message'] = "Zone modifiée avec succès";
            header('Location: zones.php');
            exit();
        } catch (PDOException $e) { 
            $error = "Erreur lors de la modification"; 
        }
    }
}

// ========== SUPPRIMER ZONE ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = intval($_POST['zone_id'] ?? 0);
    
    if ($id <= 0) {
        $error = "ID de zone invalide";
    } else {
        try {
            // Vérifier si la zone a des emplacements
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM emplacements WHERE zone_id = ?");
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() > 0) {
                $error = "Impossible de supprimer cette zone car elle contient des emplacements";
            } else {
                $stmt = $pdo->prepare("DELETE FROM zones WHERE id = ?");
                $stmt->execute([$id]);
                $_SESSION['message'] = "Zone supprimée avec succès";
            }
            header('Location: zones.php');
            exit();
        } catch (PDOException $e) { 
            $error = "Erreur lors de la suppression"; 
        }
    }
}

// ========== ACTIVER/DÉSACTIVER ZONE ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle') {
    $id = intval($_POST['zone_id'] ?? 0);
    $new_actif = intval($_POST['new_actif'] ?? 0);
    
    if ($id <= 0) {
        $error = "ID de zone invalide";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE zones SET actif = ? WHERE id = ?");
            $stmt->execute([$new_actif, $id]);
            $_SESSION['message'] = "Zone " . ($new_actif ? "activée" : "désactivée") . " avec succès";
            header('Location: zones.php');
            exit();
        } catch (PDOException $e) { 
            $error = "Erreur lors du changement de statut"; 
        }
    }
}

// ========== VOIR ZONE (AJAX) ==========
if (isset($_GET['get_zone']) && is_numeric($_GET['get_zone'])) {
    $zone_id = intval($_GET['get_zone']);
    try {
        $stmt = $pdo->prepare("
            SELECT z.*, e.nom as entrepot_nom, 
                   (SELECT COUNT(*) FROM emplacements WHERE zone_id = z.id) as nb_emplacements 
            FROM zones z 
            LEFT JOIN entrepots e ON z.entrepot_id = e.id 
            WHERE z.id = ?
        ");
        $stmt->execute([$zone_id]);
        $zone = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Récupérer les emplacements de la zone
        $stmt = $pdo->prepare("SELECT * FROM emplacements WHERE zone_id = ? LIMIT 5");
        $stmt->execute([$zone_id]);
        $emplacements = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        header('Content-Type: application/json');
        echo json_encode(['zone' => $zone, 'emplacements' => $emplacements]);
        exit();
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['error' => $e->getMessage()]);
        exit();
    }
}

if (isset($_SESSION['message'])) { 
    $message = $_SESSION['message']; 
    unset($_SESSION['message']); 
}

// Récupérer toutes les zones
$zones = [];
try {
    $stmt = $pdo->query("
        SELECT z.*, e.nom as entrepot_nom, 
               (SELECT COUNT(*) FROM emplacements WHERE zone_id = z.id) as nb_emplacements 
        FROM zones z 
        LEFT JOIN entrepots e ON z.entrepot_id = e.id 
        ORDER BY z.created_at DESC
    ");
    $zones = $stmt->fetchAll();
} catch (PDOException $e) { 
    $zones = []; 
}

// Récupérer les entrepôts
$entrepots = [];
try {
    $stmt = $pdo->query("SELECT id, nom FROM entrepots WHERE actif = 1 ORDER BY nom");
    $entrepots = $stmt->fetchAll();
} catch (PDOException $e) { 
    $entrepots = []; 
}

// Statistiques
$total = count($zones);
$stockage = 0;
foreach ($zones as $z) { 
    if ($z['type_zone'] == 'stockage') $stockage++; 
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zones - Gestionnaire</title>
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
            font-family: 'Segoe UI', system-ui, sans-serif;
        }
        
        /* Sidebar */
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
            margin: 0;
            font-weight: 700;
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
        }
        
        .sidebar-footer {
            padding: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
            background: rgba(0,0,0,0.2);
            margin-top: auto;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 260px;
            padding: 30px;
            min-height: 100vh;
        }
        
        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .header h1 {
            font-size: 28px;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
        }
        
        /* Buttons */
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
        
        /* Stats Grid */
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
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }
        
        .stat-card h2 {
            font-size: 32px;
            font-weight: 800;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        /* Card Table */
        .card-table {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .card-header {
            padding: 20px 24px;
            border-bottom: 1px solid #e9ecef;
            background: white;
        }
        
        .card-header h5 {
            margin: 0;
            font-size: 18px;
            font-weight: 600;
            color: #2c3e50;
        }
        
        /* Table */
        .table-responsive {
            overflow-x: auto;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 0;
        }
        
        .table th {
            padding: 14px 16px;
            font-size: 12px;
            font-weight: 700;
            color: #4a5568;
            text-transform: uppercase;
            background: #f8fafc;
            border-bottom: 2px solid #e9ecef;
            text-align: left;
        }
        
        .table td {
            padding: 14px 16px;
            font-size: 13px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }
        
        .table tr:hover td {
            background: #f8fafc;
        }
        
        .badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }
        
        .badge-stockage {
            background: #e0e7ff;
            color: #4f46e5;
        }
        
        .badge-reception {
            background: #dcfce7;
            color: #166534;
        }
        
        .badge-preparation {
            background: #fef3c7;
            color: #b45309;
        }
        
        .badge-expedition {
            background: #fee2e2;
            color: #dc2626;
        }
        
        .badge-retour {
            background: #e9d5ff;
            color: #7e22ce;
        }
        
        .code {
            background: #f1f5f9;
            padding: 4px 8px;
            border-radius: 6px;
            font-family: monospace;
            font-size: 12px;
            font-weight: 500;
        }
        
        /* Actions buttons */
        .btn-actions {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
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
        
        /* Alerts */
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
        
        /* Modal */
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
            width: 130px;
            font-weight: 600;
            color: #4a5568;
        }
        
        .detail-value {
            flex: 1;
            color: #2c3e50;
        }
        
        .list-group-item {
            border-left: none;
            border-right: none;
            padding: 10px 0;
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
        }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-header">
        <h5><i class="fas fa-chart-line me-2"></i>Gestionnaire</h5>
        <small>WarehousePro</small>
    </div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php"><i class="fas fa-chart-pie"></i> Tableau de bord</a></li>
        <li><a href="produits.php"><i class="fas fa-box"></i> Produits</a></li>
        <li><a href="stocks.php"><i class="fas fa-chart-line"></i> Stocks</a></li>
        <li><a href="receptions.php"><i class="fas fa-truck-loading"></i> Réceptions</a></li>
        <li><a href="commandes.php"><i class="fas fa-shopping-cart"></i> Commandes</a></li>
        <li><a href="clients.php"><i class="fas fa-users"></i> Clients</a></li>
        <li><a href="fournisseurs.php"><i class="fas fa-building"></i> Fournisseurs</a></li>
        <li><a href="retours.php"><i class="fas fa-undo-alt"></i> Retours</a></li>
        <li><a href="zones.php" class="active"><i class="fas fa-layer-group"></i> Zones</a></li>
        <li><a href="emplacements.php"><i class="fas fa-map-marker-alt"></i> Emplacements</a></li>
        <li><a href="categories.php"><i class="fas fa-tags"></i> Catégories</a></li>
        <li><a href="inventaire.php"><i class="fas fa-clipboard-list"></i> Inventaire</a></li>
        <li><a href="transferts.php"><i class="fas fa-exchange-alt"></i> Transferts</a></li>
        <li><a href="alertes.php"><i class="fas fa-bell"></i> Alertes</a></li>
    </ul>
    <div class="sidebar-footer">
        <a href="../logout.php" class="text-white-50 text-decoration-none"><i class="fas fa-sign-out-alt me-2"></i> Déconnexion</a>
    </div>
</div>

<div class="main-content">
    <div class="header">
        <h1><i class="fas fa-layer-group me-2" style="color: #3498db;"></i>Gestion des Zones</h1>
        <button class="btn-add" onclick="openAddModal()"><i class="fas fa-plus me-2"></i>Nouvelle zone</button>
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
            <h2><?= $total ?></h2>
            <div class="text-muted">Total zones</div>
        </div>
        <div class="stat-card">
            <h2 class="text-primary"><?= $stockage ?></h2>
            <div class="text-muted">Stockage</div>
        </div>
        <div class="stat-card">
            <h2 class="text-warning"><?= $total - $stockage ?></h2>
            <div class="text-muted">Autres zones</div>
        </div>
    </div>
    
    <div class="card-table">
        <div class="card-header">
            <h5><i class="fas fa-list me-2 text-primary"></i>Liste des zones</h5>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    32
                        <th>Code</th>
                        <th>Nom</th>
                        <th>Entrepôt</th>
                        <th>Type</th>
                        <th>Emplacements</th>
                        <th>Capacité</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    32
                </thead>
                <tbody>
                    <?php foreach ($zones as $z): 
                        $type_class = match($z['type_zone']) {
                            'stockage' => 'badge-stockage',
                            'reception' => 'badge-reception',
                            'preparation' => 'badge-preparation',
                            'expedition' => 'badge-expedition',
                            'retour' => 'badge-retour',
                            default => 'badge-stockage'
                        };
                        $type_label = match($z['type_zone']) {
                            'stockage' => 'Stockage',
                            'reception' => 'Réception',
                            'preparation' => 'Préparation',
                            'expedition' => 'Expédition',
                            'retour' => 'Retour',
                            default => ucfirst($z['type_zone'])
                        };
                    ?>
                    <tr>
                        <td><code class="code"><?= htmlspecialchars($z['code']) ?></code></td>
                        <td><strong><?= htmlspecialchars($z['nom']) ?></strong><br><small class="text-muted"><?= htmlspecialchars($z['description'] ?? '') ?></small></td>
                        <td><?= htmlspecialchars($z['entrepot_nom'] ?? '-') ?></td>
                        <td><span class="badge <?= $type_class ?>"><?= $type_label ?></span></td>
                        <td><?= $z['nb_emplacements'] ?></td>
                        <td><?= number_format($z['capacite']) ?> unités</td>
                        <td>
                            <span class="badge <?= $z['actif'] ? 'bg-success' : 'bg-secondary' ?>">
                                <?= $z['actif'] ? 'Actif' : 'Inactif' ?>
                            </span>
                        </td>
                        <td class="btn-actions">
                            <button onclick="viewZone(<?= $z['id'] ?>)" class="btn btn-sm btn-outline-info" title="Voir détails">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button onclick="editZone(<?= htmlspecialchars(json_encode($z)) ?>)" class="btn btn-sm btn-outline-primary" title="Modifier">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button onclick="toggleZone(<?= $z['id'] ?>, <?= $z['actif'] ?>)" class="btn btn-sm btn-outline-warning" title="<?= $z['actif'] ? 'Désactiver' : 'Activer' ?>">
                                <i class="fas <?= $z['actif'] ? 'fa-ban' : 'fa-check' ?>"></i>
                            </button>
                            <button onclick="deleteZone(<?= $z['id'] ?>)" class="btn btn-sm btn-outline-danger" title="Supprimer">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal AJOUTER -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="addForm">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5><i class="fas fa-plus-circle me-2 text-primary"></i>Ajouter une zone</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Code *</label>
                        <input type="text" name="code" class="form-control" placeholder="ZONE-001" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nom *</label>
                        <input type="text" name="nom" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Entrepôt *</label>
                        <select name="entrepot_id" class="form-select" required>
                            <option value="">-- Sélectionner --</option>
                            <?php foreach ($entrepots as $e): ?>
                                <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Type de zone</label>
                        <select name="type_zone" class="form-select">
                            <option value="reception">Réception</option>
                            <option value="stockage">Stockage</option>
                            <option value="preparation">Préparation</option>
                            <option value="expedition">Expédition</option>
                            <option value="retour">Retour</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Capacité (unités)</label>
                        <input type="number" name="capacite" class="form-control" value="0">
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
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="editForm">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-header">
                    <h5><i class="fas fa-edit me-2 text-warning"></i>Modifier la zone</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Code *</label>
                        <input type="text" name="code" id="edit_code" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nom *</label>
                        <input type="text" name="nom" id="edit_nom" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Entrepôt</label>
                        <select name="entrepot_id" id="edit_entrepot_id" class="form-select">
                            <?php foreach ($entrepots as $e): ?>
                                <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Type de zone</label>
                        <select name="type_zone" id="edit_type" class="form-select">
                            <option value="reception">Réception</option>
                            <option value="stockage">Stockage</option>
                            <option value="preparation">Préparation</option>
                            <option value="expedition">Expédition</option>
                            <option value="retour">Retour</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Capacité</label>
                        <input type="number" name="capacite" id="edit_capacite" class="form-control">
                    </div>
                    <div class="form-check mt-3">
                        <input type="checkbox" name="actif" id="edit_actif" class="form-check-input" value="1">
                        <label class="form-check-label">Zone active</label>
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
                    <i class="fas fa-layer-group me-2 text-primary"></i>Détails de la zone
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
            <form method="POST">
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="zone_id" id="toggle_zone_id">
                <input type="hidden" name="new_actif" id="toggle_new_actif">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-exchange-alt me-2 text-warning"></i>Changer le statut
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p id="toggle_message">Êtes-vous sûr de vouloir changer le statut de cette zone ?</p>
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
                <input type="hidden" name="zone_id" id="delete_zone_id">
                <div class="modal-header">
                    <h5 class="modal-title text-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>Confirmer la suppression
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Êtes-vous sûr de vouloir supprimer cette zone ?</p>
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
    
    // Initialisation des modales
    document.addEventListener('DOMContentLoaded', function() {
        addModal = new bootstrap.Modal(document.getElementById('addModal'));
        editModal = new bootstrap.Modal(document.getElementById('editModal'));
        viewModal = new bootstrap.Modal(document.getElementById('viewModal'));
        deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
        toggleModal = new bootstrap.Modal(document.getElementById('toggleModal'));
    });
    
    function openAddModal() {
        addModal.show();
    }
    
    function editZone(zone) {
        document.getElementById('edit_id').value = zone.id;
        document.getElementById('edit_code').value = zone.code;
        document.getElementById('edit_nom').value = zone.nom;
        document.getElementById('edit_entrepot_id').value = zone.entrepot_id;
        document.getElementById('edit_type').value = zone.type_zone;
        document.getElementById('edit_description').value = zone.description || '';
        document.getElementById('edit_capacite').value = zone.capacite || 0;
        document.getElementById('edit_actif').checked = zone.actif == 1;
        editModal.show();
    }
    
    function viewZone(id) {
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
        
        fetch('?get_zone=' + id)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    modalBody.innerHTML = `<div class="alert alert-danger">Erreur: ${data.error}</div>`;
                    return;
                }
                
                const zone = data.zone;
                const emplacements = data.emplacements;
                
                let html = `
                    <div class="mb-4">
                        <h6 class="mb-3">Informations générales</h6>
                        <div class="detail-row">
                            <div class="detail-label">ID Zone:</div>
                            <div class="detail-value">#${zone.id}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Code:</div>
                            <div class="detail-value"><code>${escapeHtml(zone.code)}</code></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Nom:</div>
                            <div class="detail-value"><strong>${escapeHtml(zone.nom)}</strong></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Entrepôt:</div>
                            <div class="detail-value">${escapeHtml(zone.entrepot_nom || '-')}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Type:</div>
                            <div class="detail-value">
                                <span class="badge ${getTypeBadgeClass(zone.type_zone)}">
                                    ${getTypeLabel(zone.type_zone)}
                                </span>
                            </div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Capacité:</div>
                            <div class="detail-value">${zone.capacite || 0} unités</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Statut:</div>
                            <div class="detail-value">
                                <span class="badge ${zone.actif ? 'bg-success' : 'bg-secondary'}">
                                    ${zone.actif ? 'Actif' : 'Inactif'}
                                </span>
                            </div>
                        </div>
                        ${zone.description ? `
                        <div class="detail-row">
                            <div class="detail-label">Description:</div>
                            <div class="detail-value">${escapeHtml(zone.description)}</div>
                        </div>
                        ` : ''}
                    </div>
                    
                    <h6 class="mb-3">Statistiques</h6>
                    <div class="detail-row">
                        <div class="detail-label">Nombre d'emplacements:</div>
                        <div class="detail-value">${zone.nb_emplacements || 0}</div>
                    </div>
                `;
                
                if (emplacements && emplacements.length > 0) {
                    html += `
                        <h6 class="mb-3 mt-4">Emplacements (${emplacements.length})</h6>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Code</th>
                                        <th>Nom</th>
                                        <th>Type</th>
                                        <th>Statut</th>
                                    </tr>
                                </thead>
                                <tbody>
                    `;
                    
                    emplacements.forEach(emp => {
                        html += `
                            <tr>
                                <td><code>${escapeHtml(emp.code)}</code></td>
                                <td>${escapeHtml(emp.nom || '-')}</td>
                                <td>${emp.type_emplacement || '-'}</td>
                                <td><span class="badge bg-secondary">${emp.statut || 'libre'}</span></td>
                            </tr>
                        `;
                    });
                    
                    html += `
                                </tbody>
                            </table>
                        </div>
                    `;
                }
                
                modalBody.innerHTML = html;
            })
            .catch(error => {
                modalBody.innerHTML = `<div class="alert alert-danger">Erreur de chargement: ${error.message}</div>`;
            });
    }
    
    function toggleZone(id, actif) {
        document.getElementById('toggle_zone_id').value = id;
        document.getElementById('toggle_new_actif').value = actif ? 0 : 1;
        document.getElementById('toggle_message').innerHTML = actif ? 
            'Êtes-vous sûr de vouloir désactiver cette zone ?' : 
            'Êtes-vous sûr de vouloir activer cette zone ?';
        toggleModal.show();
    }
    
    function deleteZone(id) {
        document.getElementById('delete_zone_id').value = id;
        deleteModal.show();
    }
    
    function getTypeLabel(type) {
        const labels = {
            'stockage': 'Stockage',
            'reception': 'Réception',
            'preparation': 'Préparation',
            'expedition': 'Expédition',
            'retour': 'Retour'
        };
        return labels[type] || type;
    }
    
    function getTypeBadgeClass(type) {
        const classes = {
            'stockage': 'badge-stockage',
            'reception': 'badge-reception',
            'preparation': 'badge-preparation',
            'expedition': 'badge-expedition',
            'retour': 'badge-retour'
        };
        return classes[type] || 'badge-stockage';
    }
    
    function escapeHtml(str) {
        if (!str) return '';
        return str
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }
</script>
</body>
</html>