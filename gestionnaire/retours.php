<?php
// gestionnaire/retours.php - Gestion des retours clients (VERSION FINALE CORRIGÉE)
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('GESTIONNAIRE');

$message = '';
$error = '';

// ========== AJOUTER RETOUR ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $commande_id = intval($_POST['commande_id'] ?? 0);
    $type = $_POST['type'] ?? 'retour';
    $motif = trim($_POST['motif'] ?? '');
    $produits = $_POST['produits'] ?? [];
    $quantites = $_POST['quantites'] ?? [];
    $etats = $_POST['etats'] ?? [];
    
    if ($commande_id <= 0 || empty($produits)) {
        $error = "Veuillez sélectionner une commande et au moins un produit";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT client_id FROM commandes WHERE id = ?");
            $stmt->execute([$commande_id]);
            $client_id = $stmt->fetchColumn();
            
            $ref = 'RET-' . date('Ymd') . '-' . rand(1000, 9999);
            $montant_total = 0;
            
            $stmt = $pdo->prepare("
                INSERT INTO retours (reference, commande_id, client_id, date_retour, type, motif, statut, montant_remboursement, created_by, created_at) 
                VALUES (?, ?, ?, CURDATE(), ?, ?, 'en_attente', 0, ?, NOW())
            ");
            $stmt->execute([$ref, $commande_id, $client_id, $type, $motif, $_SESSION['user_id']]);
            $retour_id = $pdo->lastInsertId();
            
            foreach ($produits as $i => $produit_id) {
                if ($produit_id > 0 && $quantites[$i] > 0) {
                    $stmt = $pdo->prepare("SELECT prix_unitaire FROM produits WHERE id = ?");
                    $stmt->execute([$produit_id]);
                    $prix = $stmt->fetchColumn();
                    $remboursement = $prix * $quantites[$i];
                    $montant_total += $remboursement;
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO lignes_retour (retour_id, produit_id, quantite, etat, remboursement) 
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$retour_id, $produit_id, $quantites[$i], $etats[$i], $remboursement]);
                }
            }
            
            $stmt = $pdo->prepare("UPDATE retours SET montant_remboursement = ? WHERE id = ?");
            $stmt->execute([$montant_total, $retour_id]);
            
            $_SESSION['message'] = "Retour créé avec succès";
            header('Location: retours.php');
            exit();
        } catch (PDOException $e) {
            $error = "Erreur: " . $e->getMessage();
        }
    }
}

// ========== TRAITER RETOUR ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $id = intval($_POST['retour_id'] ?? 0);
    
    if ($id <= 0) {
        $error = "ID de retour invalide";
    } else {
        try {
            switch ($_POST['action']) {
                case 'approuver':
                    $stmt = $pdo->prepare("UPDATE retours SET statut = 'approuve' WHERE id = ?");
                    $stmt->execute([$id]);
                    $_SESSION['message'] = "Retour approuvé avec succès";
                    break;
                    
                case 'refuser':
                    $stmt = $pdo->prepare("UPDATE retours SET statut = 'refuse' WHERE id = ?");
                    $stmt->execute([$id]);
                    $_SESSION['message'] = "Retour refusé";
                    break;
                    
                case 'traiter':
                    $montant = floatval($_POST['montant_remboursement'] ?? 0);
                    $stmt = $pdo->prepare("UPDATE retours SET statut = 'traite', montant_remboursement = ?, traite_le = NOW(), traite_par = ? WHERE id = ?");
                    $stmt->execute([$montant, $_SESSION['user_id'], $id]);
                    $_SESSION['message'] = "Retour traité avec succès";
                    break;
                    
                case 'delete':
                    $stmt = $pdo->prepare("DELETE FROM lignes_retour WHERE retour_id = ?");
                    $stmt->execute([$id]);
                    $stmt = $pdo->prepare("DELETE FROM retours WHERE id = ?");
                    $stmt->execute([$id]);
                    $_SESSION['message'] = "Retour supprimé avec succès";
                    break;
            }
            header('Location: retours.php');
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

// Récupérer tous les retours
$retours = [];
try {
    $stmt = $pdo->query("
        SELECT r.*, 
               c.reference as commande_ref,
               cl.nom as client_nom, 
               cl.prenom as client_prenom,
               (SELECT COUNT(*) FROM lignes_retour WHERE retour_id = r.id) as nb_produits
        FROM retours r
        LEFT JOIN commandes c ON r.commande_id = c.id
        LEFT JOIN clients cl ON r.client_id = cl.id
        ORDER BY 
            CASE r.statut 
                WHEN 'en_attente' THEN 1
                WHEN 'approuve' THEN 2
                WHEN 'traite' THEN 3
                WHEN 'refuse' THEN 4
            END,
            r.created_at DESC
    ");
    $retours = $stmt->fetchAll();
} catch (PDOException $e) { 
    $retours = []; 
    $error = "Erreur: " . $e->getMessage();
}

// Récupérer les commandes LIVRÉES pour le select (uniquement celles qui peuvent être retournées)
$commandes_livrees = [];
try {
    $stmt = $pdo->query("
        SELECT c.id, c.reference, cl.nom, cl.prenom 
        FROM commandes c
        LEFT JOIN clients cl ON c.client_id = cl.id
        WHERE c.statut = 'livree'
        ORDER BY c.created_at DESC
    ");
    $commandes_livrees = $stmt->fetchAll();
} catch (PDOException $e) {
    $commandes_livrees = [];
}

// Récupérer les produits pour le select
$produits_liste = [];
try {
    $stmt = $pdo->query("SELECT id, libelle, reference FROM produits WHERE actif = 1 ORDER BY libelle");
    $produits_liste = $stmt->fetchAll();
} catch (PDOException $e) {
    $produits_liste = [];
}

// Récupérer un retour spécifique pour visualisation (AJAX)
if (isset($_GET['get_retour']) && is_numeric($_GET['get_retour'])) {
    $retour_id = intval($_GET['get_retour']);
    try {
        $stmt = $pdo->prepare("
            SELECT r.*, 
                   c.reference as commande_ref,
                   cl.nom as client_nom, 
                   cl.prenom as client_prenom
            FROM retours r
            LEFT JOIN commandes c ON r.commande_id = c.id
            LEFT JOIN clients cl ON r.client_id = cl.id
            WHERE r.id = ?
        ");
        $stmt->execute([$retour_id]);
        $retour = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $stmt = $pdo->prepare("
            SELECT lr.*, p.libelle, p.reference, p.prix_unitaire
            FROM lignes_retour lr
            JOIN produits p ON lr.produit_id = p.id
            WHERE lr.retour_id = ?
        ");
        $stmt->execute([$retour_id]);
        $lignes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        header('Content-Type: application/json');
        echo json_encode(['retour' => $retour, 'lignes' => $lignes]);
        exit();
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['error' => $e->getMessage()]);
        exit();
    }
}

// Statistiques
$total = count($retours);
$en_attente = $approuves = $refuses = $traites = 0;
foreach ($retours as $r) {
    if ($r['statut'] == 'en_attente') $en_attente++;
    elseif ($r['statut'] == 'approuve') $approuves++;
    elseif ($r['statut'] == 'refuse') $refuses++;
    elseif ($r['statut'] == 'traite') $traites++;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Retours - Gestionnaire</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #f5f7fa; font-family: 'Segoe UI', sans-serif; }
        .sidebar { width: 260px; position: fixed; left: 0; top: 0; height: 100vh; background: linear-gradient(135deg, #2c3e50 0%, #1a2632 100%); color: white; z-index: 1000; display: flex; flex-direction: column; overflow-y: auto; }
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
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 16px; padding: 20px; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
        .stat-value { font-size: 32px; font-weight: bold; margin-bottom: 8px; color: #2c3e50; }
        .card { background: white; border-radius: 16px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.05); overflow: hidden; margin-bottom: 20px; }
        .card-header { background: white; border-bottom: 1px solid #e9ecef; padding: 18px 24px; }
        .card-header h5 { margin: 0; font-size: 18px; font-weight: 600; color: #2c3e50; }
        .table-responsive { overflow-x: auto; }
        .table { width: 100%; margin-bottom: 0; border-collapse: collapse; }
        .table th { padding: 14px 16px; font-size: 12px; font-weight: 700; background: #f8fafc; color: #4a5568; text-transform: uppercase; border-bottom: 2px solid #e9ecef; text-align: left; }
        .table td { padding: 14px 16px; font-size: 13px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        .table code { background: #f1f3f5; padding: 4px 8px; border-radius: 6px; font-size: 12px; }
        .badge { padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-block; }
        .badge-attente { background: #fef3c7; color: #b45309; }
        .badge-approuve { background: #dcfce7; color: #166534; }
        .badge-refuse { background: #fee2e2; color: #dc2626; }
        .badge-traite { background: #e2e8f0; color: #475569; }
        .alert { border-radius: 12px; padding: 12px 20px; margin-bottom: 20px; border: none; }
        .alert-success { background: #d4edda; color: #155724; }
        .alert-danger { background: #f8d7da; color: #721c24; }
        .btn-sm { padding: 4px 8px; font-size: 12px; border-radius: 6px; margin: 0 2px; cursor: pointer; }
        .btn-outline-info { border: 1px solid #17a2b8; color: #17a2b8; background: transparent; }
        .btn-outline-info:hover { background: #17a2b8; color: white; }
        .btn-outline-primary { border: 1px solid #3498db; color: #3498db; background: transparent; }
        .btn-outline-primary:hover { background: #3498db; color: white; }
        .btn-outline-danger { border: 1px solid #e74c3c; color: #e74c3c; background: transparent; }
        .btn-outline-danger:hover { background: #e74c3c; color: white; }
        .btn-success { background: #27ae60; color: white; border: none; }
        .btn-danger { background: #e74c3c; color: white; border: none; }
        .produit-row { background: #f8fafc; padding: 10px; border-radius: 8px; margin-bottom: 10px; }
        .modal-content { border-radius: 16px; border: none; }
        .modal-header { background: #f8fafc; border-bottom: 1px solid #e9ecef; padding: 20px 24px; }
        .modal-body { padding: 24px; }
        .form-label { font-weight: 500; font-size: 13px; margin-bottom: 6px; }
        .form-control, .form-select { border-radius: 8px; border: 1px solid #e2e8f0; padding: 8px 12px; font-size: 14px; }
        .detail-row { display: flex; padding: 8px 0; border-bottom: 1px solid #e9ecef; }
        .detail-label { width: 130px; font-weight: 600; color: #4a5568; }
        .detail-value { flex: 1; color: #2c3e50; }
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; padding: 20px; } .stats-grid { grid-template-columns: repeat(2, 1fr); } }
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
        <li><a href="retours.php" class="active"><i class="fas fa-undo-alt"></i> Retours</a></li>
        <li><a href="zones.php"><i class="fas fa-layer-group"></i> Zones</a></li>
        <li><a href="emplacements.php"><i class="fas fa-map-marker-alt"></i> Emplacements</a></li>
        <li><a href="categories.php"><i class="fas fa-tags"></i> Catégories</a></li>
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
        <h1><i class="fas fa-undo-alt me-2" style="color: #f59e0b;"></i>Gestion des Retours</h1>
        <button class="btn-add" onclick="openAddModal()"><i class="fas fa-plus me-2"></i>Nouveau retour</button>
    </div>
    
    <?php if ($message): ?>
        <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    
    <div class="stats-grid">
        <div class="stat-card"><div class="stat-value"><?= $total ?></div><div class="text-muted">Total retours</div></div>
        <div class="stat-card"><div class="stat-value text-warning"><?= $en_attente ?></div><div class="text-muted">En attente</div></div>
        <div class="stat-card"><div class="stat-value text-success"><?= $approuves ?></div><div class="text-muted">Approuvés</div></div>
        <div class="stat-card"><div class="stat-value text-secondary"><?= $traites ?></div><div class="text-muted">Traités</div></div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h5><i class="fas fa-list me-2"></i>Liste des retours</h5>
        </div>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Commande</th>
                        <th>Client</th>
                        <th>Type</th>
                        <th>Montant</th>
                        <th>Statut</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($retours)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">Aucun retour trouvé</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($retours as $r): 
                            $badge_class = match($r['statut']) { 
                                'en_attente' => 'badge-attente', 
                                'approuve' => 'badge-approuve', 
                                'refuse' => 'badge-refuse',
                                'traite' => 'badge-traite',
                                default => 'badge-attente' 
                            };
                            $badge_label = match($r['statut']) { 
                                'en_attente' => 'En attente', 
                                'approuve' => 'Approuvé', 
                                'refuse' => 'Refusé',
                                'traite' => 'Traité',
                                default => ucfirst($r['statut']) 
                            };
                        ?>
                        <tr>
                            <td><code><?= htmlspecialchars($r['reference']) ?></code></td>
                            <td><?= htmlspecialchars($r['commande_ref'] ?? '-') ?></td>
                            <td><strong><?= htmlspecialchars($r['client_nom'] ?? '-') ?></strong></td>
                            <td><?= $r['type'] == 'retour' ? 'Retour' : 'Échange' ?></td>
                            <td class="fw-bold"><?= number_format($r['montant_remboursement'], 2) ?> €</td>
                            <td><span class="badge <?= $badge_class ?>"><?= $badge_label ?></span></td>
                            <td class="text-muted"><?= date('d/m/Y', strtotime($r['created_at'])) ?></td>
                            <td class="actions">
                                <button onclick="viewRetour(<?= $r['id'] ?>)" class="btn btn-sm btn-outline-info" title="Voir"><i class="fas fa-eye"></i></button>
                                <?php if ($r['statut'] == 'en_attente'): ?>
                                    <button onclick="approuverRetour(<?= $r['id'] ?>)" class="btn btn-sm btn-success" title="Approuver"><i class="fas fa-check"></i></button>
                                    <button onclick="refuserRetour(<?= $r['id'] ?>)" class="btn btn-sm btn-danger" title="Refuser"><i class="fas fa-times"></i></button>
                                <?php endif; ?>
                                <?php if ($r['statut'] == 'approuve'): ?>
                                    <button onclick="traiterRetour(<?= $r['id'] ?>, <?= $r['montant_remboursement'] ?>)" class="btn btn-sm btn-outline-primary" title="Traiter"><i class="fas fa-exchange-alt"></i></button>
                                <?php endif; ?>
                                <button onclick="deleteRetour(<?= $r['id'] ?>)" class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal AJOUTER RETOUR -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5><i class="fas fa-plus-circle me-2 text-primary"></i>Nouveau retour</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Commande <span class="text-danger">*</span></label>
                            <select name="commande_id" class="form-select" required>
                                <option value="">-- Sélectionner une commande --</option>
                                <?php foreach ($commandes_livrees as $cmd): ?>
                                    <option value="<?= $cmd['id'] ?>"><?= htmlspecialchars($cmd['reference']) ?> - <?= htmlspecialchars($cmd['nom'] . ' ' . $cmd['prenom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted"><?= count($commandes_livrees) ?> commande(s) livrée(s) disponible(s)</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Type de retour</label>
                            <select name="type" class="form-select">
                                <option value="retour">Retour</option>
                                <option value="echange">Échange</option>
                            </select>
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label">Motif</label>
                            <textarea name="motif" class="form-control" rows="3" placeholder="Expliquez la raison du retour..."></textarea>
                        </div>
                    </div>
                    
                    <hr>
                    <h6><i class="fas fa-boxes me-2"></i>Produits à retourner</h6>
                    <div id="produits_container">
                        <div class="row produit-row mb-2">
                            <div class="col-md-6">
                                <select name="produits[]" class="form-select">
                                    <option value="">-- Sélectionner un produit --</option>
                                    <?php foreach ($produits_liste as $p): ?>
                                        <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['reference'] . ' - ' . $p['libelle']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <input type="number" name="quantites[]" class="form-control" placeholder="Quantité" min="1">
                            </div>
                            <div class="col-md-2">
                                <select name="etats[]" class="form-select">
                                    <option value="bon">Bon état</option>
                                    <option value="abime">Abîmé</option>
                                    <option value="usage">Usagé</option>
                                </select>
                            </div>
                            <div class="col-md-1">
                                <button type="button" class="btn btn-danger btn-sm w-100" onclick="removeProductRow(this)"><i class="fas fa-trash"></i></button>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary mt-2" onclick="addProductRow()"><i class="fas fa-plus me-1"></i>Ajouter un produit</button>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Créer le retour</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal VISUALISATION -->
<div class="modal fade" id="viewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><h5>Détails du retour</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body" id="viewModalBody"><div class="text-center py-4"><div class="spinner-border"></div><p>Chargement...</p></div></div>
            <div class="modal-footer"><button class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button></div>
        </div>
    </div>
</div>

<!-- Modal APPROUVER -->
<div class="modal fade" id="approuverModal" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content"><form method="POST"><input type="hidden" name="action" value="approuver"><input type="hidden" name="retour_id" id="approuver_retour_id"><div class="modal-header"><h5>Approuver le retour</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><p>Approuver ce retour ?</p></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-success">Approuver</button></div></form></div></div>
</div>

<!-- Modal REFUSER -->
<div class="modal fade" id="refuserModal" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content"><form method="POST"><input type="hidden" name="action" value="refuser"><input type="hidden" name="retour_id" id="refuser_retour_id"><div class="modal-header"><h5>Refuser le retour</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><p>Refuser ce retour ?</p></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-danger">Refuser</button></div></form></div></div>
</div>

<!-- Modal TRAITER -->
<div class="modal fade" id="traiterModal" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content"><form method="POST"><input type="hidden" name="action" value="traiter"><input type="hidden" name="retour_id" id="traiter_retour_id"><div class="modal-header"><h5>Traiter le retour</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><label>Montant remboursement (€)</label><input type="number" step="0.01" name="montant_remboursement" id="traiter_montant" class="form-control" required></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Confirmer</button></div></form></div></div>
</div>

<!-- Modal SUPPRIMER -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content"><form method="POST"><input type="hidden" name="action" value="delete"><input type="hidden" name="retour_id" id="delete_retour_id"><div class="modal-header"><h5>Confirmer la suppression</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><p>Supprimer ce retour ?</p></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-danger">Supprimer</button></div></form></div></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    let addModal, viewModal, approuverModal, refuserModal, traiterModal, deleteModal;
    document.addEventListener('DOMContentLoaded', function() {
        addModal = new bootstrap.Modal(document.getElementById('addModal'));
        viewModal = new bootstrap.Modal(document.getElementById('viewModal'));
        approuverModal = new bootstrap.Modal(document.getElementById('approuverModal'));
        refuserModal = new bootstrap.Modal(document.getElementById('refuserModal'));
        traiterModal = new bootstrap.Modal(document.getElementById('traiterModal'));
        deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
    });
    
    function openAddModal() { addModal.show(); }
    
    function addProductRow() {
        const container = document.getElementById('produits_container');
        const newRow = document.createElement('div');
        newRow.className = 'row produit-row mb-2';
        newRow.innerHTML = `
            <div class="col-md-6">
                <select name="produits[]" class="form-select">
                    <option value="">-- Sélectionner un produit --</option>
                    <?php foreach ($produits_liste as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['reference'] . ' - ' . $p['libelle']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <input type="number" name="quantites[]" class="form-control" placeholder="Quantité" min="1">
            </div>
            <div class="col-md-2">
                <select name="etats[]" class="form-select">
                    <option value="bon">Bon état</option>
                    <option value="abime">Abîmé</option>
                    <option value="usage">Usagé</option>
                </select>
            </div>
            <div class="col-md-1">
                <button type="button" class="btn btn-danger btn-sm w-100" onclick="removeProductRow(this)"><i class="fas fa-trash"></i></button>
            </div>
        `;
        container.appendChild(newRow);
    }
    
    function removeProductRow(btn) { btn.closest('.produit-row').remove(); }
    
    function viewRetour(id) {
        const modalBody = document.getElementById('viewModalBody');
        modalBody.innerHTML = '<div class="text-center py-4"><div class="spinner-border"></div><p>Chargement...</p></div>';
        viewModal.show();
        fetch('?get_retour=' + id).then(r=>r.json()).then(data=>{
            if(data.error){ modalBody.innerHTML = '<div class="alert alert-danger">'+data.error+'</div>'; return; }
            let html = '<div class="mb-4"><h6>Informations générales</h6><div class="detail-row"><div class="detail-label">Réf retour:</div><div class="detail-value"><code>'+escapeHtml(data.retour.reference)+'</code></div></div><div class="detail-row"><div class="detail-label">Commande:</div><div class="detail-value">'+escapeHtml(data.retour.commande_ref||'-')+'</div></div><div class="detail-row"><div class="detail-label">Client:</div><div class="detail-value">'+escapeHtml(data.retour.client_nom)+' '+escapeHtml(data.retour.client_prenom||'')+'</div></div><div class="detail-row"><div class="detail-label">Type:</div><div class="detail-value">'+(data.retour.type=='retour'?'Retour':'Échange')+'</div></div><div class="detail-row"><div class="detail-label">Motif:</div><div class="detail-value">'+escapeHtml(data.retour.motif||'-')+'</div></div><div class="detail-row"><div class="detail-label">Date retour:</div><div class="detail-value">'+new Date(data.retour.date_retour).toLocaleDateString('fr-FR')+'</div></div><div class="detail-row"><div class="detail-label">Statut:</div><div class="detail-value"><span class="badge '+getBadgeClass(data.retour.statut)+'">'+getStatutLabel(data.retour.statut)+'</span></div></div><div class="detail-row"><div class="detail-label">Montant remb:</div><div class="detail-value">'+parseFloat(data.retour.montant_remboursement||0).toFixed(2)+' €</div></div></div>';
            if(data.lignes && data.lignes.length){ html += '<h6>Produits retournés</h6><table class="table table-sm"><thead><tr><th>Réf</th><th>Produit</th><th>Qté</th><th>État</th><th>Remb.</th> </thead><tbody>'; data.lignes.forEach(l=>{ html += ' <tr><td><code>'+escapeHtml(l.reference)+'</code></td><td>'+escapeHtml(l.libelle)+'</td><td class="text-end">'+l.quantite+'</td><td>'+(l.etat=='bon'?'Bon':l.etat=='abime'?'Abîmé':'Usagé')+'</td><td class="text-end">'+parseFloat(l.remboursement||0).toFixed(2)+' €</td></tr>'; }); html += '</tbody></table>'; }
            modalBody.innerHTML = html;
        }).catch(e=>{ modalBody.innerHTML = '<div class="alert alert-danger">Erreur de chargement</div>'; });
    }
    
    function approuverRetour(id){ document.getElementById('approuver_retour_id').value=id; approuverModal.show(); }
    function refuserRetour(id){ document.getElementById('refuser_retour_id').value=id; refuserModal.show(); }
    function traiterRetour(id,montant){ document.getElementById('traiter_retour_id').value=id; document.getElementById('traiter_montant').value=montant||0; traiterModal.show(); }
    function deleteRetour(id){ document.getElementById('delete_retour_id').value=id; deleteModal.show(); }
    function getStatutLabel(s){ return {en_attente:'En attente',approuve:'Approuvé',refuse:'Refusé',traite:'Traité'}[s]||s; }
    function getBadgeClass(s){ return {en_attente:'badge-attente',approuve:'badge-approuve',refuse:'badge-refuse',traite:'badge-traite'}[s]||'badge-attente'; }
    function escapeHtml(s){ if(!s)return ''; return s.replace(/[&<>]/g,function(m){ if(m==='&')return'&amp;'; if(m==='<')return'&lt;'; if(m==='>')return'&gt;'; return m;}); }
</script>
</body>
</html>