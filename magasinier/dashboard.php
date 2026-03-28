<?php
// magasinier/dashboard.php - Tableau de bord du magasinier (CORRIGÉ)
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('MAGASINIER');

// Récupérer les informations de l'utilisateur
$user_nom = $_SESSION['user_nom'] ?? 'Magasinier';
$user_prenom = $_SESSION['user_prenom'] ?? '';

// ========== STATISTIQUES ==========

// Nombre de réceptions en attente
$stmt = $pdo->query("SELECT COUNT(*) FROM receptions WHERE statut = 'brouillon'");
$receptions_attente = $stmt->fetchColumn();

// Nombre de commandes à préparer
$stmt = $pdo->query("SELECT COUNT(*) FROM commandes WHERE statut IN ('confirmee', 'preparation')");
$commandes_a_preparer = $stmt->fetchColumn();

// Nombre de produits en stock faible
$stmt = $pdo->query("
    SELECT COUNT(DISTINCT p.id) 
    FROM produits p 
    INNER JOIN stocks s ON p.id = s.produit_id 
    WHERE s.quantite_disponible <= p.seuil_alerte 
    AND s.quantite_disponible > 0 
    AND p.actif = 1
");
$stock_faible = $stmt->fetchColumn();

// Nombre de produits en rupture
$stmt = $pdo->query("
    SELECT COUNT(DISTINCT p.id) 
    FROM produits p 
    INNER JOIN stocks s ON p.id = s.produit_id 
    WHERE s.quantite_disponible <= 0 
    AND p.actif = 1
");
$rupture_stock = $stmt->fetchColumn();

// Nombre d'alertes actives (synchronisé avec la table alertes)
$stmt = $pdo->query("SELECT COUNT(*) FROM alertes WHERE statut = 'active'");
$alertes_actives = $stmt->fetchColumn();

// ========== RÉCEPTIONS EN ATTENTE ==========
$receptions = [];
try {
    $stmt = $pdo->query("
        SELECT r.id, r.reference, r.date_reception, f.nom as fournisseur_nom,
               COUNT(lr.id) as nb_produits
        FROM receptions r
        LEFT JOIN fournisseurs f ON r.fournisseur_id = f.id
        LEFT JOIN lignes_reception lr ON r.id = lr.reception_id
        WHERE r.statut = 'brouillon'
        GROUP BY r.id
        ORDER BY r.date_reception DESC
        LIMIT 5
    ");
    $receptions = $stmt->fetchAll();
} catch (PDOException $e) { $receptions = []; }

// ========== COMMANDES À PRÉPARER ==========
$commandes = [];
try {
    $stmt = $pdo->query("
        SELECT c.id, c.reference, c.date_commande, c.statut,
               cl.nom as client_nom, cl.prenom as client_prenom,
               COUNT(lc.id) as nb_produits,
               SUM(lc.quantite) as nb_articles
        FROM commandes c
        LEFT JOIN clients cl ON c.client_id = cl.id
        LEFT JOIN lignes_commande lc ON c.id = lc.commande_id
        WHERE c.statut IN ('confirmee', 'preparation')
        GROUP BY c.id
        ORDER BY c.date_commande DESC
        LIMIT 5
    ");
    $commandes = $stmt->fetchAll();
} catch (PDOException $e) { $commandes = []; }

// ========== PRODUITS EN STOCK FAIBLE ==========
$produits_critiques = [];
try {
    $stmt = $pdo->query("
        SELECT p.id, p.reference, p.libelle as nom, p.seuil_alerte,
               COALESCE(SUM(s.quantite_disponible), 0) as stock_total
        FROM produits p
        LEFT JOIN stocks s ON p.id = s.produit_id
        WHERE p.actif = 1
        GROUP BY p.id
        HAVING stock_total <= p.seuil_alerte
        ORDER BY stock_total ASC
        LIMIT 10
    ");
    $produits_critiques = $stmt->fetchAll();
} catch (PDOException $e) { $produits_critiques = []; }

// ========== ALERTES ACTIVES ==========
$alertes = [];
try {
    $stmt = $pdo->query("
        SELECT a.*, p.libelle, p.reference, p.seuil_alerte,
               s.quantite_disponible, e.nom as entrepot_nom
        FROM alertes a
        JOIN produits p ON a.produit_id = p.id
        JOIN stocks s ON p.id = s.produit_id AND a.entrepot_id = s.entrepot_id
        JOIN entrepots e ON a.entrepot_id = e.id
        WHERE a.statut = 'active'
        ORDER BY a.niveau DESC, a.date_creation DESC
        LIMIT 5
    ");
    $alertes = $stmt->fetchAll();
} catch (PDOException $e) { $alertes = []; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord - Magasinier</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #f5f7fa; font-family: 'Segoe UI', sans-serif; }
        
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
            transition: transform 0.3s; 
            cursor: pointer; 
        }
        
        .stat-card:hover { 
            transform: translateY(-3px); 
            box-shadow: 0 8px 20px rgba(0,0,0,0.1); 
        }
        
        .stat-value { 
            font-size: 32px; 
            font-weight: bold; 
            margin-bottom: 8px; 
        }
        
        .stat-icon { 
            font-size: 40px; 
            margin-bottom: 10px; 
            color: #3498db; 
        }
        
        /* Cards */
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
        
        /* Tables */
        .table-responsive { 
            overflow-x: auto; 
        }
        
        .table { 
            width: 100%; 
            margin-bottom: 0; 
            border-collapse: collapse; 
        }
        
        .table th { 
            padding: 12px 16px; 
            font-size: 12px; 
            font-weight: 700; 
            background: #f8fafc; 
            color: #4a5568; 
            text-transform: uppercase; 
            border-bottom: 2px solid #e9ecef; 
            text-align: left; 
        }
        
        .table td { 
            padding: 12px 16px; 
            font-size: 13px; 
            border-bottom: 1px solid #f1f5f9; 
            vertical-align: middle; 
        }
        
        .table tbody tr:hover { 
            background: #f8fafc; 
            cursor: pointer; 
        }
        
        /* Badges */
        .badge { 
            padding: 5px 12px; 
            border-radius: 20px; 
            font-size: 11px; 
            font-weight: 600; 
        }
        
        .badge-warning { 
            background: #fef3c7; 
            color: #b45309; 
        }
        
        .badge-danger { 
            background: #fee2e2; 
            color: #dc2626; 
        }
        
        .badge-info { 
            background: #e0e7ff; 
            color: #4f46e5; 
        }
        
        .stock-low { 
            color: #f59e0b; 
            font-weight: bold; 
        }
        
        .stock-rupture { 
            color: #dc2626; 
            font-weight: bold; 
        }
        
        .alert-critique { 
            border-left: 4px solid #dc2626; 
            background: #fee2e2; 
        }
        
        .alert-warning { 
            border-left: 4px solid #f59e0b; 
            background: #fef3c7; 
        }
        
        /* Welcome Section */
        .welcome-section { 
            background: linear-gradient(135deg, #3498db 0%, #2c3e50 100%); 
            border-radius: 16px; 
            padding: 25px 30px; 
            margin-bottom: 30px; 
            color: white; 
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
        <h5><i class="fas fa-chart-line me-2"></i>Magasinier</h5>
        <small>WarehousePro</small>
    </div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php" class="active"><i class="fas fa-chart-pie"></i> Tableau de bord</a></li>
        <li><a href="receptions.php"><i class="fas fa-truck-loading"></i> Réceptions</a></li>
        <li><a href="commandes.php"><i class="fas fa-shopping-cart"></i> Préparer commandes</a></li>
        <li><a href="inventaire.php"><i class="fas fa-clipboard-list"></i> Inventaire</a></li>
        <li><a href="stocks.php"><i class="fas fa-chart-line"></i> Consulter stocks</a></li>
        <li><a href="transferts.php"><i class="fas fa-exchange-alt"></i> Transferts</a></li>
    </ul>
    <div class="sidebar-footer">
        <a href="../logout.php" class="text-white-50 text-decoration-none"><i class="fas fa-sign-out-alt me-2"></i> Déconnexion</a>
    </div>
</div>

<div class="main-content">
    <div class="welcome-section">
        <h2><i class="fas fa-user-check me-2"></i>Bonjour, <?= htmlspecialchars($user_prenom . ' ' . $user_nom) ?></h2>
        <p>Tableau de bord - Gestion des stocks et préparation des commandes</p>
    </div>
    
    <div class="stats-grid">
        <div class="stat-card" onclick="window.location.href='receptions.php'">
            <div class="stat-icon"><i class="fas fa-truck-loading"></i></div>
            <div class="stat-value"><?= $receptions_attente ?></div>
            <div class="stat-label">Réceptions à traiter</div>
        </div>
        <div class="stat-card" onclick="window.location.href='commandes.php'">
            <div class="stat-icon"><i class="fas fa-shopping-cart"></i></div>
            <div class="stat-value"><?= $commandes_a_preparer ?></div>
            <div class="stat-label">Commandes à préparer</div>
        </div>
        <div class="stat-card" onclick="window.location.href='stocks.php?filter=low'">
            <div class="stat-icon"><i class="fas fa-exclamation-triangle" style="color: #f59e0b;"></i></div>
            <div class="stat-value text-warning"><?= $stock_faible ?></div>
            <div class="stat-label">Stock faible</div>
        </div>
        <div class="stat-card" onclick="window.location.href='stocks.php?filter=rupture'">
            <div class="stat-icon"><i class="fas fa-times-circle" style="color: #dc2626;"></i></div>
            <div class="stat-value text-danger"><?= $rupture_stock ?></div>
            <div class="stat-label">Rupture de stock</div>
        </div>
    </div>
    
    <!-- Alertes actives -->
    <?php if ($alertes_actives > 0): ?>
    <div class="card mb-4">
        <div class="card-header">
            <h5><i class="fas fa-bell me-2" style="color: #f39c12;"></i>Alertes actives <span class="badge bg-danger ms-2"><?= $alertes_actives ?></span></h5>
        </div>
        <div class="card-body p-0">
            <?php foreach ($alertes as $alerte): ?>
                <div class="p-3 border-bottom <?= $alerte['niveau'] == 'critique' ? 'alert-critique' : 'alert-warning' ?>">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <strong class="text-uppercase small">
                                <?php if ($alerte['type_alerte'] == 'rupture'): ?>
                                    🔴 RUPTURE DE STOCK
                                <?php elseif ($alerte['type_alerte'] == 'stock_critique'): ?>
                                    🟠 STOCK CRITIQUE
                                <?php else: ?>
                                    🟡 STOCK FAIBLE
                                <?php endif; ?>
                            </strong>
                            <div class="mt-1">
                                <strong><?= htmlspecialchars($alerte['libelle']) ?></strong>
                                <small class="text-muted d-block">
                                    Réf: <?= htmlspecialchars($alerte['reference']) ?> | 
                                    Stock: <?= $alerte['quantite_disponible'] ?> unités | 
                                    Seuil: <?= $alerte['seuil_alerte'] ?> | 
                                    Entrepôt: <?= htmlspecialchars($alerte['entrepot_nom']) ?>
                                </small>
                            </div>
                        </div>
                        <a href="stocks.php?produit=<?= $alerte['produit_id'] ?>" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-box-open me-1"></i>Voir
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-truck-loading me-2 text-primary"></i>Réceptions en attente</h5>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            32
                                <th>Référence</th>
                                <th>Fournisseur</th>
                                <th>Date</th>
                                <th>Produits</th>
                            32
                        </thead>
                        <tbody>
                            <?php if (empty($receptions)): ?>
                                32
                                    <td colspan="4" class="text-center py-4 text-muted">
                                        <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                        Aucune réception en attente
                                    2
                                2
                            <?php else: ?>
                                <?php foreach ($receptions as $r): ?>
                                <tr onclick="window.location.href='reception_details.php?id=<?= $r['id'] ?>'">
                                    <td><code><?= htmlspecialchars($r['reference']) ?></code></td>
                                    <td><?= htmlspecialchars($r['fournisseur_nom'] ?? '-') ?></td>
                                    <td><?= date('d/m/Y', strtotime($r['date_reception'])) ?></td>
                                    <td><?= $r['nb_produits'] ?> produits</td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-shopping-cart me-2 text-primary"></i>Commandes à préparer</h5>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            32
                                <th>Référence</th>
                                <th>Client</th>
                                <th>Date</th>
                                <th>Articles</th>
                            32
                        </thead>
                        <tbody>
                            <?php if (empty($commandes)): ?>
                                2
                                    <td colspan="4" class="text-center py-4 text-muted">
                                        <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                        Aucune commande à préparer
                                    2
                                2
                            <?php else: ?>
                                <?php foreach ($commandes as $c): ?>
                                <tr onclick="window.location.href='commande_preparer.php?id=<?= $c['id'] ?>'">
                                    <td><code><?= htmlspecialchars($c['reference']) ?></code></td>
                                    <td><?= htmlspecialchars($c['client_nom'] . ' ' . $c['client_prenom']) ?></td>
                                    <td><?= date('d/m/Y', strtotime($c['date_commande'])) ?></td>
                                    <td><?= $c['nb_articles'] ?> articles</td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row mt-3">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-exclamation-triangle me-2 text-warning"></i>Alertes stock critique</h5>
                </div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            32
                                <th>Référence</th>
                                <th>Produit</th>
                                <th>Stock actuel</th>
                                <th>Seuil alerte</th>
                                <th>Statut</th>
                            32
                        </thead>
                        <tbody>
                            <?php if (empty($produits_critiques)): ?>
                                2
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        <i class="fas fa-check-circle fa-2x mb-2 d-block text-success"></i>
                                        Aucun produit en stock critique
                                    2
                                2
                            <?php else: ?>
                                <?php foreach ($produits_critiques as $p): 
                                    $stock_class = ($p['stock_total'] <= 0) ? 'stock-rupture' : 'stock-low';
                                    $statut = ($p['stock_total'] <= 0) ? 'Rupture' : 'Stock faible';
                                ?>
                                <tr onclick="window.location.href='produit_details.php?id=<?= $p['id'] ?>'">
                                    <td><code><?= htmlspecialchars($p['reference']) ?></code></td>
                                    <td><strong><?= htmlspecialchars($p['nom']) ?></strong></td>
                                    <td class="<?= $stock_class ?>"><?= number_format($p['stock_total']) ?> unités</td>
                                    <td><?= $p['seuil_alerte'] ?> unités</td>
                                    <td><span class="badge <?= $p['stock_total'] <= 0 ? 'badge-danger' : 'badge-warning' ?>"><?= $statut ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>