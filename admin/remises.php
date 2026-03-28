<?php
// admin/parametres.php - Paramètres système
require_once '../config/database.php';
require_once '../config/auth.php';

if (!isset($_SESSION['user_id']) || !isAdmin()) {
    header('Location: ../login.php');
    exit();
}

$user_nom = $_SESSION['user_nom'];
$user_prenom = $_SESSION['user_prenom'] ?? '';
$success = '';
$error = '';

// ========== PARAMÈTRES PAR DÉFAUT ==========
$defaults = [
    'nom_entreprise' => 'WarehousePro',
    'devise' => '€',
    'langue' => 'fr',
    'format_date' => 'd/m/Y',
    'logo_url' => '',
    'delai_retour' => 3
];

// ========== CHARGER LES PARAMÈTRES EXISTANTS ==========
$params = [];
try {
    $stmt = $pdo->query("SELECT cle, valeur FROM parametres");
    while ($row = $stmt->fetch()) {
        $params[$row['cle']] = $row['valeur'];
    }
} catch (Exception $e) {}

$params = array_merge($defaults, $params);
$params['delai_retour'] = intval($params['delai_retour']);

// ========== CHARGER LES REMISES DEPUIS LA TABLE remises ==========
$remises = [];
try {
    $stmt = $pdo->query("SELECT * FROM remises WHERE actif = 1 ORDER BY quantite_minimale ASC");
    $remises = $stmt->fetchAll();
} catch (Exception $e) {
    $remises = [];
}

// Si aucune remise n'existe, créer les remises par défaut
if (empty($remises)) {
    try {
        $pdo->exec("
            INSERT INTO remises (nom, type, valeur, quantite_minimale, quantite_maximale, actif) VALUES
            ('Remise 0%', 'pourcentage', 0, 0, 10, 1),
            ('Remise 5%', 'pourcentage', 5, 11, 50, 1),
            ('Remise 10%', 'pourcentage', 10, 51, 999999, 1)
        ");
        // Recharger les remises
        $stmt = $pdo->query("SELECT * FROM remises WHERE actif = 1 ORDER BY quantite_minimale ASC");
        $remises = $stmt->fetchAll();
    } catch (Exception $e) {}
}

// ========== TRAITEMENT DU FORMULAIRE ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $active_tab = $_POST['active_tab'] ?? 'general';
    $errors = [];
    
    // ===== ONGLET GÉNÉRAL =====
    if ($active_tab === 'general') {
        $general_keys = ['nom_entreprise', 'devise', 'langue', 'format_date', 'logo_url'];
        foreach ($general_keys as $cle) {
            if (isset($_POST[$cle])) {
                $valeur = trim($_POST[$cle]);
                $stmt = $pdo->prepare("
                    INSERT INTO parametres (cle, valeur, updated_by, updated_at) 
                    VALUES (?, ?, ?, NOW())
                    ON DUPLICATE KEY UPDATE 
                        valeur = VALUES(valeur),
                        updated_by = VALUES(updated_by),
                        updated_at = NOW()
                ");
                $stmt->execute([$cle, $valeur, $_SESSION['user_id']]);
                $params[$cle] = $valeur;
            }
        }
        $success = "✅ Paramètres généraux enregistrés avec succès";
    }
    
    // ===== ONGLET POLITIQUE DE RETOUR =====
    elseif ($active_tab === 'retour') {
        $delai = intval($_POST['delai_retour'] ?? 3);
        if ($delai < 1 || $delai > 30) {
            $error = "Le délai de retour doit être entre 1 et 30 jours.";
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO parametres (cle, valeur, updated_by, updated_at) 
                VALUES ('delai_retour', ?, ?, NOW())
                ON DUPLICATE KEY UPDATE 
                    valeur = VALUES(valeur),
                    updated_by = VALUES(updated_by),
                    updated_at = NOW()
            ");
            $stmt->execute([$delai, $_SESSION['user_id']]);
            $params['delai_retour'] = $delai;
            $success = "✅ Politique de retour mise à jour !";
        }
    }
    
    // ===== ONGLET REMISES =====
    elseif ($active_tab === 'remises') {
        try {
            // Désactiver toutes les remises existantes
            $stmt = $pdo->prepare("UPDATE remises SET actif = 0 WHERE 1");
            $stmt->execute();
            
            // Créer les nouvelles remises
            $remise_1_min = intval($_POST['remise_1_min'] ?? 0);
            $remise_1_max = intval($_POST['remise_1_max'] ?? 10);
            $remise_1_pct = floatval($_POST['remise_1_pct'] ?? 0);
            
            $remise_2_min = intval($_POST['remise_2_min'] ?? 11);
            $remise_2_max = intval($_POST['remise_2_max'] ?? 50);
            $remise_2_pct = floatval($_POST['remise_2_pct'] ?? 5);
            
            $remise_3_min = intval($_POST['remise_3_min'] ?? 51);
            $remise_3_max = intval($_POST['remise_3_max'] ?? 999999);
            $remise_3_pct = floatval($_POST['remise_3_pct'] ?? 10);
            
            // Vérifications
            if ($remise_1_min > $remise_1_max) $errors[] = "Tranche 1 : minimum supérieur au maximum.";
            if ($remise_1_max >= $remise_2_min) $errors[] = "Tranche 2 doit commencer après la tranche 1.";
            if ($remise_2_min > $remise_2_max) $errors[] = "Tranche 2 : minimum supérieur au maximum.";
            if ($remise_2_max >= $remise_3_min) $errors[] = "Tranche 3 doit commencer après la tranche 2.";
            
            if (empty($errors)) {
                // Insertion des nouvelles remises
                $stmt = $pdo->prepare("
                    INSERT INTO remises (nom, type, valeur, quantite_minimale, quantite_maximale, actif) 
                    VALUES (?, 'pourcentage', ?, ?, ?, 1)
                ");
                $stmt->execute(["Remise {$remise_1_pct}%", $remise_1_pct, $remise_1_min, $remise_1_max]);
                $stmt->execute(["Remise {$remise_2_pct}%", $remise_2_pct, $remise_2_min, $remise_2_max]);
                $stmt->execute(["Remise {$remise_3_pct}%", $remise_3_pct, $remise_3_min, $remise_3_max]);
                
                // Recharger les remises
                $stmt = $pdo->query("SELECT * FROM remises WHERE actif = 1 ORDER BY quantite_minimale ASC");
                $remises = $stmt->fetchAll();
                
                $success = "✅ Règles de remise enregistrées !";
            } else {
                $error = implode('<br>', $errors);
            }
        } catch (Exception $e) {
            $error = "Erreur lors de l'enregistrement: " . $e->getMessage();
        }
    }
}

// ========== RÉCUPÉRER L'HISTORIQUE DES MODIFICATIONS ==========
$historique = [];
try {
    $stmt = $pdo->query("
        SELECT p.*, u.nom, u.prenom, u.email
        FROM parametres p
        LEFT JOIN utilisateurs u ON p.updated_by = u.id
        ORDER BY p.updated_at DESC 
        LIMIT 20
    ");
    $historique = $stmt->fetchAll();
} catch (Exception $e) {}

$remises_historique = [];
try {
    $stmt = $pdo->query("
        SELECT r.*, u.nom, u.prenom
        FROM remises r
        LEFT JOIN utilisateurs u ON 1=0
        ORDER BY r.created_at DESC
        LIMIT 10
    ");
    $remises_historique = $stmt->fetchAll();
} catch (Exception $e) {}

// Mapping des clés pour un affichage plus lisible
$cle_labels = [
    'nom_entreprise' => 'Nom de l\'entreprise',
    'devise' => 'Devise',
    'langue' => 'Langue',
    'format_date' => 'Format de date',
    'logo_url' => 'URL du logo',
    'delai_retour' => 'Délai de retour (jours)'
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paramètres Système - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f5f7fa; font-family: 'Segoe UI', sans-serif; }
        
        /* Sidebar */
        .sidebar { width: 260px; position: fixed; left: 0; top: 0; height: 100vh; background: linear-gradient(135deg, #2c3e50 0%, #1a2632 100%); color: white; z-index: 1000; overflow-y: auto; }
        .sidebar-header { padding: 25px 20px; border-bottom: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.2); }
        .sidebar-header h5 { margin: 0; font-weight: 700; }
        .sidebar-menu { list-style: none; padding: 0; margin: 0; flex: 1; overflow-y: auto; padding-bottom: 20px; }
        .sidebar-menu li a { display: block; padding: 12px 20px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s; font-size: 14px; }
        .sidebar-menu li a:hover, .sidebar-menu li a.active { background: rgba(255,255,255,0.1); color: white; border-left: 3px solid #3498db; }
        .sidebar-menu li a i { width: 25px; margin-right: 10px; }
        .sidebar-footer { padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.2); position: sticky; bottom: 0; margin-top: auto; }
        
        /* Main Content */
        .main-content { margin-left: 260px; padding: 30px; min-height: 100vh; }
        
        /* Header */
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .header h1 { font-size: 28px; font-weight: 700; color: #0f172a; margin: 0; }
        .user-info { display: flex; align-items: center; gap: 16px; background: white; padding: 8px 20px; border-radius: 40px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .user-avatar { width: 40px; height: 40px; background: linear-gradient(135deg, #3498db, #2c3e50); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; }
        
        .page-header { background: white; padding: 20px 24px; border-radius: 16px; margin-bottom: 30px; border-left: 4px solid #3498db; }
        
        /* Tabs */
        .nav-tabs { border-bottom: 2px solid #e2e8f0; margin-bottom: 25px; }
        .nav-tabs .nav-link { border: none; color: #64748b; font-weight: 600; padding: 12px 24px; }
        .nav-tabs .nav-link:hover { color: #3498db; }
        .nav-tabs .nav-link.active { color: #3498db; border-bottom: 2px solid #3498db; background: transparent; }
        
        /* Cards */
        .card-modern { background: white; border-radius: 16px; padding: 25px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 30px; }
        .card-header-modern { border-bottom: 1px solid #e2e8f0; padding-bottom: 15px; margin-bottom: 20px; }
        .card-header-modern h3 { font-size: 18px; font-weight: 600; margin: 0; }
        
        /* Forms */
        .form-control, .form-select { border-radius: 10px; border: 1px solid #e2e8f0; padding: 10px 15px; transition: all 0.3s; width: 100%; }
        .form-control:focus, .form-select:focus { border-color: #3498db; box-shadow: 0 0 0 3px rgba(52,152,219,0.1); outline: none; }
        .form-label { font-weight: 600; font-size: 13px; color: #2c3e50; margin-bottom: 6px; }
        
        /* Timeline */
        .timeline { display: flex; gap: 8px; margin: 20px 0; flex-wrap: wrap; }
        .timeline-item { padding: 8px 16px; border-radius: 30px; font-weight: 600; font-size: 13px; background: #e2e8f0; color: #475569; }
        .timeline-active { background: #3498db; color: white; }
        
        /* Remises */
        .remise-row { display: flex; gap: 15px; align-items: center; background: #f8fafc; padding: 15px; border-radius: 12px; margin-bottom: 15px; flex-wrap: wrap; }
        .remise-badge { padding: 8px 20px; border-radius: 10px; font-weight: bold; color: white; }
        .remise-badge-1 { background: #4361ee; }
        .remise-badge-2 { background: #06d6a0; }
        .remise-badge-3 { background: #ffd166; color: #2c3e50; }
        .remise-input { width: 100px; border-radius: 8px; border: 1px solid #e2e8f0; padding: 8px 12px; }
        
        /* Historique Table */
        .historique-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 0;
        }
        .historique-table th {
            padding: 14px 12px;
            text-align: left;
            font-size: 12px;
            font-weight: 700;
            color: #4a5568;
            background: #f8fafc;
            border-bottom: 2px solid #e9ecef;
            text-transform: uppercase;
        }
        .historique-table td {
            padding: 14px 12px;
            font-size: 13px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }
        .historique-table tbody tr:hover td {
            background: #f8fafc;
        }
        .badge-param {
            background: #e9ecef;
            color: #495057;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }
        .small-code {
            font-size: 10px;
            color: #6c757d;
            margin-top: 4px;
            display: block;
        }
        
        .btn-save { background: #3498db; color: white; border: none; padding: 10px 30px; border-radius: 8px; font-weight: 600; transition: all 0.3s; }
        .btn-save:hover { background: #2980b9; transform: translateY(-2px); }
        
        .alert { border-radius: 12px; border: none; }
        
        @media (max-width: 1200px) { .remise-row { flex-direction: column; align-items: stretch; } .remise-input { width: 100%; } }
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; padding: 20px; } .historique-table th, .historique-table td { padding: 10px 8px; } }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-header">
        <h5><i class="fas fa-crown me-2"></i>Administrateur</h5>
        <small class="text-white-50">WarehousePro</small>
    </div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php"><i class="fas fa-chart-pie"></i> Tableau de bord</a></li>
        <li><a href="utilisateurs.php"><i class="fas fa-users"></i> Utilisateurs</a></li>
        <li><a href="entrepots.php"><i class="fas fa-warehouse"></i> Entrepôts</a></li>
        <li><a href="parametres.php" class="active"><i class="fas fa-cog"></i> Paramètres</a></li>
    </ul>
    <div class="sidebar-footer">
        <a href="../logout.php" class="text-white-50 text-decoration-none"><i class="fas fa-sign-out-alt me-2"></i> Déconnexion</a>
    </div>
</div>

<div class="main-content">
    <div class="header">
        <h1><i class="fas fa-cog me-2" style="color: #3498db;"></i>Paramètres Système</h1>
        <div class="user-info">
            <span><?= htmlspecialchars($user_nom . ' ' . $user_prenom) ?></span>
            <div class="user-avatar"><?= strtoupper(substr($user_nom, 0, 1)) ?></div>
        </div>
    </div>
    
    <div class="page-header">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0">Configuration globale</h5>
                <small class="text-muted">Gérez les paramètres généraux de l'application</small>
            </div>
            <div><i class="fas fa-cog fa-2x text-muted"></i></div>
        </div>
    </div>
    
    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i><?= $success ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i><?= $error ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <ul class="nav nav-tabs" id="settingsTab" role="tablist">
        <li class="nav-item"><button class="nav-link active" id="general-tab" data-bs-toggle="tab" data-bs-target="#general" type="button"><i class="fas fa-building me-2"></i>Général</button></li>
        <li class="nav-item"><button class="nav-link" id="retour-tab" data-bs-toggle="tab" data-bs-target="#retour" type="button"><i class="fas fa-undo-alt me-2"></i>Politique de retour</button></li>
        <li class="nav-item"><button class="nav-link" id="remises-tab" data-bs-toggle="tab" data-bs-target="#remises" type="button"><i class="fas fa-percent me-2"></i>Remises automatiques</button></li>
        <li class="nav-item"><button class="nav-link" id="historique-tab" data-bs-toggle="tab" data-bs-target="#historique" type="button"><i class="fas fa-history me-2"></i>Historique</button></li>
    </ul>
    
    <div class="tab-content">
        <!-- ONGLET GÉNÉRAL -->
        <div class="tab-pane fade show active" id="general">
            <div class="card-modern">
                <div class="card-header-modern">
                    <h3><i class="fas fa-building me-2 text-primary"></i>Identité & Préférences</h3>
                </div>
                <form method="POST">
                    <input type="hidden" name="active_tab" value="general">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nom de l'entreprise</label>
                            <input type="text" name="nom_entreprise" class="form-control" value="<?= htmlspecialchars($params['nom_entreprise']) ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">URL du Logo</label>
                            <input type="url" name="logo_url" class="form-control" value="<?= htmlspecialchars($params['logo_url']) ?>" placeholder="https://example.com/logo.png">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Devise</label>
                            <select name="devise" class="form-select">
                                <option value="€" <?= $params['devise'] === '€' ? 'selected' : '' ?>>Euro (€)</option>
                                <option value="$" <?= $params['devise'] === '$' ? 'selected' : '' ?>>Dollar ($)</option>
                                <option value="£" <?= $params['devise'] === '£' ? 'selected' : '' ?>>Livre (£)</option>
                                <option value="XOF" <?= $params['devise'] === 'XOF' ? 'selected' : '' ?>>Franc CFA (XOF)</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Langue</label>
                            <select name="langue" class="form-select">
                                <option value="fr" <?= $params['langue'] === 'fr' ? 'selected' : '' ?>>Français</option>
                                <option value="en" <?= $params['langue'] === 'en' ? 'selected' : '' ?>>English</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Format de date</label>
                            <select name="format_date" class="form-select">
                                <option value="d/m/Y" <?= $params['format_date'] === 'd/m/Y' ? 'selected' : '' ?>>JJ/MM/AAAA</option>
                                <option value="Y-m-d" <?= $params['format_date'] === 'Y-m-d' ? 'selected' : '' ?>>AAAA-MM-JJ</option>
                                <option value="m/d/Y" <?= $params['format_date'] === 'm/d/Y' ? 'selected' : '' ?>>MM/JJ/AAAA</option>
                            </select>
                        </div>
                    </div>
                    <div class="text-end mt-3">
                        <button type="submit" class="btn-save"><i class="fas fa-save me-2"></i>Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- ONGLET POLITIQUE DE RETOUR -->
        <div class="tab-pane fade" id="retour">
            <div class="card-modern">
                <div class="card-header-modern">
                    <h3><i class="fas fa-undo-alt me-2 text-primary"></i>Délai de retour</h3>
                </div>
                <form method="POST">
                    <input type="hidden" name="active_tab" value="retour">
                    <div class="mb-4">
                        <label class="form-label">Délai maximum de retour (Jours)</label>
                        <input type="number" name="delai_retour" class="form-control" style="width: 150px;" value="<?= $params['delai_retour'] ?>" min="1" max="30" required>
                        <small class="text-muted">Entre 1 et 30 jours</small>
                    </div>
                    
                    <div class="timeline">
                        <div class="timeline-item"><i class="fas fa-shopping-cart"></i> Achat</div>
                        <?php for ($i = 1; $i <= 7; $i++): ?>
                            <div class="timeline-item <?= $params['delai_retour'] >= $i ? 'timeline-active' : '' ?>">Jour <?= $i ?></div>
                        <?php endfor; ?>
                    </div>
                    
                    <p class="text-muted"><i class="fas fa-info-circle me-2"></i> Tout retour au-delà de ce délai sera automatiquement refusé.</p>
                    
                    <div class="text-end mt-3">
                        <button type="submit" class="btn-save"><i class="fas fa-save me-2"></i>Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- ONGLET REMISES AUTOMATIQUES - Utilisation de la table remises -->
        <div class="tab-pane fade" id="remises">
            <div class="card-modern">
                <div class="card-header-modern">
                    <h3><i class="fas fa-percent me-2 text-primary"></i>Règles de remise par quantité</h3>
                </div>
                <form method="POST">
                    <input type="hidden" name="active_tab" value="remises">
                    
                    <?php 
                    // Extraire les valeurs des remises
                    $rem1 = $remises[0] ?? ['quantite_minimale' => 0, 'quantite_maximale' => 10, 'valeur' => 0];
                    $rem2 = $remises[1] ?? ['quantite_minimale' => 11, 'quantite_maximale' => 50, 'valeur' => 5];
                    $rem3 = $remises[2] ?? ['quantite_minimale' => 51, 'quantite_maximale' => 999999, 'valeur' => 10];
                    ?>
                    
                    <div class="remise-row">
                        <div class="remise-badge remise-badge-1">Tranche 1</div>
                        <input type="number" name="remise_1_min" class="remise-input" value="<?= $rem1['quantite_minimale'] ?>" placeholder="Min">
                        <span>à</span>
                        <input type="number" name="remise_1_max" class="remise-input" value="<?= $rem1['quantite_maximale'] ?>" placeholder="Max">
                        <div class="d-flex align-items-center gap-2">
                            <input type="number" step="0.1" name="remise_1_pct" class="remise-input" value="<?= $rem1['valeur'] ?>">
                            <span>%</span>
                        </div>
                    </div>
                    
                    <div class="remise-row">
                        <div class="remise-badge remise-badge-2">Tranche 2</div>
                        <input type="number" name="remise_2_min" class="remise-input" value="<?= $rem2['quantite_minimale'] ?>" placeholder="Min">
                        <span>à</span>
                        <input type="number" name="remise_2_max" class="remise-input" value="<?= $rem2['quantite_maximale'] ?>" placeholder="Max">
                        <div class="d-flex align-items-center gap-2">
                            <input type="number" step="0.1" name="remise_2_pct" class="remise-input" value="<?= $rem2['valeur'] ?>">
                            <span>%</span>
                        </div>
                    </div>
                    
                    <div class="remise-row">
                        <div class="remise-badge remise-badge-3">Tranche 3</div>
                        <input type="number" name="remise_3_min" class="remise-input" value="<?= $rem3['quantite_minimale'] ?>" placeholder="Min">
                        <span>à</span>
                        <input type="number" name="remise_3_max" class="remise-input" value="<?= $rem3['quantite_maximale'] ?>" placeholder="Max">
                        <div class="d-flex align-items-center gap-2">
                            <input type="number" step="0.1" name="remise_3_pct" class="remise-input" value="<?= $rem3['valeur'] ?>">
                            <span>%</span>
                        </div>
                    </div>
                    
                    <div class="alert alert-info mt-3">
                        <i class="fas fa-info-circle me-2"></i>
                        Les remises sont appliquées automatiquement lors de la création d'une commande en fonction de la quantité.
                    </div>
                    
                    <div class="text-end mt-3">
                        <button type="submit" class="btn-save"><i class="fas fa-save me-2"></i>Enregistrer</button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- ONGLET HISTORIQUE -->
        <div class="tab-pane fade" id="historique">
            <div class="card-modern">
                <div class="card-header-modern">
                    <h3><i class="fas fa-history me-2 text-primary"></i>Dernières modifications</h3>
                </div>
                <?php if (empty($historique)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fas fa-inbox fa-3x mb-3 d-block text-muted"></i>
                        Aucune modification enregistrée
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="historique-table">
                            <thead>
                                
                                    <th>Paramètre</th>
                                    <th>Valeur</th>
                                    <th>Modifié le</th>
                                    <th>Par</th>
                                </thead>
                            <tbody>
                                <?php foreach ($historique as $h): 
                                    $cle_lisible = $cle_labels[$h['cle']] ?? $h['cle'];
                                ?>
                                2
                                    <td>
                                        <span class="badge-param"><?= htmlspecialchars($cle_lisible) ?></span>
                                        <small class="small-code"><?= htmlspecialchars($h['cle']) ?></small>
                                    2
                                    <td><strong><?= htmlspecialchars($h['valeur']) ?></strong>2
                                    <td><?= date('d/m/Y H:i:s', strtotime($h['updated_at'])) ?>2
                                    <td>
                                        <?php if ($h['nom']): ?>
                                            <i class="fas fa-user-circle me-1 text-primary"></i>
                                            <?= htmlspecialchars($h['nom'] . ' ' . ($h['prenom'] ?? '')) ?>
                                        <?php else: ?>
                                            <i class="fas fa-robot me-1 text-secondary"></i>
                                            Système
                                        <?php endif; ?>
                                    2
                                2
                                <?php endforeach; ?>
                            </tbody>
                         </div>
                    </div>
                    <div class="text-muted small mt-3 text-center">
                        <i class="fas fa-info-circle me-1"></i> Seules les 20 dernières modifications sont affichées
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>