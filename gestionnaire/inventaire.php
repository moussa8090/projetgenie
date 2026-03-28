<?php
// gestionnaire/inventaire.php - Gestion des inventaires (CSS CORRIGÉ)
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('GESTIONNAIRE');

$message = '';
$error = '';

// ========== DÉMARRER INVENTAIRE ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'start') {
    $entrepot_id = intval($_POST['entrepot_id'] ?? 0);
    $type = $_POST['type'] ?? 'tournant';
    
    if ($entrepot_id <= 0) {
        $error = "Veuillez sélectionner un entrepôt";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM inventaires WHERE entrepot_id = ? AND statut IN ('planifie', 'en_cours')");
            $stmt->execute([$entrepot_id]);
            if ($stmt->fetchColumn() > 0) {
                $error = "Un inventaire est déjà en cours pour cet entrepôt";
            } else {
                $stmt = $pdo->prepare("INSERT INTO inventaires (entrepot_id, type, date_debut, statut, created_by, created_at) VALUES (?, ?, NOW(), 'en_cours', ?, NOW())");
                $stmt->execute([$entrepot_id, $type, $_SESSION['user_id']]);
                $inv_id = $pdo->lastInsertId();
                
                $stmt = $pdo->prepare("INSERT INTO lignes_inventaire (inventaire_id, produit_id, quantite_theorique, statut) SELECT ?, p.id, COALESCE(s.quantite_disponible, 0), 'a_compter' FROM produits p LEFT JOIN stocks s ON p.id = s.produit_id AND s.entrepot_id = ? WHERE p.actif = 1");
                $stmt->execute([$inv_id, $entrepot_id]);
                
                $_SESSION['message'] = "Inventaire démarré avec succès";
                header("Location: inventaire_compter.php?id=$inv_id");
                exit();
            }
        } catch (PDOException $e) { $error = "Erreur: " . $e->getMessage(); }
    }
}

// ========== TERMINER INVENTAIRE ==========
if (isset($_GET['terminer']) && is_numeric($_GET['terminer'])) {
    $id = intval($_GET['terminer']);
    try {
        $stmt = $pdo->prepare("UPDATE inventaires SET statut = 'termine', date_fin = NOW() WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['message'] = "Inventaire terminé";
        header('Location: inventaire.php');
        exit();
    } catch (PDOException $e) { $error = "Erreur"; }
}

// ========== SUPPRIMER INVENTAIRE ==========
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $id = intval($_GET['delete']);
    try {
        $stmt = $pdo->prepare("DELETE FROM lignes_inventaire WHERE inventaire_id = ?");
        $stmt->execute([$id]);
        $stmt = $pdo->prepare("DELETE FROM inventaires WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['message'] = "Inventaire supprimé";
        header('Location: inventaire.php');
        exit();
    } catch (PDOException $e) { $error = "Erreur"; }
}

if (isset($_SESSION['message'])) { $message = $_SESSION['message']; unset($_SESSION['message']); }

$inventaires = [];
try {
    $stmt = $pdo->query("SELECT i.*, e.nom as entrepot_nom, (SELECT COUNT(*) FROM lignes_inventaire WHERE inventaire_id = i.id AND statut = 'compte') as comptes, (SELECT COUNT(*) FROM lignes_inventaire WHERE inventaire_id = i.id) as total FROM inventaires i LEFT JOIN entrepots e ON i.entrepot_id = e.id ORDER BY i.created_at DESC");
    $inventaires = $stmt->fetchAll();
} catch (PDOException $e) { $inventaires = []; }

$entrepots = [];
try {
    $stmt = $pdo->query("SELECT id, nom FROM entrepots WHERE actif = 1 ORDER BY nom");
    $entrepots = $stmt->fetchAll();
} catch (PDOException $e) { $entrepots = []; }

$total = count($inventaires);
$en_cours = 0;
foreach ($inventaires as $i) { if ($i['statut'] == 'en_cours') $en_cours++; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventaire - Gestionnaire</title>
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
        
        .badge-en-cours {
            background: #fef3c7;
            color: #b45309;
        }
        
        .badge-termine {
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
        
        /* ==================== PROGRESS BAR ==================== */
        .progress {
            height: 6px;
            border-radius: 3px;
            background: #e9ecef;
        }
        
        .progress-bar {
            background: #3498db;
            border-radius: 3px;
            transition: width 0.3s ease;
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
        
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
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
        
        .btn-primary {
            background: #3498db;
            border: none;
            color: white;
        }
        
        .btn-primary:hover {
            background: #2980b9;
            transform: scale(1.05);
        }
        
        .btn-success {
            background: #27ae60;
            border: none;
            color: white;
        }
        
        .btn-success:hover {
            background: #229954;
            transform: scale(1.05);
        }
        
        .btn-danger {
            background: #e74c3c;
            border: none;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c0392b;
            transform: scale(1.05);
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
            width: 100%;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52,152,219,0.1);
            outline: none;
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
        <li><a href="commandes.php"><i class="fas fa-shopping-cart"></i> Commandes</a></li>
        <li><a href="clients.php"><i class="fas fa-users"></i> Clients</a></li>
        <li><a href="fournisseurs.php"><i class="fas fa-building"></i> Fournisseurs</a></li>
        <li><a href="retours.php"><i class="fas fa-undo-alt"></i> Retours</a></li>
        <li><a href="inventaire.php" class="active"><i class="fas fa-clipboard-list"></i> Inventaire</a></li>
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
        <h1><i class="fas fa-clipboard-list me-2" style="color: #3498db;"></i>Gestion des Inventaires</h1>
        <button class="btn-add" onclick="openStartModal()">
            <i class="fas fa-play me-2"></i>Démarrer inventaire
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
            <div class="text-muted">Total inventaires</div>
        </div>
        <div class="stat-card">
            <div class="stat-value text-warning"><?= $en_cours ?></div>
            <div class="text-muted">En cours</div>
        </div>
        <div class="stat-card">
            <div class="stat-value text-success"><?= $total - $en_cours ?></div>
            <div class="text-muted">Terminés</div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h5><i class="fas fa-list me-2"></i>Liste des inventaires</h5>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    32
                        <th>ID</th>
                        <th>Entrepôt</th>
                        <th>Type</th>
                        <th>Date début</th>
                        <th>Progression</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </thead>
                <tbody>
                    <?php if (empty($inventaires)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <i class="fas fa-clipboard-list fa-2x mb-2 d-block"></i>
                                Aucun inventaire trouvé
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($inventaires as $i): 
                            $progress = $i['total'] > 0 ? round(($i['comptes'] / $i['total']) * 100) : 0;
                        ?>
                        <tr>
                            <td class="fw-bold">#<?= $i['id'] ?></td>
                            <td><strong><?= htmlspecialchars($i['entrepot_nom']) ?></strong></td>
                            <td><?= $i['type'] == 'global' ? 'Global' : 'Tournant' ?></td>
                            <td><?= date('d/m/Y', strtotime($i['date_debut'])) ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1">
                                        <div class="progress-bar" style="width: <?= $progress ?>%"></div>
                                    </div>
                                    <small class="text-muted"><?= $progress ?>%</small>
                                </div>
                            </td>
                            <td>
                                <span class="badge <?= $i['statut'] == 'en_cours' ? 'badge-en-cours' : 'badge-termine' ?>">
                                    <?= $i['statut'] == 'en_cours' ? 'En cours' : 'Terminé' ?>
                                </span>
                            </td>
                            <td class="actions">
                                <?php if ($i['statut'] == 'en_cours'): ?>
                                    <a href="inventaire_compter.php?id=<?= $i['id'] ?>" class="btn btn-sm btn-primary" title="Continuer">
                                        <i class="fas fa-play"></i> Continuer
                                    </a>
                                    <a href="?terminer=<?= $i['id'] ?>" class="btn btn-sm btn-success" title="Terminer" onclick="return confirm('Terminer cet inventaire ?')">
                                        <i class="fas fa-check"></i>
                                    </a>
                                <?php endif; ?>
                                <a href="?delete=<?= $i['id'] ?>" class="btn btn-sm btn-danger" title="Supprimer" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet inventaire ?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal DÉMARRER -->
<div class="modal fade" id="startModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="start">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-play-circle me-2 text-primary"></i>Démarrer un inventaire
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Entrepôt <span class="text-danger">*</span></label>
                        <select name="entrepot_id" class="form-select" required>
                            <option value="">-- Sélectionner un entrepôt --</option>
                            <?php foreach ($entrepots as $e): ?>
                                <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Type d'inventaire</label>
                        <select name="type" class="form-select">
                            <option value="tournant">Inventaire tournant</option>
                            <option value="global">Inventaire global</option>
                        </select>
                    </div>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        L'inventaire va générer une liste de tous les produits à compter dans l'entrepôt sélectionné.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Démarrer l'inventaire</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function openStartModal() { 
        new bootstrap.Modal(document.getElementById('startModal')).show(); 
    }
</script>
</body>
</html>