<?php
// gestionnaire/categories.php - Gestion des catégories (CORRIGÉ AVEC MODALES)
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

// ========== AJOUTER CATÉGORIE ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $nom = trim($_POST['nom'] ?? '');
    $description = trim($_POST['description'] ?? '');
    
    if (empty($nom)) {
        $error = "Le nom de la catégorie est requis";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM categories WHERE nom = ?");
            $stmt->execute([$nom]);
            if ($stmt->rowCount() > 0) {
                $error = "Cette catégorie existe déjà";
            } else {
                $stmt = $pdo->prepare("INSERT INTO categories (nom, description, actif, created_at) VALUES (?, ?, 1, NOW())");
                $stmt->execute([$nom, $description]);
                $_SESSION['message'] = "Catégorie ajoutée avec succès";
                header('Location: categories.php');
                exit();
            }
        } catch (PDOException $e) {
            $error = "Erreur: " . $e->getMessage();
        }
    }
}

// ========== MODIFIER CATÉGORIE ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = intval($_POST['id'] ?? 0);
    $nom = trim($_POST['nom'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $actif = isset($_POST['actif']) ? 1 : 0;
    
    if ($id <= 0) {
        $error = "ID de catégorie invalide";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE categories SET nom = ?, description = ?, actif = ? WHERE id = ?");
            $stmt->execute([$nom, $description, $actif, $id]);
            $_SESSION['message'] = "Catégorie modifiée avec succès";
            header('Location: categories.php');
            exit();
        } catch (PDOException $e) {
            $error = "Erreur lors de la modification: " . $e->getMessage();
        }
    }
}

// ========== SUPPRIMER CATÉGORIE ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = intval($_POST['categorie_id'] ?? 0);
    
    if ($id <= 0) {
        $error = "ID de catégorie invalide";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM produits WHERE categorie_id = ?");
            $stmt->execute([$id]);
            if ($stmt->fetchColumn() > 0) {
                $error = "Impossible de supprimer cette catégorie car elle contient des produits";
            } else {
                $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
                $stmt->execute([$id]);
                $_SESSION['message'] = "Catégorie supprimée avec succès";
            }
            header('Location: categories.php');
            exit();
        } catch (PDOException $e) {
            $error = "Erreur lors de la suppression: " . $e->getMessage();
        }
    }
}

// ========== ACTIVER/DÉSACTIVER ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle') {
    $id = intval($_POST['categorie_id'] ?? 0);
    $new_actif = intval($_POST['new_actif'] ?? 0);
    
    if ($id <= 0) {
        $error = "ID de catégorie invalide";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE categories SET actif = ? WHERE id = ?");
            $stmt->execute([$new_actif, $id]);
            $_SESSION['message'] = "Catégorie " . ($new_actif ? "activée" : "désactivée") . " avec succès";
            header('Location: categories.php');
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

// Récupérer les catégories
$categories = [];
try {
    $stmt = $pdo->query("
        SELECT c.*, COUNT(p.id) as nb_produits 
        FROM categories c 
        LEFT JOIN produits p ON c.id = p.categorie_id 
        GROUP BY c.id 
        ORDER BY c.nom
    ");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) { 
    $categories = [];
    $error = "Erreur chargement: " . $e->getMessage();
}

// Récupérer une catégorie spécifique pour visualisation/modification (AJAX)
if (isset($_GET['get_categorie']) && is_numeric($_GET['get_categorie'])) {
    $categorie_id = intval($_GET['get_categorie']);
    try {
        $stmt = $pdo->prepare("
            SELECT c.*, COUNT(p.id) as nb_produits 
            FROM categories c 
            LEFT JOIN produits p ON c.id = p.categorie_id 
            WHERE c.id = ?
            GROUP BY c.id
        ");
        $stmt->execute([$categorie_id]);
        $categorie = $stmt->fetch(PDO::FETCH_ASSOC);
        
        header('Content-Type: application/json');
        echo json_encode($categorie);
        exit();
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['error' => $e->getMessage()]);
        exit();
    }
}

// Statistiques
$total = count($categories);
$actives = 0;
foreach ($categories as $c) { 
    if ($c['actif']) $actives++; 
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catégories - Gestionnaire</title>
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
        
        /* Main Content */
        .main-content { 
            margin-left: 260px; 
            padding: 30px; 
            min-height: 100vh;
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
        
        /* Card */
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
        
        /* Table */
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
        
        .badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }
        
        .badge-info {
            background: #e0e7ff;
            color: #4f46e5;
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
        
        .form-check-input {
            cursor: pointer;
        }
        
        .form-check-label {
            cursor: pointer;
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
        <li><a href="commandes.php"><i class="fas fa-shopping-cart"></i> Commandes</a></li>
        <li><a href="clients.php"><i class="fas fa-users"></i> Clients</a></li>
        <li><a href="fournisseurs.php"><i class="fas fa-building"></i> Fournisseurs</a></li>
        <li><a href="retours.php"><i class="fas fa-undo-alt"></i> Retours</a></li>
        <li><a href="zones.php"><i class="fas fa-layer-group"></i> Zones</a></li>
        <li><a href="emplacements.php"><i class="fas fa-map-marker-alt"></i> Emplacements</a></li>
        <li><a href="categories.php" class="active"><i class="fas fa-tags"></i> Catégories</a></li>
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
        <h1><i class="fas fa-tags me-2" style="color: #3498db;"></i>Gestion des Catégories</h1>
        <button class="btn-add" onclick="openAddModal()">
            <i class="fas fa-plus me-2"></i>Nouvelle catégorie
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
            <div class="text-muted">Total catégories</div>
        </div>
        <div class="stat-card">
            <div class="stat-value text-success"><?= $actives ?></div>
            <div class="text-muted">Actives</div>
        </div>
        <div class="stat-card">
            <div class="stat-value text-danger"><?= $total - $actives ?></div>
            <div class="text-muted">Inactives</div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h5><i class="fas fa-list me-2"></i>Liste des catégories</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    32
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Description</th>
                        <th>Produits</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    32
                </thead>
                <tbody>
                    <?php if (empty($categories)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="fas fa-tags fa-3x mb-3 d-block"></i>
                                Aucune catégorie trouvée<br>
                                <small>Cliquez sur "Nouvelle catégorie" pour en ajouter</small>
                             </td>
                         </tr>
                    <?php else: ?>
                        <?php foreach ($categories as $c): ?>
                        <tr>
                            <td class="fw-bold">#<?= $c['id'] ?></td>
                            <td><strong><?= htmlspecialchars($c['nom']) ?></strong></td>
                            <td><?= htmlspecialchars($c['description'] ?? '-') ?></td>
                            <td><span class="badge badge-info"><?= $c['nb_produits'] ?> produits</span></td>
                            <td>
                                <span class="badge <?= $c['actif'] ? 'bg-success' : 'bg-secondary' ?>">
                                    <?= $c['actif'] ? 'Actif' : 'Inactif' ?>
                                </span>
                            </td>
                            <td class="actions">
                                <button onclick="viewCategorie(<?= $c['id'] ?>)" class="btn btn-sm btn-outline-info" title="Voir détails">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button onclick="editCategorie(<?= $c['id'] ?>)" class="btn btn-sm btn-outline-primary" title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button onclick="toggleCategorie(<?= $c['id'] ?>, <?= $c['actif'] ?>)" class="btn btn-sm btn-outline-warning" title="<?= $c['actif'] ? 'Désactiver' : 'Activer' ?>">
                                    <i class="fas <?= $c['actif'] ? 'fa-ban' : 'fa-check' ?>"></i>
                                </button>
                                <button onclick="deleteCategorie(<?= $c['id'] ?>)" class="btn btn-sm btn-outline-danger" title="Supprimer">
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
                    <h5 class="modal-title">
                        <i class="fas fa-plus-circle me-2 text-primary"></i>Ajouter une catégorie
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nom <span class="text-danger">*</span></label>
                        <input type="text" name="nom" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2"></textarea>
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
                    <h5 class="modal-title">
                        <i class="fas fa-edit me-2 text-warning"></i>Modifier la catégorie
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nom <span class="text-danger">*</span></label>
                        <input type="text" name="nom" id="edit_nom" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="form-check mt-3">
                        <input type="checkbox" name="actif" id="edit_actif" class="form-check-input" value="1">
                        <label class="form-check-label">Catégorie active</label>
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
                    <i class="fas fa-tags me-2 text-primary"></i>Détails de la catégorie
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
                <input type="hidden" name="categorie_id" id="toggle_categorie_id">
                <input type="hidden" name="new_actif" id="toggle_new_actif">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-exchange-alt me-2 text-warning"></i>Changer le statut
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p id="toggle_message">Êtes-vous sûr de vouloir changer le statut de cette catégorie ?</p>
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
                <input type="hidden" name="categorie_id" id="delete_categorie_id">
                <div class="modal-header">
                    <h5 class="modal-title text-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>Confirmer la suppression
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Êtes-vous sûr de vouloir supprimer cette catégorie ?</p>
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
    let addModal, editModal, viewModal, toggleModal, deleteModal;
    
    document.addEventListener('DOMContentLoaded', function() {
        addModal = new bootstrap.Modal(document.getElementById('addModal'));
        editModal = new bootstrap.Modal(document.getElementById('editModal'));
        viewModal = new bootstrap.Modal(document.getElementById('viewModal'));
        toggleModal = new bootstrap.Modal(document.getElementById('toggleModal'));
        deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
    });
    
    function openAddModal() {
        addModal.show();
    }
    
    function editCategorie(id) {
        fetch('?get_categorie=' + id)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    alert('Erreur: ' + data.error);
                    return;
                }
                document.getElementById('edit_id').value = data.id;
                document.getElementById('edit_nom').value = data.nom;
                document.getElementById('edit_description').value = data.description || '';
                document.getElementById('edit_actif').checked = data.actif == 1;
                editModal.show();
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('Erreur lors du chargement des données');
            });
    }
    
    function viewCategorie(id) {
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
        
        fetch('?get_categorie=' + id)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    modalBody.innerHTML = `<div class="alert alert-danger">Erreur: ${data.error}</div>`;
                    return;
                }
                
                let html = `
                    <div class="mb-4">
                        <h6 class="mb-3">Informations générales</h6>
                        <div class="detail-row">
                            <div class="detail-label">ID Catégorie:</div>
                            <div class="detail-value">#${data.id}</div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Nom:</div>
                            <div class="detail-value"><strong>${escapeHtml(data.nom)}</strong></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Description:</div>
                            <div class="detail-value">${escapeHtml(data.description || '-')}</div>
                        </div>
                    </div>
                    
                    <h6 class="mb-3">Statistiques</h6>
                    <div class="detail-row">
                        <div class="detail-label">Nombre de produits:</div>
                        <div class="detail-value">${data.nb_produits || 0} produits</div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Statut:</div>
                        <div class="detail-value">
                            <span class="badge ${data.actif ? 'bg-success' : 'bg-secondary'}">
                                ${data.actif ? 'Actif' : 'Inactif'}
                            </span>
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Date de création:</div>
                        <div class="detail-value">${data.created_at ? new Date(data.created_at).toLocaleDateString('fr-FR') : '-'}</div>
                    </div>
                `;
                
                modalBody.innerHTML = html;
            })
            .catch(error => {
                modalBody.innerHTML = `<div class="alert alert-danger">Erreur de chargement: ${error.message}</div>`;
            });
    }
    
    function toggleCategorie(id, actif) {
        document.getElementById('toggle_categorie_id').value = id;
        document.getElementById('toggle_new_actif').value = actif ? 0 : 1;
        document.getElementById('toggle_message').innerHTML = actif ? 
            'Désactiver cette catégorie ?' : 
            'Activer cette catégorie ?';
        toggleModal.show();
    }
    
    function deleteCategorie(id) {
        document.getElementById('delete_categorie_id').value = id;
        deleteModal.show();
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