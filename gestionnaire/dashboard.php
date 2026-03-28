<?php
// gestionnaire/dashboard.php - Dashboard Gestionnaire complet (CORRIGÉ)
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('GESTIONNAIRE');

$user_nom = $_SESSION['user_nom'];

// ========== STATISTIQUES ==========
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM produits WHERE actif = 1");
    $total_products = $stmt->fetchColumn();
} catch (PDOException $e) { $total_products = 0; }

try {
    $stmt = $pdo->query("SELECT SUM(quantite_disponible) FROM stocks");
    $total_stock = $stmt->fetchColumn() ?: 0;
} catch (PDOException $e) { $total_stock = 0; }

try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM receptions WHERE statut = 'brouillon'");
    $receptions_attente = $stmt->fetchColumn();
} catch (PDOException $e) { $receptions_attente = 0; }

try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM commandes WHERE statut IN ('confirmee', 'preparation')");
    $commandes_attente = $stmt->fetchColumn();
} catch (PDOException $e) { $commandes_attente = 0; }

try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM clients WHERE actif = 1");
    $total_clients = $stmt->fetchColumn();
} catch (PDOException $e) { $total_clients = 0; }

try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM fournisseurs WHERE actif = 1");
    $total_fournisseurs = $stmt->fetchColumn();
} catch (PDOException $e) { $total_fournisseurs = 0; }

try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM retours WHERE statut = 'en_attente'");
    $retours_attente = $stmt->fetchColumn();
} catch (PDOException $e) { $retours_attente = 0; }

// ========== ALERTES - CORRIGÉ ==========
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM alertes WHERE statut = 'active'");
    $alertes_actives = $stmt->fetchColumn();
} catch (PDOException $e) { $alertes_actives = 0; }

// ========== DERNIÈRES DONNÉES ==========
$receptions = [];
try {
    $stmt = $pdo->query("SELECT r.*, f.nom as fournisseur_nom FROM receptions r LEFT JOIN fournisseurs f ON r.fournisseur_id = f.id ORDER BY r.created_at DESC LIMIT 5");
    $receptions = $stmt->fetchAll();
} catch (PDOException $e) { $receptions = []; }

$commandes = [];
try {
    $stmt = $pdo->query("SELECT c.* FROM commandes c ORDER BY c.created_at DESC LIMIT 5");
    $commandes = $stmt->fetchAll();
} catch (PDOException $e) { $commandes = []; }

$clients = [];
try {
    $stmt = $pdo->query("SELECT * FROM clients WHERE actif = 1 ORDER BY created_at DESC LIMIT 5");
    $clients = $stmt->fetchAll();
} catch (PDOException $e) { $clients = []; }

$retours = [];
try {
    $stmt = $pdo->query("SELECT r.*, c.nom as client_nom FROM retours r LEFT JOIN clients c ON r.client_id = c.id WHERE r.statut = 'en_attente' ORDER BY r.created_at DESC LIMIT 5");
    $retours = $stmt->fetchAll();
} catch (PDOException $e) { $retours = []; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Gestionnaire - Gestion Stock</title>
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
            background: #2c3e50;
            color: white;
            z-index: 1000;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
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
        }
        
        .sidebar-menu li a {
            display: block;
            padding: 12px 20px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .sidebar-menu li a:hover,
        .sidebar-menu li a.active {
            background: rgba(255,255,255,0.1);
            color: white;
        }
        
        .sidebar-menu li a i {
            width: 25px;
            margin-right: 10px;
        }
        
        .sidebar-footer {
            padding: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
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
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 16px;
            background: white;
            padding: 8px 20px;
            border-radius: 40px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #3498db, #2c3e50);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card h2 {
            font-size: 32px;
            font-weight: 800;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .stat-card .text-muted {
            font-size: 12px;
        }
        
        /* Mini Cards Row */
        .mini-cards-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .mini-card {
            background: white;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }
        
        .mini-card:hover {
            transform: translateY(-3px);
        }
        
        .mini-card .value {
            font-size: 28px;
            font-weight: 800;
            color: #2c3e50;
        }
        
        /* Cards Grid */
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 24px;
            margin-bottom: 30px;
        }
        
        .card-modern {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        
        .card-header-modern {
            padding: 16px 20px;
            border-bottom: 1px solid #e2e8f0;
            background: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .card-header-modern h3 {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
        }
        
        .card-header-modern a {
            color: #3498db;
            text-decoration: none;
            font-size: 12px;
        }
        
        .card-body-modern {
            padding: 0;
            flex: 1;
        }
        
        /* Tables dans les cartes */
        .table-mini {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table-mini th {
            padding: 12px 16px;
            font-size: 11px;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }
        
        .table-mini td {
            padding: 12px 16px;
            font-size: 12px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }
        
        .table-mini tr:last-child td {
            border-bottom: none;
        }
        
        .table-mini tr:hover td {
            background: #f8fafc;
        }
        
        .badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            display: inline-block;
        }
        
        .badge-success {
            background: #dcfce7;
            color: #166534;
        }
        
        .badge-warning {
            background: #fef3c7;
            color: #b45309;
        }
        
        .badge-secondary {
            background: #e2e8f0;
            color: #475569;
        }
        
        .empty-message {
            text-align: center;
            padding: 40px 20px;
            color: #94a3b8;
        }
        
        .empty-message i {
            font-size: 40px;
            margin-bottom: 10px;
            opacity: 0.5;
        }
        
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .mini-cards-row {
                grid-template-columns: repeat(2, 1fr);
            }
            .cards-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .main-content {
                margin-left: 0;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .mini-cards-row {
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
        <li><a href="dashboard.php" class="active"><i class="fas fa-chart-pie"></i> Tableau de bord</a></li>
        <li><a href="produits.php"><i class="fas fa-box"></i> Produits</a></li>
        <li><a href="stocks.php"><i class="fas fa-chart-line"></i> Stocks</a></li>
        <li><a href="receptions.php"><i class="fas fa-truck-loading"></i> Réceptions</a></li>
        <li><a href="commandes.php"><i class="fas fa-shopping-cart"></i> Commandes</a></li>
        <li><a href="clients.php"><i class="fas fa-users"></i> Clients</a></li>
        <li><a href="fournisseurs.php"><i class="fas fa-building"></i> Fournisseurs</a></li>
        <li><a href="retours.php"><i class="fas fa-undo-alt"></i> Retours</a></li>
        <li><a href="zones.php"><i class="fas fa-layer-group"></i> Zones</a></li>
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
        <h1><i class="fas fa-chart-pie me-2" style="color: #3498db;"></i>Dashboard Gestionnaire</h1>
        <div class="user-info">
            <span><?= htmlspecialchars($user_nom) ?></span>
            <div class="user-avatar"><?= strtoupper(substr($user_nom, 0, 1)) ?></div>
        </div>
    </div>
    
    <!-- Statistiques principales -->
    <div class="stats-grid">
        <div class="stat-card">
            <h2><?= number_format($total_products) ?></h2>
            <div class="text-muted">Produits actifs</div>
        </div>
        <div class="stat-card">
            <h2><?= number_format($total_stock) ?></h2>
            <div class="text-muted">Unités en stock</div>
        </div>
        <div class="stat-card">
            <h2 class="text-warning"><?= $receptions_attente ?></h2>
            <div class="text-muted">Réceptions à traiter</div>
        </div>
        <div class="stat-card">
            <h2 class="text-primary"><?= $commandes_attente ?></h2>
            <div class="text-muted">Commandes en cours</div>
        </div>
    </div>
    
    <!-- Deuxième ligne : Clients, Fournisseurs, Retours, Alertes -->
    <div class="mini-cards-row">
        <div class="mini-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="value"><?= number_format($total_clients) ?></div>
                    <div class="text-muted">Clients actifs</div>
                </div>
                <i class="fas fa-users fa-2x text-primary opacity-50"></i>
            </div>
            <div class="mt-2"><a href="clients.php" class="text-decoration-none small">Gérer →</a></div>
        </div>
        <div class="mini-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="value"><?= number_format($total_fournisseurs) ?></div>
                    <div class="text-muted">Fournisseurs actifs</div>
                </div>
                <i class="fas fa-building fa-2x text-success opacity-50"></i>
            </div>
            <div class="mt-2"><a href="fournisseurs.php" class="text-decoration-none small">Gérer →</a></div>
        </div>
        <div class="mini-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="value <?= $retours_attente > 0 ? 'text-warning' : '' ?>"><?= $retours_attente ?></div>
                    <div class="text-muted">Retours en attente</div>
                </div>
                <i class="fas fa-undo-alt fa-2x text-warning opacity-50"></i>
            </div>
            <div class="mt-2"><a href="retours.php" class="text-decoration-none small">Traiter →</a></div>
        </div>
        <div class="mini-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="value <?= $alertes_actives > 0 ? 'text-danger' : '' ?>"><?= $alertes_actives ?></div>
                    <div class="text-muted">Alertes actives</div>
                </div>
                <i class="fas fa-bell fa-2x text-danger opacity-50"></i>
            </div>
            <div class="mt-2"><a href="alertes.php" class="text-decoration-none small">Voir →</a></div>
        </div>
    </div>
    
    <!-- Grille des tableaux - CORRIGÉE -->
    <div class="cards-grid">
        <!-- Dernières réceptions -->
        <div class="card-modern">
            <div class="card-header-modern">
                <h3><i class="fas fa-truck-loading me-2 text-primary"></i>Dernières réceptions</h3>
                <a href="receptions.php">Voir tout →</a>
            </div>
            <div class="card-body-modern">
                <?php if (empty($receptions)): ?>
                    <div class="empty-message">
                        <i class="fas fa-inbox"></i>
                        <p>Aucune réception</p>
                    </div>
                <?php else: ?>
                    <table class="table-mini">
                        <thead>
                            <tr>
                                <th>Réf</th>
                                <th>Fournisseur</th>
                                <th>Date</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($receptions as $r): ?>
                            <tr>
                                <td><code><?= htmlspecialchars($r['reference']) ?></code></td>
                                <td><?= htmlspecialchars($r['fournisseur_nom'] ?? '-') ?></td>
                                <td><?= date('d/m/Y', strtotime($r['date_reception'])) ?></td>
                                <td><span class="badge <?= $r['statut'] == 'complete' ? 'badge-success' : 'badge-warning' ?>"><?= $r['statut'] ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Dernières commandes -->
        <div class="card-modern">
            <div class="card-header-modern">
                <h3><i class="fas fa-shopping-cart me-2 text-primary"></i>Dernières commandes</h3>
                <a href="commandes.php">Voir tout →</a>
            </div>
            <div class="card-body-modern">
                <?php if (empty($commandes)): ?>
                    <div class="empty-message">
                        <i class="fas fa-inbox"></i>
                        <p>Aucune commande</p>
                    </div>
                <?php else: ?>
                    <table class="table-mini">
                        <thead>
                            <tr>
                                <th>Réf</th>
                                <th>Date</th>
                                <th>Total</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($commandes as $c): ?>
                            <tr>
                                <td><code><?= htmlspecialchars($c['reference']) ?></code></td>
                                <td><?= date('d/m/Y', strtotime($c['date_commande'])) ?></td>
                                <td><?= number_format($c['total_ttc'], 2) ?> €</td>
                                <td><span class="badge <?= $c['statut'] == 'livree' ? 'badge-success' : ($c['statut'] == 'preparation' ? 'badge-warning' : 'badge-secondary') ?>"><?= $c['statut'] ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Derniers clients -->
        <div class="card-modern">
            <div class="card-header-modern">
                <h3><i class="fas fa-users me-2 text-primary"></i>Derniers clients</h3>
                <a href="clients.php">Voir tout →</a>
            </div>
            <div class="card-body-modern">
                <?php if (empty($clients)): ?>
                    <div class="empty-message">
                        <i class="fas fa-inbox"></i>
                        <p>Aucun client</p>
                    </div>
                <?php else: ?>
                    <table class="table-mini">
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>Email</th>
                                <th>Téléphone</th>
                                <th>Ville</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($clients as $c): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($c['nom'] . ' ' . $c['prenom']) ?></strong></td>
                                <td><?= htmlspecialchars($c['email']) ?></td>
                                <td><?= htmlspecialchars($c['telephone'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($c['ville'] ?? '-') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Retours en attente -->
        <div class="card-modern">
            <div class="card-header-modern">
                <h3><i class="fas fa-undo-alt me-2 text-warning"></i>Retours en attente</h3>
                <a href="retours.php">Voir tout →</a>
            </div>
            <div class="card-body-modern">
                <?php if (empty($retours)): ?>
                    <div class="empty-message">
                        <i class="fas fa-check-circle"></i>
                        <p>Aucun retour en attente</p>
                    </div>
                <?php else: ?>
                    <table class="table-mini">
                        <thead>
                            <tr>
                                <th>Réf</th>
                                <th>Client</th>
                                <th>Type</th>
                                <th>Montant</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($retours as $r): ?>
                            <tr>
                                <td><code><?= htmlspecialchars($r['reference']) ?></code></td>
                                <td><?= htmlspecialchars($r['client_nom'] ?? '-') ?></td>
                                <td><?= $r['type'] == 'retour' ? 'Retour' : 'Échange' ?></td>
                                <td><?= number_format($r['montant_remboursement'], 2) ?> €</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>