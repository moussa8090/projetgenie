<?php
// gestionnaire/receptions.php - Gestion des réceptions (tout en un)
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('GESTIONNAIRE');

$message = '';
$error = '';

// ========== AJOUTER RÉCEPTION ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $fournisseur_id = intval($_POST['fournisseur_id'] ?? 0);
    $entrepot_id = intval($_POST['entrepot_id'] ?? 0);
    $date_reception = $_POST['date_reception'] ?? date('Y-m-d');
    $produits = $_POST['produits'] ?? [];
    $quantites = $_POST['quantites'] ?? [];
    
    if ($fournisseur_id <= 0 || $entrepot_id <= 0 || empty($produits)) {
        $error = "Veuillez remplir tous les champs obligatoires";
    } else {
        try {
            $ref = 'REC-' . date('Ymd') . '-' . rand(1000, 9999);
            $stmt = $pdo->prepare("INSERT INTO receptions (reference, fournisseur_id, entrepot_id, date_reception, statut, created_by, created_at) VALUES (?, ?, ?, ?, 'brouillon', ?, NOW())");
            $stmt->execute([$ref, $fournisseur_id, $entrepot_id, $date_reception, $_SESSION['user_id']]);
            $reception_id = $pdo->lastInsertId();
            
            foreach ($produits as $i => $produit_id) {
                if ($produit_id > 0 && $quantites[$i] > 0) {
                    $stmt = $pdo->prepare("INSERT INTO lignes_reception (reception_id, produit_id, quantite_attendue) VALUES (?, ?, ?)");
                    $stmt->execute([$reception_id, $produit_id, $quantites[$i]]);
                }
            }
            $_SESSION['message'] = "Réception créée avec succès";
            header('Location: receptions.php');
            exit();
        } catch (PDOException $e) {
            $error = "Erreur: " . $e->getMessage();
        }
    }
}

// ========== MODIFIER RÉCEPTION (AJAX) ==========
if (isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = intval($_POST['id'] ?? 0);
    $fournisseur_id = intval($_POST['fournisseur_id'] ?? 0);
    $entrepot_id = intval($_POST['entrepot_id'] ?? 0);
    $date_reception = $_POST['date_reception'] ?? date('Y-m-d');
    
    try {
        $stmt = $pdo->prepare("UPDATE receptions SET fournisseur_id = ?, entrepot_id = ?, date_reception = ? WHERE id = ? AND statut = 'brouillon'");
        $stmt->execute([$fournisseur_id, $entrepot_id, $date_reception, $id]);
        echo json_encode(['success' => true, 'message' => 'Réception modifiée avec succès']);
        exit();
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit();
    }
}

// ========== VALIDER RÉCEPTION (AJAX) ==========
if (isset($_POST['action']) && $_POST['action'] === 'valider') {
    $id = intval($_POST['id'] ?? 0);
    try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("SELECT lr.*, p.reference, p.libelle as nom, p.prix_unitaire FROM lignes_reception lr JOIN produits p ON lr.produit_id = p.id WHERE lr.reception_id = ?");
        $stmt->execute([$id]);
        $lignes = $stmt->fetchAll();
        
        $stmt = $pdo->prepare("SELECT entrepot_id FROM receptions WHERE id = ?");
        $stmt->execute([$id]);
        $entrepot_id = $stmt->fetchColumn();
        
        foreach ($lignes as $ligne) {
            $stmt = $pdo->prepare("SELECT id FROM stocks WHERE produit_id = ? AND entrepot_id = ?");
            $stmt->execute([$ligne['produit_id'], $entrepot_id]);
            
            if ($stmt->fetch()) {
                $stmt = $pdo->prepare("UPDATE stocks SET quantite_disponible = quantite_disponible + ?, dernier_mouvement = NOW() WHERE produit_id = ? AND entrepot_id = ?");
                $stmt->execute([$ligne['quantite_attendue'], $ligne['produit_id'], $entrepot_id]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO stocks (produit_id, entrepot_id, quantite_disponible, dernier_mouvement) VALUES (?, ?, ?, NOW())");
                $stmt->execute([$ligne['produit_id'], $entrepot_id, $ligne['quantite_attendue']]);
            }
            
            $stmt = $pdo->prepare("INSERT INTO mouvements_stock (produit_id, entrepot_id, type, quantite, utilisateur_id, reference_doc, commentaire) VALUES (?, ?, 'entree', ?, ?, ?, 'Réception fournisseur')");
            $stmt->execute([$ligne['produit_id'], $entrepot_id, $ligne['quantite_attendue'], $_SESSION['user_id'], "REC-" . $id]);
        }
        
        $stmt = $pdo->prepare("UPDATE receptions SET statut = 'complete' WHERE id = ?");
        $stmt->execute([$id]);
        
        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Réception validée avec succès !']);
        exit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit();
    }
}

// ========== SUPPRIMER RÉCEPTION (AJAX) ==========
if (isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    try {
        $stmt = $pdo->prepare("DELETE FROM lignes_reception WHERE reception_id = ?");
        $stmt->execute([$id]);
        $stmt = $pdo->prepare("DELETE FROM receptions WHERE id = ? AND statut = 'brouillon'");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Réception supprimée avec succès']);
        exit();
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit();
    }
}

// ========== RÉCUPÉRER LES DÉTAILS (AJAX) ==========
if (isset($_GET['action']) && $_GET['action'] === 'get_details' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    try {
        $stmt = $pdo->prepare("SELECT r.*, f.nom as fournisseur_nom, e.nom as entrepot_nom FROM receptions r LEFT JOIN fournisseurs f ON r.fournisseur_id = f.id LEFT JOIN entrepots e ON r.entrepot_id = e.id WHERE r.id = ?");
        $stmt->execute([$id]);
        $reception = $stmt->fetch();
        
        $stmt = $pdo->prepare("SELECT lr.*, p.reference, p.libelle as nom FROM lignes_reception lr JOIN produits p ON lr.produit_id = p.id WHERE lr.reception_id = ?");
        $stmt->execute([$id]);
        $lignes = $stmt->fetchAll();
        
        echo json_encode(['success' => true, 'reception' => $reception, 'lignes' => $lignes]);
        exit();
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit();
    }
}

// ========== RÉCUPÉRER POUR MODIFICATION (AJAX) ==========
if (isset($_GET['action']) && $_GET['action'] === 'get_edit' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    try {
        $stmt = $pdo->prepare("SELECT id, fournisseur_id, entrepot_id, date_reception FROM receptions WHERE id = ?");
        $stmt->execute([$id]);
        $reception = $stmt->fetch();
        echo json_encode(['success' => true, 'data' => $reception]);
        exit();
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit();
    }
}

if (isset($_SESSION['message'])) { $message = $_SESSION['message']; unset($_SESSION['message']); }

// Récupérer les réceptions
$receptions = [];
try {
    $stmt = $pdo->query("SELECT r.*, f.nom as fournisseur_nom, e.nom as entrepot_nom FROM receptions r LEFT JOIN fournisseurs f ON r.fournisseur_id = f.id LEFT JOIN entrepots e ON r.entrepot_id = e.id ORDER BY r.created_at DESC");
    $receptions = $stmt->fetchAll();
} catch (PDOException $e) { $receptions = []; }

// Récupérer les listes pour les formulaires
$fournisseurs = [];
try {
    $stmt = $pdo->query("SELECT id, nom FROM fournisseurs WHERE actif = 1 ORDER BY nom");
    $fournisseurs = $stmt->fetchAll();
} catch (PDOException $e) { $fournisseurs = []; }

$entrepots = [];
try {
    $stmt = $pdo->query("SELECT id, nom FROM entrepots WHERE actif = 1 ORDER BY nom");
    $entrepots = $stmt->fetchAll();
} catch (PDOException $e) { $entrepots = []; }

$produits = [];
try {
    $stmt = $pdo->query("SELECT id, reference, libelle as nom FROM produits WHERE actif = 1 ORDER BY libelle");
    $produits = $stmt->fetchAll();
} catch (PDOException $e) { 
    $produits = [];
    $error = "Erreur chargement produits: " . $e->getMessage();
}

$total = count($receptions);
$en_attente = 0;
foreach ($receptions as $r) { if ($r['statut'] == 'brouillon') $en_attente++; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réceptions - Gestionnaire</title>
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
        .btn-add { background: #3498db; color: white; border: none; padding: 10px 24px; border-radius: 8px; cursor: pointer; font-weight: 500; display: inline-flex; align-items: center; gap: 8px; }
        .btn-add:hover { background: #2980b9; transform: translateY(-2px); }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 16px; padding: 20px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05); transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-3px); }
        .stat-value { font-size: 32px; font-weight: bold; margin-bottom: 8px; }
        .badge { padding: 5px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-block; }
        .badge-complete { background: #d4edda; color: #155724; }
        .badge-brouillon { background: #fff3cd; color: #856404; }
        .card { background: white; border-radius: 16px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.05); overflow: hidden; margin-bottom: 20px; }
        .card-header { background: white; border-bottom: 1px solid #e9ecef; padding: 18px 24px; }
        .card-header h5 { margin: 0; font-size: 18px; font-weight: 600; color: #2c3e50; }
        .table-responsive { overflow-x: auto; }
        .table { width: 100%; margin-bottom: 0; border-collapse: collapse; }
        .table th { padding: 14px 16px; font-size: 12px; font-weight: 700; background: #f8fafc; color: #4a5568; text-transform: uppercase; border-bottom: 2px solid #e9ecef; text-align: left; }
        .table td { padding: 14px 16px; font-size: 13px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        .table td.text-center { text-align: center; }
        .table code { background: #f1f3f5; padding: 4px 8px; border-radius: 6px; font-size: 12px; }
        .btn-sm { padding: 4px 8px; font-size: 12px; border-radius: 6px; margin: 0 2px; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; }
        .btn-outline-primary { border: 1px solid #3498db; color: #3498db; background: transparent; }
        .btn-outline-primary:hover { background: #3498db; color: white; }
        .btn-outline-success { border: 1px solid #27ae60; color: #27ae60; background: transparent; }
        .btn-outline-success:hover { background: #27ae60; color: white; }
        .btn-outline-warning { border: 1px solid #f39c12; color: #f39c12; background: transparent; }
        .btn-outline-warning:hover { background: #f39c12; color: white; }
        .btn-outline-danger { border: 1px solid #e74c3c; color: #e74c3c; background: transparent; }
        .btn-outline-danger:hover { background: #e74c3c; color: white; }
        .modal-content { border-radius: 16px; border: none; }
        .modal-header { background: #f8fafc; border-bottom: 1px solid #e9ecef; padding: 20px 24px; }
        .modal-body { padding: 24px; max-height: 70vh; overflow-y: auto; }
        .modal-footer { border-top: 1px solid #e9ecef; padding: 16px 24px; }
        .form-label { font-weight: 500; font-size: 13px; margin-bottom: 6px; color: #4a5568; }
        .form-control, .form-select { border-radius: 8px; border: 1px solid #e2e8f0; padding: 8px 12px; font-size: 14px; width: 100%; }
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; padding: 20px; } }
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
        <li><a href="receptions.php" class="active"><i class="fas fa-truck-loading"></i> Réceptions</a></li>
        <li><a href="commandes.php"><i class="fas fa-shopping-cart"></i> Commandes</a></li>
        <li><a href="clients.php"><i class="fas fa-users"></i> Clients</a></li>
        <li><a href="fournisseurs.php"><i class="fas fa-building"></i> Fournisseurs</a></li>
        <li><a href="retours.php"><i class="fas fa-undo-alt"></i> Retours</a></li>
        <li><a href="inventaire.php"><i class="fas fa-clipboard-list"></i> Inventaire</a></li>
        <li><a href="transferts.php"><i class="fas fa-exchange-alt"></i> Transferts</a></li>
        <li><a href="alertes.php"><i class="fas fa-bell"></i> Alertes</a></li>
    </ul>
    <div class="sidebar-footer">
        <a href="../logout.php" class="text-white-50"><i class="fas fa-sign-out-alt me-2"></i> Déconnexion</a>
    </div>
</div>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-truck-loading me-2" style="color: #3498db;"></i>Gestion des Réceptions</h1>
        <button class="btn-add" onclick="openAddModal()"><i class="fas fa-plus me-2"></i>Nouvelle réception</button>
    </div>
    
    <?php if ($message): ?>
        <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <div class="stats-grid">
        <div class="stat-card"><div class="stat-value"><?= $total ?></div><div class="text-muted">Total réceptions</div></div>
        <div class="stat-card"><div class="stat-value text-warning"><?= $en_attente ?></div><div class="text-muted">En attente</div></div>
        <div class="stat-card"><div class="stat-value text-success"><?= $total - $en_attente ?></div><div class="text-muted">Terminées</div></div>
    </div>
    
    <div class="card">
        <div class="card-header"><h5><i class="fas fa-list me-2"></i>Liste des réceptions</h5></div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Fournisseur</th>
                        <th>Entrepôt</th>
                        <th>Date</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($receptions)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">
                            <i class="fas fa-truck-loading fa-2x mb-2 d-block"></i>
                            Aucune réception trouvée
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($receptions as $r): ?>
                        <tr>
                            <td class="text-center"><code><?= htmlspecialchars($r['reference']) ?></code></td>
                            <td class="text-center"><strong><?= htmlspecialchars($r['fournisseur_nom'] ?? '-') ?></strong></td>
                            <td class="text-center"><?= htmlspecialchars($r['entrepot_nom'] ?? '-') ?></td>
                            <td class="text-center"><?= date('d/m/Y', strtotime($r['date_reception'])) ?></td>
                            <td class="text-center">
                                <span class="badge <?= $r['statut'] == 'complete' ? 'badge-complete' : 'badge-brouillon' ?>">
                                    <?= $r['statut'] == 'complete' ? 'Terminée' : 'En attente' ?>
                                </span>
                            </td>
                            <td class="text-center text-nowrap">
                                <button onclick="openViewModal(<?= $r['id'] ?>)" class="btn btn-sm btn-outline-primary" title="Voir">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <?php if ($r['statut'] == 'brouillon'): ?>
                                    <button onclick="openEditModal(<?= $r['id'] ?>)" class="btn btn-sm btn-outline-warning" title="Modifier">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button onclick="openValiderModal(<?= $r['id'] ?>, '<?= addslashes($r['reference']) ?>')" class="btn btn-sm btn-outline-success" title="Valider">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <button onclick="openDeleteModal(<?= $r['id'] ?>, '<?= addslashes($r['reference']) ?>')" class="btn btn-sm btn-outline-danger" title="Supprimer">
                                        <i class="fas fa-trash"></i>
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
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus-circle me-2 text-primary"></i>Nouvelle réception</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Fournisseur <span class="text-danger">*</span></label>
                            <select name="fournisseur_id" class="form-select" required>
                                <option value="">-- Sélectionner un fournisseur --</option>
                                <?php foreach ($fournisseurs as $f): ?>
                                    <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['nom']) ?></option>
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
                            <label class="form-label">Date de réception</label>
                            <input type="date" name="date_reception" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    
                    <hr>
                    <h6 class="mb-3"><i class="fas fa-boxes me-2"></i>Produits à recevoir</h6>
                    <div id="produits_container">
                        <div class="row produit-row mb-2 align-items-center">
                            <div class="col-md-7">
                                <select name="produits[]" class="form-select" required>
                                    <option value="">-- Sélectionner un produit --</option>
                                    <?php foreach ($produits as $p): ?>
                                        <option value="<?= $p['id'] ?>">
                                            <?= htmlspecialchars($p['reference'] . ' - ' . $p['nom']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <input type="number" name="quantites[]" class="form-control" placeholder="Quantité" required min="1">
                            </div>
                            <div class="col-md-2">
                                <button type="button" class="btn btn-danger btn-sm w-100" onclick="removeProductRow(this)">
                                    <i class="fas fa-trash"></i> Supprimer
                                </button>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary mt-2" onclick="addProductRow()">
                        <i class="fas fa-plus me-1"></i>Ajouter un produit
                    </button>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Créer la réception</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal VOIR -->
<div class="modal fade" id="viewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-eye"></i> Détails de la réception</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="viewModalBody">
                <div class="text-center"><i class="fas fa-spinner fa-spin"></i> Chargement...</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal MODIFIER -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit text-warning"></i> Modifier la réception</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="editModalBody">
                <div class="text-center"><i class="fas fa-spinner fa-spin"></i> Chargement...</div>
            </div>
        </div>
    </div>
</div>

<!-- Modal VALIDER -->
<div class="modal fade" id="validerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-check-circle text-success"></i> Valider la réception</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Êtes-vous sûr de vouloir valider la réception <strong id="valider_reference"></strong> ?</p>
                <p class="text-warning"><i class="fas fa-exclamation-triangle"></i> Les stocks seront automatiquement mis à jour.</p>
                <div class="text-end mt-3">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-success" id="confirmValiderBtn">Valider</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal SUPPRIMER -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-trash-alt text-danger"></i> Confirmer la suppression</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Supprimer la réception <strong id="delete_reference"></strong> ?</p>
                <p class="text-danger">Cette action est irréversible.</p>
                <div class="text-end mt-3">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Supprimer</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    let currentValiderId = null;
    let currentDeleteId = null;
    
    function openAddModal() { 
        new bootstrap.Modal(document.getElementById('addModal')).show(); 
    }
    
    function openViewModal(id) {
        fetch('?action=get_details&id=' + id)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    let html = `
                        <div class="row mb-3">
                            <div class="col-md-3"><strong>Référence:</strong><br>${data.reception.reference}</div>
                            <div class="col-md-3"><strong>Fournisseur:</strong><br>${data.reception.fournisseur_nom || '-'}</div>
                            <div class="col-md-3"><strong>Entrepôt:</strong><br>${data.reception.entrepot_nom || '-'}</div>
                            <div class="col-md-3"><strong>Date:</strong><br>${new Date(data.reception.date_reception).toLocaleDateString('fr-FR')}</div>
                        </div>
                        <h6 class="mt-3">Produits reçus</h6>
                        <table class="table table-sm">
                            <thead><tr><th>Référence</th><th>Produit</th><th class="text-center">Quantité</th></tr></thead>
                            <tbody>
                    `;
                    data.lignes.forEach(l => {
                        html += `<tr><td><code>${l.reference}</code></td><td>${l.nom}</td><td class="text-center">${l.quantite_attendue} unités</td></tr>`;
                    });
                    html += `</tbody></table>`;
                    document.getElementById('viewModalBody').innerHTML = html;
                } else {
                    document.getElementById('viewModalBody').innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
                }
                new bootstrap.Modal(document.getElementById('viewModal')).show();
            })
            .catch(error => {
                document.getElementById('viewModalBody').innerHTML = '<div class="alert alert-danger">Erreur de chargement</div>';
                new bootstrap.Modal(document.getElementById('viewModal')).show();
            });
    }
    
    function openEditModal(id) {
        fetch('?action=get_edit&id=' + id)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    let html = `
                        <form id="editForm">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Fournisseur *</label>
                                    <select name="fournisseur_id" id="edit_fournisseur_id" class="form-select" required>
                                        <option value="">-- Sélectionner --</option>
                                        <?php foreach ($fournisseurs as $f): ?>
                                            <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['nom']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Entrepôt *</label>
                                    <select name="entrepot_id" id="edit_entrepot_id" class="form-select" required>
                                        <option value="">-- Sélectionner --</option>
                                        <?php foreach ($entrepots as $e): ?>
                                            <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['nom']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Date de réception</label>
                                    <input type="date" name="date_reception" id="edit_date_reception" class="form-control">
                                </div>
                            </div>
                            <div class="text-end">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                <button type="button" class="btn btn-primary" onclick="submitEdit(${id})">Enregistrer</button>
                            </div>
                        </form>
                    `;
                    document.getElementById('editModalBody').innerHTML = html;
                    
                    document.getElementById('edit_fournisseur_id').value = data.data.fournisseur_id;
                    document.getElementById('edit_entrepot_id').value = data.data.entrepot_id;
                    document.getElementById('edit_date_reception').value = data.data.date_reception;
                    
                    new bootstrap.Modal(document.getElementById('editModal')).show();
                } else {
                    document.getElementById('editModalBody').innerHTML = `<div class="alert alert-danger">${data.message}</div>`;
                    new bootstrap.Modal(document.getElementById('editModal')).show();
                }
            });
    }
    
    function submitEdit(id) {
        const fournisseur_id = document.getElementById('edit_fournisseur_id').value;
        const entrepot_id = document.getElementById('edit_entrepot_id').value;
        const date_reception = document.getElementById('edit_date_reception').value;
        
        fetch('', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=edit&id=${id}&fournisseur_id=${fournisseur_id}&entrepot_id=${entrepot_id}&date_reception=${date_reception}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Erreur: ' + data.message);
            }
        });
    }
    
    function openValiderModal(id, ref) {
        currentValiderId = id;
        document.getElementById('valider_reference').innerText = ref;
        const modal = new bootstrap.Modal(document.getElementById('validerModal'));
        modal.show();
    }
    
    function openDeleteModal(id, ref) {
        currentDeleteId = id;
        document.getElementById('delete_reference').innerText = ref;
        const modal = new bootstrap.Modal(document.getElementById('deleteModal'));
        modal.show();
    }
    
    document.getElementById('confirmValiderBtn')?.addEventListener('click', function() {
        fetch('', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=valider&id=${currentValiderId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Erreur: ' + data.message);
            }
        });
    });
    
    document.getElementById('confirmDeleteBtn')?.addEventListener('click', function() {
        fetch('', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=delete&id=${currentDeleteId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Erreur: ' + data.message);
            }
        });
    });
    
    function addProductRow() {
        const container = document.getElementById('produits_container');
        const newRow = document.createElement('div');
        newRow.className = 'row produit-row mb-2 align-items-center';
        newRow.innerHTML = `
            <div class="col-md-7">
                <select name="produits[]" class="form-select" required>
                    <option value="">-- Sélectionner un produit --</option>
                    <?php foreach ($produits as $p): ?>
                        <option value="<?= $p['id'] ?>">
                            <?= htmlspecialchars($p['reference'] . ' - ' . $p['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <input type="number" name="quantites[]" class="form-control" placeholder="Quantité" required min="1">
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-danger btn-sm w-100" onclick="removeProductRow(this)">
                    <i class="fas fa-trash"></i> Supprimer
                </button>
            </div>
        `;
        container.appendChild(newRow);
    }
    
    function removeProductRow(btn) { 
        btn.closest('.produit-row').remove(); 
    }
</script>
</body>
</html>