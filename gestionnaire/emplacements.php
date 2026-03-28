<?php
// gestionnaire/emplacements.php - Gestion des emplacements (CORRIGÉ)
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('GESTIONNAIRE');

$message = '';
$error = '';

// ========== AJOUTER EMPLACEMENT ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $code = trim($_POST['code'] ?? '');
    $nom = trim($_POST['nom'] ?? '');
    $zone_id = intval($_POST['zone_id'] ?? 0);
    $type_emplacement = $_POST['type_emplacement'] ?? 'etagere';
    $capacite_max = intval($_POST['capacite_max'] ?? 0);
    
    if (empty($code) || $zone_id <= 0) {
        $error = "Le code et la zone sont requis";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM emplacements WHERE code = ?");
            $stmt->execute([$code]);
            if ($stmt->rowCount() > 0) {
                $error = "Ce code d'emplacement existe déjà";
            } else {
                $stmt = $pdo->prepare("INSERT INTO emplacements (code, nom, zone_id, type_emplacement, capacite_max, statut, actif, created_at) VALUES (?, ?, ?, ?, ?, 'libre', 1, NOW())");
                $stmt->execute([$code, $nom, $zone_id, $type_emplacement, $capacite_max]);
                $_SESSION['message'] = "Emplacement ajouté avec succès";
                header('Location: emplacements.php');
                exit();
            }
        } catch (PDOException $e) { 
            $error = "Erreur: " . $e->getMessage(); 
        }
    }
}

// ========== MODIFIER EMPLACEMENT ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = intval($_POST['id'] ?? 0);
    $code = trim($_POST['code'] ?? '');
    $nom = trim($_POST['nom'] ?? '');
    $zone_id = intval($_POST['zone_id'] ?? 0);
    $type_emplacement = $_POST['type_emplacement'] ?? 'etagere';
    $capacite_max = intval($_POST['capacite_max'] ?? 0);
    $statut = $_POST['statut'] ?? 'libre';
    $actif = isset($_POST['actif']) ? 1 : 0;
    
    if ($id <= 0) {
        $error = "ID d'emplacement invalide";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE emplacements SET code = ?, nom = ?, zone_id = ?, type_emplacement = ?, capacite_max = ?, statut = ?, actif = ? WHERE id = ?");
            $result = $stmt->execute([$code, $nom, $zone_id, $type_emplacement, $capacite_max, $statut, $actif, $id]);
            
            if ($result) {
                $_SESSION['message'] = "Emplacement modifié avec succès";
                header('Location: emplacements.php');
                exit();
            } else {
                $error = "Erreur lors de la mise à jour";
            }
        } catch (PDOException $e) { 
            $error = "Erreur SQL: " . $e->getMessage(); 
        }
    }
}

// ========== SUPPRIMER EMPLACEMENT ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = intval($_POST['emplacement_id'] ?? 0);
    
    if ($id <= 0) {
        $error = "ID d'emplacement invalide";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM stocks WHERE emplacement_id = ?");
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() > 0) {
                $error = "Impossible de supprimer cet emplacement car il contient des stocks";
            } else {
                $stmt = $pdo->prepare("DELETE FROM emplacements WHERE id = ?");
                $stmt->execute([$id]);
                $_SESSION['message'] = "Emplacement supprimé avec succès";
            }
            header('Location: emplacements.php');
            exit();
        } catch (PDOException $e) { 
            $error = "Erreur lors de la suppression: " . $e->getMessage(); 
        }
    }
}

// ========== ACTIVER/DÉSACTIVER EMPLACEMENT ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle') {
    $id = intval($_POST['emplacement_id'] ?? 0);
    $new_actif = intval($_POST['new_actif'] ?? 0);
    
    if ($id <= 0) {
        $error = "ID d'emplacement invalide";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE emplacements SET actif = ? WHERE id = ?");
            $stmt->execute([$new_actif, $id]);
            $_SESSION['message'] = "Emplacement " . ($new_actif ? "activé" : "désactivé") . " avec succès";
            header('Location: emplacements.php');
            exit();
        } catch (PDOException $e) { 
            $error = "Erreur lors du changement de statut: " . $e->getMessage(); 
        }
    }
}

// ========== VOIR EMPLACEMENT (AJAX) ==========
if (isset($_GET['get_emplacement']) && is_numeric($_GET['get_emplacement'])) {
    $emplacement_id = intval($_GET['get_emplacement']);
    try {
        $stmt = $pdo->prepare("
            SELECT e.*, z.nom as zone_nom, z.code as zone_code,
                   (SELECT COUNT(*) FROM stocks WHERE emplacement_id = e.id) as nb_stocks
            FROM emplacements e 
            LEFT JOIN zones z ON e.zone_id = z.id 
            WHERE e.id = ?
        ");
        $stmt->execute([$emplacement_id]);
        $emplacement = $stmt->fetch(PDO::FETCH_ASSOC);
        
        header('Content-Type: application/json');
        echo json_encode($emplacement);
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

// Récupérer tous les emplacements
$emplacements = [];
try {
    $stmt = $pdo->query("
        SELECT e.*, z.nom as zone_nom, z.code as zone_code
        FROM emplacements e 
        LEFT JOIN zones z ON e.zone_id = z.id 
        ORDER BY e.id DESC
    ");
    $emplacements = $stmt->fetchAll();
} catch (PDOException $e) { 
    $emplacements = []; 
    $error = "Erreur chargement: " . $e->getMessage();
}

// Récupérer les zones
$zones = [];
try {
    $stmt = $pdo->query("SELECT id, nom, code FROM zones WHERE actif = 1 ORDER BY nom");
    $zones = $stmt->fetchAll();
} catch (PDOException $e) { 
    $zones = []; 
}

// Statistiques
$total = count($emplacements);
$actifs = 0;
$libres = 0;
$occupes = 0;
foreach ($emplacements as $e) { 
    if ($e['actif']) $actifs++;
    if ($e['statut'] == 'libre') $libres++;
    if ($e['statut'] == 'occupe') $occupes++;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emplacements - Gestionnaire</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { background: #f5f7fa; font-family: 'Segoe UI', system-ui, sans-serif; }
        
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
        }
        
        .sidebar-header { padding: 25px 20px; border-bottom: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.2); }
        .sidebar-header h5 { margin: 0; font-weight: 700; }
        .sidebar-menu { list-style: none; padding: 0; margin: 0; flex: 1; padding-bottom: 20px; }
        .sidebar-menu li a { display: block; padding: 12px 20px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s; font-size: 14px; }
        .sidebar-menu li a:hover, .sidebar-menu li a.active { background: rgba(255,255,255,0.1); color: white; border-left: 3px solid #3498db; }
        .sidebar-menu li a i { width: 25px; margin-right: 10px; }
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.2); margin-top: auto; }
        
        /* Main Content */
        .main-content { margin-left: 260px; padding: 30px; min-height: 100vh; }
        
        /* Header */
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 15px; }
        .header h1 { font-size: 28px; font-weight: 700; color: #0f172a; margin: 0; }
        
        /* Buttons */
        .btn-add { background: #3498db; color: white; border: none; padding: 10px 24px; border-radius: 8px; cursor: pointer; font-weight: 500; transition: all 0.3s; display: inline-flex; align-items: center; gap: 8px; }
        .btn-add:hover { background: #2980b9; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(52,152,219,0.3); }
        
        /* Stats Grid */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 16px; padding: 20px; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.1); }
        .stat-value { font-size: 32px; font-weight: 800; color: #2c3e50; margin-bottom: 5px; }
        .stat-label { font-size: 13px; color: #6c757d; }
        
        /* Card Table */
        .card-table { background: white; border-radius: 16px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .card-header { padding: 20px 24px; border-bottom: 1px solid #e9ecef; background: white; }
        .card-header h5 { margin: 0; font-size: 18px; font-weight: 600; color: #2c3e50; }
        
        /* Table */
        .table-responsive { overflow-x: auto; }
        .table { width: 100%; border-collapse: collapse; margin-bottom: 0; }
        .table th { padding: 14px 16px; font-size: 12px; font-weight: 700; color: #4a5568; text-transform: uppercase; background: #f8fafc; border-bottom: 2px solid #e9ecef; text-align: left; }
        .table td { padding: 14px 16px; font-size: 13px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        .table tr:hover td { background: #f8fafc; }
        
        .badge { padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-block; }
        .badge-libre { background: #d4edda; color: #155724; }
        .badge-occupe { background: #fef3c7; color: #b45309; }
        .badge-reserve { background: #dbeafe; color: #1e40af; }
        .badge-maintenance { background: #fee2e2; color: #dc2626; }
        .badge-zone { background: #e9ecef; color: #495057; }
        
        .code { background: #f1f5f9; padding: 4px 8px; border-radius: 6px; font-family: monospace; font-size: 12px; font-weight: 500; display: inline-block; }
        
        /* Actions buttons */
        .btn-actions { display: flex; gap: 5px; flex-wrap: wrap; }
        .btn-sm { padding: 4px 8px; font-size: 12px; border-radius: 6px; margin: 0 2px; cursor: pointer; transition: all 0.2s; }
        .btn-outline-info { border: 1px solid #17a2b8; color: #17a2b8; background: transparent; }
        .btn-outline-info:hover { background: #17a2b8; color: white; }
        .btn-outline-primary { border: 1px solid #3498db; color: #3498db; background: transparent; }
        .btn-outline-primary:hover { background: #3498db; color: white; }
        .btn-outline-warning { border: 1px solid #f39c12; color: #f39c12; background: transparent; }
        .btn-outline-warning:hover { background: #f39c12; color: white; }
        .btn-outline-danger { border: 1px solid #e74c3c; color: #e74c3c; background: transparent; }
        .btn-outline-danger:hover { background: #e74c3c; color: white; }
        
        /* Alerts */
        .alert { border-radius: 12px; padding: 12px 20px; margin-bottom: 20px; border: none; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-danger { background: #f8d7da; color: #721c24; }
        
        /* Modal */
        .modal-content { border-radius: 16px; border: none; }
        .modal-header { background: #f8fafc; border-bottom: 1px solid #e9ecef; padding: 20px 24px; }
        .modal-body { padding: 24px; max-height: 70vh; overflow-y: auto; }
        .modal-footer { border-top: 1px solid #e9ecef; padding: 16px 24px; }
        .form-label { font-weight: 500; font-size: 13px; margin-bottom: 6px; color: #4a5568; }
        .form-control, .form-select { border-radius: 8px; border: 1px solid #e2e8f0; padding: 8px 12px; font-size: 14px; }
        .form-control:focus, .form-select:focus { border-color: #3498db; box-shadow: 0 0 0 3px rgba(52,152,219,0.1); outline: none; }
        .detail-row { display: flex; padding: 8px 0; border-bottom: 1px solid #e9ecef; }
        .detail-label { width: 130px; font-weight: 600; color: #4a5568; }
        .detail-value { flex: 1; color: #2c3e50; }
        
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); transition: transform 0.3s; }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; padding: 20px; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 576px) { .stats-grid { grid-template-columns: 1fr; } }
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
        <li><a href="zones.php"><i class="fas fa-layer-group"></i> Zones</a></li>
        <li><a href="emplacements.php" class="active"><i class="fas fa-map-marker-alt"></i> Emplacements</a></li>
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
        <h1><i class="fas fa-map-marker-alt me-2" style="color: #3498db;"></i>Gestion des Emplacements</h1>
        <button class="btn-add" onclick="openAddModal()"><i class="fas fa-plus me-2"></i>Nouvel emplacement</button>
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
        <div class="stat-card"><div class="stat-value"><?= $total ?></div><div class="stat-label">Total emplacements</div></div>
        <div class="stat-card"><div class="stat-value text-success"><?= $actifs ?></div><div class="stat-label">Actifs</div></div>
        <div class="stat-card"><div class="stat-value text-info"><?= $libres ?></div><div class="stat-label">Libres</div></div>
        <div class="stat-card"><div class="stat-value text-warning"><?= $occupes ?></div><div class="stat-label">Occupés</div></div>
    </div>
    
    <div class="card-table">
        <div class="card-header">
            <h5><i class="fas fa-list me-2 text-primary"></i>Liste des emplacements</h5>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Nom</th>
                        <th>Zone</th>
                        <th>Type</th>
                        <th>Capacité</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($emplacements)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fas fa-map-marker-alt fa-3x mb-3 d-block"></i>
                                Aucun emplacement trouvé<br>
                                <small>Cliquez sur "Nouvel emplacement" pour en ajouter</small>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($emplacements as $e): 
                            $statut_class = match($e['statut']) {
                                'libre' => 'badge-libre',
                                'occupe' => 'badge-occupe',
                                'reserve' => 'badge-reserve',
                                'maintenance' => 'badge-maintenance',
                                default => 'badge-libre'
                            };
                            $statut_label = match($e['statut']) {
                                'libre' => 'Libre',
                                'occupe' => 'Occupé',
                                'reserve' => 'Réservé',
                                'maintenance' => 'Maintenance',
                                default => ucfirst($e['statut'])
                            };
                        ?>
                        <tr>
                            <td><span class="code"><?= htmlspecialchars($e['code']) ?></span></td>
                            <td>
                                <strong><?= htmlspecialchars($e['nom'] ?? '-') ?></strong>
                                <br><small class="text-muted">ID: #<?= $e['id'] ?></small>
                            </td>
                            <td>
                                <span class="badge badge-zone"><?= htmlspecialchars($e['zone_nom'] ?? '-') ?></span>
                                <br><small class="text-muted"><?= htmlspecialchars($e['zone_code'] ?? '') ?></small>
                            </td>
                            <td><?= ucfirst($e['type_emplacement']) ?></td>
                            <td><?= number_format($e['capacite_max']) ?> unités</td>
                            <td><span class="badge <?= $statut_class ?>"><?= $statut_label ?></span></td>
                            <td class="btn-actions">
                                <button onclick="viewEmplacement(<?= $e['id'] ?>)" class="btn btn-sm btn-outline-info" title="Voir détails">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button onclick="editEmplacement(<?= $e['id'] ?>)" class="btn btn-sm btn-outline-primary" title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button onclick="toggleEmplacement(<?= $e['id'] ?>, <?= $e['actif'] ?>)" class="btn btn-sm btn-outline-warning" title="<?= $e['actif'] ? 'Désactiver' : 'Activer' ?>">
                                    <i class="fas <?= $e['actif'] ? 'fa-ban' : 'fa-check' ?>"></i>
                                </button>
                                <button onclick="deleteEmplacement(<?= $e['id'] ?>)" class="btn btn-sm btn-outline-danger" title="Supprimer">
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
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5><i class="fas fa-plus-circle me-2 text-primary"></i>Ajouter un emplacement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Code *</label>
                        <input type="text" name="code" class="form-control" placeholder="Ex: A-01-01" required>
                        <small class="text-muted">Format: Allée-Étagère-Emplacement</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nom</label>
                        <input type="text" name="nom" class="form-control" placeholder="Ex: Allée A - Étagère 1">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Zone *</label>
                        <select name="zone_id" class="form-select" required>
                            <option value="">-- Sélectionner une zone --</option>
                            <?php foreach ($zones as $z): ?>
                                <option value="<?= $z['id'] ?>"><?= htmlspecialchars($z['nom'] . ' (' . $z['code'] . ')') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Type d'emplacement</label>
                        <select name="type_emplacement" class="form-select">
                            <option value="etagere">Étagère</option>
                            <option value="palette">Palette</option>
                            <option value="casier">Casier</option>
                            <option value="sol">Sol</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Capacité max (unités)</label>
                        <input type="number" name="capacite_max" class="form-control" value="50">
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
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-header">
                    <h5><i class="fas fa-edit me-2 text-warning"></i>Modifier l'emplacement</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Code *</label>
                        <input type="text" name="code" id="edit_code" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nom</label>
                        <input type="text" name="nom" id="edit_nom" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Zone</label>
                        <select name="zone_id" id="edit_zone_id" class="form-select">
                            <?php foreach ($zones as $z): ?>
                                <option value="<?= $z['id'] ?>"><?= htmlspecialchars($z['nom'] . ' (' . $z['code'] . ')') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Type d'emplacement</label>
                        <select name="type_emplacement" id="edit_type" class="form-select">
                            <option value="etagere">Étagère</option>
                            <option value="palette">Palette</option>
                            <option value="casier">Casier</option>
                            <option value="sol">Sol</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Capacité max</label>
                        <input type="number" name="capacite_max" id="edit_capacite" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Statut</label>
                        <select name="statut" id="edit_statut" class="form-select">
                            <option value="libre">Libre</option>
                            <option value="occupe">Occupé</option>
                            <option value="reserve">Réservé</option>
                            <option value="maintenance">Maintenance</option>
                        </select>
                    </div>
                    <div class="form-check mt-3">
                        <input type="checkbox" name="actif" id="edit_actif" class="form-check-input" value="1">
                        <label class="form-check-label">Emplacement actif</label>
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
                <h5 class="modal-title"><i class="fas fa-map-marker-alt me-2 text-primary"></i>Détails de l'emplacement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="viewModalBody">
                <div class="text-center py-4"><div class="spinner-border text-primary"></div><p class="mt-2">Chargement...</p></div>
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
                <input type="hidden" name="emplacement_id" id="toggle_emplacement_id">
                <input type="hidden" name="new_actif" id="toggle_new_actif">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-exchange-alt me-2 text-warning"></i>Changer le statut</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body"><p id="toggle_message">Êtes-vous sûr de vouloir changer le statut de cet emplacement ?</p></div>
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
                <input type="hidden" name="emplacement_id" id="delete_emplacement_id">
                <div class="modal-header">
                    <h5 class="modal-title text-danger"><i class="fas fa-exclamation-triangle me-2"></i>Confirmer la suppression</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Êtes-vous sûr de vouloir supprimer cet emplacement ?</p>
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
    
    function openAddModal() { addModal.show(); }
    
    function editEmplacement(id) {
        fetch('?get_emplacement=' + id)
            .then(response => response.json())
            .then(data => {
                if (data.error) { alert('Erreur: ' + data.error); return; }
                document.getElementById('edit_id').value = data.id;
                document.getElementById('edit_code').value = data.code;
                document.getElementById('edit_nom').value = data.nom || '';
                document.getElementById('edit_zone_id').value = data.zone_id;
                document.getElementById('edit_type').value = data.type_emplacement;
                document.getElementById('edit_capacite').value = data.capacite_max || 0;
                document.getElementById('edit_statut').value = data.statut || 'libre';
                document.getElementById('edit_actif').checked = data.actif == 1;
                editModal.show();
            })
            .catch(error => { console.error(error); alert('Erreur lors du chargement'); });
    }
    
    function viewEmplacement(id) {
        const modalBody = document.getElementById('viewModalBody');
        modalBody.innerHTML = `<div class="text-center py-4"><div class="spinner-border text-primary"></div><p class="mt-2">Chargement...</p></div>`;
        viewModal.show();
        
        fetch('?get_emplacement=' + id)
            .then(response => response.json())
            .then(data => {
                if (data.error) { modalBody.innerHTML = `<div class="alert alert-danger">Erreur: ${data.error}</div>`; return; }
                let html = `
                    <div class="mb-4"><h6 class="mb-3">Informations générales</h6>
                    <div class="detail-row"><div class="detail-label">Code:</div><div class="detail-value"><code>${escapeHtml(data.code)}</code></div></div>
                    <div class="detail-row"><div class="detail-label">Nom:</div><div class="detail-value">${escapeHtml(data.nom || '-')}</div></div>
                    <div class="detail-row"><div class="detail-label">Zone:</div><div class="detail-value">${escapeHtml(data.zone_nom || '-')} <small class="text-muted">(${escapeHtml(data.zone_code || '-')})</small></div></div>
                    <div class="detail-row"><div class="detail-label">Type:</div><div class="detail-value">${data.type_emplacement}</div></div></div>
                    <h6 class="mb-3">Capacité</h6>
                    <div class="detail-row"><div class="detail-label">Capacité max:</div><div class="detail-value">${data.capacite_max} unités</div></div>
                    <div class="detail-row"><div class="detail-label">Stock actuel:</div><div class="detail-value">${data.nb_stocks || 0} produits</div></div>
                    <div class="detail-row"><div class="detail-label">Taux d'occupation:</div><div class="detail-value">${data.capacite_max > 0 ? Math.round((data.nb_stocks || 0) / data.capacite_max * 100) : 0}%</div></div>
                    <h6 class="mb-3 mt-4">Statut</h6>
                    <div class="detail-row"><div class="detail-label">Statut:</div><div class="detail-value"><span class="badge ${getStatutClass(data.statut)}">${data.statut || 'libre'}</span></div></div>
                    <div class="detail-row"><div class="detail-label">Actif:</div><div class="detail-value">${data.actif ? 'Oui' : 'Non'}</div></div>`;
                modalBody.innerHTML = html;
            })
            .catch(error => { modalBody.innerHTML = `<div class="alert alert-danger">Erreur: ${error.message}</div>`; });
    }
    
    function toggleEmplacement(id, actif) {
        document.getElementById('toggle_emplacement_id').value = id;
        document.getElementById('toggle_new_actif').value = actif ? 0 : 1;
        document.getElementById('toggle_message').innerHTML = actif ? 'Désactiver cet emplacement ?' : 'Activer cet emplacement ?';
        toggleModal.show();
    }
    
    function deleteEmplacement(id) {
        document.getElementById('delete_emplacement_id').value = id;
        deleteModal.show();
    }
    
    function getStatutClass(statut) {
        const classes = { 'libre': 'badge-libre', 'occupe': 'badge-occupe', 'reserve': 'badge-reserve', 'maintenance': 'badge-maintenance' };
        return classes[statut] || 'badge-libre';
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