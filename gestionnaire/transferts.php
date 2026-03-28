<?php
// gestionnaire/transferts.php - Gestion des transferts (TABLEAU CORRIGÉ)
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('GESTIONNAIRE');

$message = '';
$error = '';

// ========== AJOUTER TRANSFERT ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $produit_id = intval($_POST['produit_id'] ?? 0);
    $source = intval($_POST['source'] ?? 0);
    $destination = intval($_POST['destination'] ?? 0);
    $quantite = intval($_POST['quantite'] ?? 0);
    $motif = trim($_POST['motif'] ?? '');
    
    if ($produit_id <= 0 || $source <= 0 || $destination <= 0 || $quantite <= 0) {
        $error = "Tous les champs sont requis";
    } elseif ($source == $destination) {
        $error = "Les entrepôts doivent être différents";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT quantite_disponible FROM stocks WHERE produit_id = ? AND entrepot_id = ?");
            $stmt->execute([$produit_id, $source]);
            $stock = $stmt->fetchColumn();
            if ($stock < $quantite) {
                $error = "Stock insuffisant. Disponible: $stock";
            } else {
                $ref = 'TRF-' . date('Ymd') . '-' . rand(1000, 9999);
                $stmt = $pdo->prepare("INSERT INTO transferts (reference, produit_id, entrepot_source, entrepot_destination, quantite, statut, motif, created_by, created_at) VALUES (?, ?, ?, ?, ?, 'en_attente', ?, ?, NOW())");
                $stmt->execute([$ref, $produit_id, $source, $destination, $quantite, $motif, $_SESSION['user_id']]);
                $_SESSION['message'] = "Transfert créé avec succès";
                header('Location: transferts.php');
                exit();
            }
        } catch (PDOException $e) { 
            $error = "Erreur: " . $e->getMessage(); 
        }
    }
}

// ========== VALIDER TRANSFERT ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'valider') {
    $id = intval($_POST['transfert_id'] ?? 0);
    
    if ($id <= 0) {
        $error = "ID de transfert invalide";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM transferts WHERE id = ? AND statut = 'en_attente'");
            $stmt->execute([$id]);
            $t = $stmt->fetch();
            
            if ($t) {
                $pdo->beginTransaction();
                
                $stmt = $pdo->prepare("UPDATE stocks SET quantite_disponible = quantite_disponible - ? WHERE produit_id = ? AND entrepot_id = ?");
                $stmt->execute([$t['quantite'], $t['produit_id'], $t['entrepot_source']]);
                
                $stmt = $pdo->prepare("SELECT id FROM stocks WHERE produit_id = ? AND entrepot_id = ?");
                $stmt->execute([$t['produit_id'], $t['entrepot_destination']]);
                
                if ($stmt->fetch()) {
                    $stmt = $pdo->prepare("UPDATE stocks SET quantite_disponible = quantite_disponible + ? WHERE produit_id = ? AND entrepot_id = ?");
                    $stmt->execute([$t['quantite'], $t['produit_id'], $t['entrepot_destination']]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO stocks (produit_id, entrepot_id, quantite_disponible) VALUES (?, ?, ?)");
                    $stmt->execute([$t['produit_id'], $t['entrepot_destination'], $t['quantite']]);
                }
                
                $stmt = $pdo->prepare("UPDATE transferts SET statut = 'complete' WHERE id = ?");
                $stmt->execute([$id]);
                
                $stmt = $pdo->prepare("
                    INSERT INTO mouvements_stock (produit_id, entrepot_id, type, quantite, utilisateur_id, reference_doc, commentaire) 
                    VALUES (?, ?, 'transfert', ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $t['produit_id'], $t['entrepot_source'], $t['quantite'], 
                    $_SESSION['user_id'], $t['reference'], "Transfert sortant"
                ]);
                
                $stmt = $pdo->prepare("
                    INSERT INTO mouvements_stock (produit_id, entrepot_id, type, quantite, utilisateur_id, reference_doc, commentaire) 
                    VALUES (?, ?, 'entree', ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $t['produit_id'], $t['entrepot_destination'], $t['quantite'], 
                    $_SESSION['user_id'], $t['reference'], "Transfert entrant"
                ]);
                
                $pdo->commit();
                $_SESSION['message'] = "Transfert validé avec succès";
            } else {
                $error = "Transfert non trouvé ou déjà traité";
            }
            header('Location: transferts.php');
            exit();
        } catch (PDOException $e) { 
            $pdo->rollBack();
            $error = "Erreur: " . $e->getMessage(); 
        }
    }
}

// ========== SUPPRIMER TRANSFERT ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = intval($_POST['transfert_id'] ?? 0);
    
    if ($id <= 0) {
        $error = "ID de transfert invalide";
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM transferts WHERE id = ? AND statut = 'en_attente'");
            $stmt->execute([$id]);
            $_SESSION['message'] = "Transfert supprimé avec succès";
            header('Location: transferts.php');
            exit();
        } catch (PDOException $e) { 
            $error = "Erreur: " . $e->getMessage(); 
        }
    }
}

if (isset($_SESSION['message'])) { 
    $message = $_SESSION['message']; 
    unset($_SESSION['message']); 
}

// Récupérer les transferts
$transferts = [];
try {
    $stmt = $pdo->query("
        SELECT t.*, 
               p.libelle as produit_nom, 
               p.reference as produit_ref,
               e1.nom as source_nom, 
               e2.nom as dest_nom 
        FROM transferts t 
        JOIN produits p ON t.produit_id = p.id 
        JOIN entrepots e1 ON t.entrepot_source = e1.id 
        JOIN entrepots e2 ON t.entrepot_destination = e2.id 
        ORDER BY t.created_at DESC
    ");
    $transferts = $stmt->fetchAll();
} catch (PDOException $e) { 
    $transferts = [];
    $error = "Erreur chargement transferts: " . $e->getMessage();
}

// Récupérer les produits
$produits = [];
try {
    $stmt = $pdo->query("SELECT id, reference, libelle as nom FROM produits WHERE actif = 1 ORDER BY libelle");
    $produits = $stmt->fetchAll();
} catch (PDOException $e) { 
    $produits = [];
}

$entrepots = [];
try {
    $stmt = $pdo->query("SELECT id, nom FROM entrepots WHERE actif = 1 ORDER BY nom");
    $entrepots = $stmt->fetchAll();
} catch (PDOException $e) { 
    $entrepots = [];
}

$total = count($transferts);
$en_attente = 0;
foreach ($transferts as $t) { 
    if ($t['statut'] == 'en_attente') $en_attente++; 
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transferts - Gestionnaire</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #f5f7fa; font-family: 'Segoe UI', sans-serif; }
        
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
        .sidebar-header h5 { font-weight: 600; }
        .sidebar-menu { list-style: none; padding: 0; margin: 0; flex: 1; padding-bottom: 20px; }
        .sidebar-menu li a { display: block; padding: 12px 20px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s; font-size: 14px; }
        .sidebar-menu li a:hover, .sidebar-menu li a.active { background: rgba(255,255,255,0.1); color: white; border-left: 3px solid #3498db; }
        .sidebar-menu li a i { width: 25px; margin-right: 10px; }
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.2); margin-top: auto; }
        
        .main-content { margin-left: 260px; padding: 30px; min-height: 100vh; }
        
        .btn-add { background: #3498db; color: white; border: none; padding: 10px 24px; border-radius: 8px; cursor: pointer; font-weight: 500; display: inline-flex; align-items: center; gap: 8px; }
        .btn-add:hover { background: #2980b9; transform: translateY(-2px); }
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 16px; padding: 20px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05); transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-3px); }
        .stat-value { font-size: 32px; font-weight: bold; margin-bottom: 8px; color: #2c3e50; }
        .stat-value.text-warning { color: #f39c12; }
        .stat-value.text-success { color: #27ae60; }
        
        .card { background: white; border-radius: 16px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.05); overflow: hidden; margin-bottom: 20px; }
        .card-header { background: white; border-bottom: 1px solid #e9ecef; padding: 18px 24px; }
        .card-header h5 { margin: 0; font-size: 18px; font-weight: 600; color: #2c3e50; }
        
        .table-responsive { overflow-x: auto; }
        .table { width: 100%; margin-bottom: 0; border-collapse: collapse; }
        .table th { 
            padding: 14px 16px; 
            font-size: 12px; 
            font-weight: 700; 
            background: #f8fafc; 
            color: #4a5568; 
            text-transform: uppercase; 
            border-bottom: 2px solid #e9ecef; 
            text-align: left; 
        }
        .table td { 
            padding: 14px 16px; 
            font-size: 13px; 
            border-bottom: 1px solid #f1f5f9; 
            vertical-align: middle; 
        }
        .table tbody tr:hover { background: #f8fafc; }
        .table code { background: #f1f3f5; padding: 4px 8px; border-radius: 6px; font-size: 12px; }
        
        .badge { padding: 5px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-block; }
        .badge-attente { background: #fef3c7; color: #b45309; }
        .badge-complete { background: #dcfce7; color: #166534; }
        
        .alert { border-radius: 12px; padding: 12px 20px; margin-bottom: 20px; border: none; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-danger { background: #f8d7da; color: #721c24; }
        
        .btn-sm { padding: 4px 8px; font-size: 12px; border-radius: 6px; margin: 0 2px; cursor: pointer; }
        .btn-success { background: #27ae60; border: none; color: white; }
        .btn-success:hover { background: #229954; }
        .btn-danger { background: #e74c3c; border: none; color: white; }
        .btn-danger:hover { background: #c0392b; }
        
        .modal-content { border-radius: 16px; border: none; }
        .modal-header { background: #f8fafc; border-bottom: 1px solid #e9ecef; padding: 20px 24px; }
        .modal-body { padding: 24px; }
        .modal-footer { border-top: 1px solid #e9ecef; padding: 16px 24px; }
        .form-label { font-weight: 500; font-size: 13px; margin-bottom: 6px; color: #4a5568; }
        .form-control, .form-select { border-radius: 8px; border: 1px solid #e2e8f0; padding: 8px 12px; font-size: 14px; }
        
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; padding: 20px; } .stats-grid { grid-template-columns: 1fr; } }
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
        <li><a href="transferts.php" class="active"><i class="fas fa-exchange-alt"></i> Transferts</a></li>
        <li><a href="alertes.php"><i class="fas fa-bell"></i> Alertes</a></li>
    </ul>
    <div class="sidebar-footer">
        <a href="../logout.php" class="text-white-50"><i class="fas fa-sign-out-alt me-2"></i> Déconnexion</a>
    </div>
</div>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1><i class="fas fa-exchange-alt me-2" style="color: #3498db;"></i>Gestion des Transferts</h1>
        <button class="btn-add" onclick="openAddModal()"><i class="fas fa-plus me-2"></i>Nouveau transfert</button>
    </div>
    
    <?php if ($message): ?>
        <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    
    <div class="stats-grid">
        <div class="stat-card"><div class="stat-value"><?= $total ?></div><div class="text-muted">Total transferts</div></div>
        <div class="stat-card"><div class="stat-value text-warning"><?= $en_attente ?></div><div class="text-muted">En attente</div></div>
        <div class="stat-card"><div class="stat-value text-success"><?= $total - $en_attente ?></div><div class="text-muted">Terminés</div></div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h5><i class="fas fa-list me-2"></i>Liste des transferts</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    
                        <th>Référence</th>
                        <th>Produit</th>
                        <th>Source</th>
                        <th>Destination</th>
                        <th>Quantité</th>
                        <th>Statut</th>
                        <th>Date</th>
                        <th>Actions</th>
                
                </thead>
                <tbody>
                    <?php if (empty($transferts)): ?>
                        2
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="fas fa-exchange-alt fa-3x mb-3 d-block"></i>
                                Aucun transfert trouvé
                            2
                        
                    <?php else: ?>
                        <?php foreach ($transferts as $t): ?>
                        
                            <code><?= htmlspecialchars($t['reference']) ?></code>
                            
                                <?= htmlspecialchars($t['produit_nom']) ?><br>
                                <small class="text-muted"><?= htmlspecialchars($t['produit_ref']) ?></small>
                            
                            <?= htmlspecialchars($t['source_nom']) ?>2
                            <?= htmlspecialchars($t['dest_nom']) ?>2
                            <td class="fw-bold"><?= $t['quantite'] ?>2
                            <span class="badge <?= $t['statut'] == 'en_attente' ? 'badge-attente' : 'badge-complete' ?>"><?= $t['statut'] == 'en_attente' ? 'En attente' : 'Terminé' ?></span>2
                            <td class="text-muted"><?= date('d/m/Y', strtotime($t['created_at'])) ?>
                            <td class="actions">
                                <?php if ($t['statut'] == 'en_attente'): ?>
                                    <button onclick="validerTransfert(<?= $t['id'] ?>)" class="btn btn-sm btn-success" title="Valider"><i class="fas fa-check"></i></button>
                                    <button onclick="deleteTransfert(<?= $t['id'] ?>)" class="btn btn-sm btn-danger" title="Supprimer"><i class="fas fa-trash"></i></button>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            
                        
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
             </div>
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
                    <h5><i class="fas fa-exchange-alt me-2 text-primary"></i>Nouveau transfert</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">Produit <span class="text-danger">*</span></label><select name="produit_id" class="form-select" required><option value="">-- Sélectionner --</option><?php foreach ($produits as $p): ?><option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['reference'] . ' - ' . $p['nom']) ?></option><?php endforeach; ?></select></div>
                    <div class="mb-3"><label class="form-label">Entrepôt source <span class="text-danger">*</span></label><select name="source" class="form-select" required><option value="">-- Sélectionner --</option><?php foreach ($entrepots as $e): ?><option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['nom']) ?></option><?php endforeach; ?></select></div>
                    <div class="mb-3"><label class="form-label">Entrepôt destination <span class="text-danger">*</span></label><select name="destination" class="form-select" required><option value="">-- Sélectionner --</option><?php foreach ($entrepots as $e): ?><option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['nom']) ?></option><?php endforeach; ?></select></div>
                    <div class="mb-3"><label class="form-label">Quantité <span class="text-danger">*</span></label><input type="number" name="quantite" class="form-control" min="1" required></div>
                    <div class="mb-3"><label class="form-label">Motif</label><textarea name="motif" class="form-control" rows="2"></textarea></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Créer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal VALIDER -->
<div class="modal fade" id="validerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="valider">
                <input type="hidden" name="transfert_id" id="valider_transfert_id">
                <div class="modal-header">
                    <h5>Valider le transfert</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Confirmez-vous ce transfert ?</p>
                    <p class="text-warning small">Les stocks seront mis à jour automatiquement.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-success">Confirmer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal SUPPRIMER -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="transfert_id" id="delete_transfert_id">
                <div class="modal-header">
                    <h5>Supprimer le transfert</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Supprimer ce transfert ?</p>
                    <p class="text-danger small">Cette action est irréversible.</p>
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
    let addModal, validerModal, deleteModal;
    document.addEventListener('DOMContentLoaded', function() {
        addModal = new bootstrap.Modal(document.getElementById('addModal'));
        validerModal = new bootstrap.Modal(document.getElementById('validerModal'));
        deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
    });
    
    function openAddModal() { addModal.show(); }
    
    function validerTransfert(id) {
        document.getElementById('valider_transfert_id').value = id;
        validerModal.show();
    }
    
    function deleteTransfert(id) {
        document.getElementById('delete_transfert_id').value = id;
        deleteModal.show();
    }
</script>
</body>
</html>