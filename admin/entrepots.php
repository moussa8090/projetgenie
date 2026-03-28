<?php
// admin/entrepots.php - Gestion des entrepôts avec modals
require_once '../config/database.php';
require_once '../config/auth.php';

if (!isset($_SESSION['user_id']) || !isAdmin()) {
    header('Location: ../login.php');
    exit();
}

$user_nom = $_SESSION['user_nom'];
$user_prenom = $_SESSION['user_prenom'] ?? '';
$message = '';
$error = '';

// ========== AJOUTER ENTREPÔT ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $nom = trim($_POST['nom'] ?? '');
    $code = trim($_POST['code'] ?? '');
    $localisation = trim($_POST['localisation'] ?? '');
    $capacite = intval($_POST['capacite'] ?? 0);
    $actif = isset($_POST['actif']) ? 1 : 0;
    
    $errors = [];
    if (empty($nom)) $errors[] = "Le nom est requis";
    if (empty($code)) $errors[] = "Le code est requis";
    if ($capacite <= 0) $errors[] = "La capacité doit être supérieure à 0";
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM entrepots WHERE code = ?");
            $stmt->execute([$code]);
            if ($stmt->rowCount() > 0) {
                $error = "Ce code d'entrepôt existe déjà";
            } else {
                $stmt = $pdo->prepare("INSERT INTO entrepots (nom, code, localisation, capacite, actif) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$nom, $code, $localisation, $capacite, $actif]);
                $message = "Entrepôt ajouté avec succès";
            }
        } catch (PDOException $e) {
            $error = "Erreur lors de l'ajout: " . $e->getMessage();
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

// ========== MODIFIER ENTREPÔT ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = intval($_POST['id'] ?? 0);
    $nom = trim($_POST['nom'] ?? '');
    $code = trim($_POST['code'] ?? '');
    $localisation = trim($_POST['localisation'] ?? '');
    $capacite = intval($_POST['capacite'] ?? 0);
    $actif = isset($_POST['actif']) ? 1 : 0;
    
    $errors = [];
    if (empty($nom)) $errors[] = "Le nom est requis";
    if (empty($code)) $errors[] = "Le code est requis";
    if ($capacite <= 0) $errors[] = "La capacité doit être supérieure à 0";
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM entrepots WHERE code = ? AND id != ?");
            $stmt->execute([$code, $id]);
            if ($stmt->rowCount() > 0) {
                $error = "Ce code d'entrepôt est déjà utilisé par un autre entrepôt";
            } else {
                $stmt = $pdo->prepare("UPDATE entrepots SET nom = ?, code = ?, localisation = ?, capacite = ?, actif = ? WHERE id = ?");
                $stmt->execute([$nom, $code, $localisation, $capacite, $actif, $id]);
                $message = "Entrepôt modifié avec succès";
            }
        } catch (PDOException $e) {
            $error = "Erreur lors de la modification";
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

// ========== SUPPRIMER ENTREPÔT ==========
if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    try {
        // Vérifier si l'entrepôt a des stocks
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM stocks WHERE entrepot_id = ?");
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() > 0) {
            $error = "Impossible de supprimer cet entrepôt car il contient des stocks";
        } else {
            $stmt = $pdo->prepare("DELETE FROM entrepots WHERE id = ?");
            $stmt->execute([$id]);
            $message = "Entrepôt supprimé avec succès";
        }
    } catch (PDOException $e) {
        $error = "Erreur lors de la suppression";
    }
}

// ========== ACTIVER/DÉSACTIVER ==========
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    try {
        $stmt = $pdo->prepare("SELECT actif FROM entrepots WHERE id = ?");
        $stmt->execute([$id]);
        $actif = $stmt->fetchColumn();
        $new_actif = $actif ? 0 : 1;
        $stmt = $pdo->prepare("UPDATE entrepots SET actif = ? WHERE id = ?");
        $stmt->execute([$new_actif, $id]);
        $message = "Entrepôt " . ($new_actif ? "activé" : "désactivé") . " avec succès";
    } catch (PDOException $e) {
        $error = "Erreur lors du changement de statut";
    }
}

// Récupérer tous les entrepôts
$entrepots = [];
try {
    $stmt = $pdo->query("SELECT * FROM entrepots ORDER BY id DESC");
    $entrepots = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Erreur chargement entrepôts";
}

// Statistiques
$total = count($entrepots);
$actifs = 0;
$inactifs = 0;
$capacite_totale = 0;

foreach ($entrepots as $e) {
    if ($e['actif']) $actifs++; else $inactifs++;
    $capacite_totale += $e['capacite'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Entrepôts - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f5f7fa; font-family: 'Segoe UI', sans-serif; }
        
        /* Sidebar */
        .sidebar { width: 260px; position: fixed; left: 0; top: 0; height: 100vh; background: #2c3e50; color: white; z-index: 1000; overflow-y: auto; }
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
        
        /* Stats Cards */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 16px; padding: 20px; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); transition: transform 0.3s; cursor: pointer; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-value { font-size: 32px; font-weight: 800; color: #2c3e50; }
        .stat-label { font-size: 12px; color: #64748b; margin-top: 5px; text-transform: uppercase; font-weight: 600; }
        .stat-icon { font-size: 28px; margin-bottom: 10px; color: #3498db; }
        
        /* Table */
        .card { background: white; border-radius: 16px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.05); overflow: hidden; margin-bottom: 20px; }
        .card-header { background: white; padding: 18px 24px; border-bottom: 1px solid #e9ecef; display: flex; justify-content: space-between; align-items: center; }
        .card-header h3 { margin: 0; font-size: 18px; font-weight: 600; color: #2c3e50; }
        .btn-add { background: #3498db; color: white; border: none; padding: 8px 20px; border-radius: 8px; font-weight: 500; transition: all 0.3s; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; }
        .btn-add:hover { background: #2980b9; transform: translateY(-2px); }
        
        .table-responsive { overflow-x: auto; }
        .table { width: 100%; margin-bottom: 0; border-collapse: collapse; }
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
        .table tbody tr:hover td { background: #f8fafc; cursor: pointer; }
        
        .badge { padding: 5px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-block; }
        .badge-actif { background: #dcfce7; color: #166534; }
        .badge-inactif { background: #fee2e2; color: #dc2626; }
        
        /* Buttons */
        .btn-sm { padding: 5px 10px; font-size: 12px; border-radius: 6px; margin: 0 2px; display: inline-flex; align-items: center; gap: 4px; cursor: pointer; transition: all 0.2s; }
        .btn-outline-primary { border: 1px solid #3498db; color: #3498db; background: transparent; }
        .btn-outline-primary:hover { background: #3498db; color: white; }
        .btn-outline-warning { border: 1px solid #f39c12; color: #f39c12; background: transparent; }
        .btn-outline-warning:hover { background: #f39c12; color: white; }
        .btn-outline-danger { border: 1px solid #e74c3c; color: #e74c3c; background: transparent; }
        .btn-outline-danger:hover { background: #e74c3c; color: white; }
        
        /* Modal Styles */
        .modal-content { border-radius: 20px; border: none; }
        .modal-header { border-bottom: 1px solid #e9ecef; background: #f8fafc; padding: 20px 24px; border-radius: 20px 20px 0 0; }
        .modal-header h5 { font-weight: 700; margin: 0; }
        .modal-footer { border-top: 1px solid #e9ecef; padding: 16px 24px; background: #f8fafc; border-radius: 0 0 20px 20px; }
        .form-control, .form-select { border-radius: 10px; border: 1px solid #e2e8f0; padding: 10px 15px; transition: all 0.3s; width: 100%; }
        .form-control:focus, .form-select:focus { border-color: #3498db; box-shadow: 0 0 0 3px rgba(52,152,219,0.1); outline: none; }
        .form-label { font-weight: 600; font-size: 13px; color: #2c3e50; margin-bottom: 6px; }
        .form-check-input { cursor: pointer; }
        .form-check-label { cursor: pointer; }
        
        @media (max-width: 1200px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; padding: 20px; } .stats-grid { grid-template-columns: 1fr; } }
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
        <li><a href="entrepots.php" class="active"><i class="fas fa-warehouse"></i> Entrepôts</a></li>
        <li><a href="parametres.php"><i class="fas fa-cog"></i> Paramètres</a></li>
    </ul>
    <div class="sidebar-footer">
        <a href="../logout.php" class="text-white-50 text-decoration-none"><i class="fas fa-sign-out-alt me-2"></i> Déconnexion</a>
    </div>
</div>

<div class="main-content">
    <div class="header">
        <h1><i class="fas fa-warehouse me-2" style="color: #3498db;"></i>Gestion des Entrepôts</h1>
        <div class="user-info">
            <span><?= htmlspecialchars($user_nom . ' ' . $user_prenom) ?></span>
            <div class="user-avatar"><?= strtoupper(substr($user_nom, 0, 1)) ?></div>
        </div>
    </div>
    
    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i><?= $message ?>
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
            <div class="stat-icon"><i class="fas fa-warehouse"></i></div>
            <div class="stat-value"><?= $total ?></div>
            <div class="stat-label">Total entrepôts</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-check-circle text-success"></i></div>
            <div class="stat-value text-success"><?= $actifs ?></div>
            <div class="stat-label">Actifs</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-ban text-danger"></i></div>
            <div class="stat-value text-danger"><?= $inactifs ?></div>
            <div class="stat-label">Inactifs</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-chart-line text-info"></i></div>
            <div class="stat-value"><?= number_format($capacite_totale) ?></div>
            <div class="stat-label">Capacité totale</div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-list me-2 text-primary"></i>Liste des entrepôts</h3>
            <button class="btn-add" onclick="openAddModal()">
                <i class="fas fa-plus"></i> Nouvel entrepôt
            </button>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    32
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Code</th>
                        <th>Localisation</th>
                        <th class="text-center">Capacité</th>
                        <th class="text-center">Statut</th>
                        <th class="text-center">Actions</th>
                    </thead>
                <tbody>
                    <?php if (empty($entrepots)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fas fa-warehouse fa-2x mb-2 d-block"></i>
                                Aucun entrepôt trouvé
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($entrepots as $e): ?>
                        <tr>
                            <td class="fw-bold">#<?= $e['id'] ?></td>
                            <td><strong><?= htmlspecialchars($e['nom']) ?></strong></td>
                            <td><code><?= htmlspecialchars($e['code']) ?></code></td>
                            <td><?= htmlspecialchars($e['localisation'] ?? '-') ?></td>
                            <td class="text-center"><?= number_format($e['capacite']) ?> unités</td>
                            <td class="text-center">
                                <span class="badge <?= $e['actif'] ? 'badge-actif' : 'badge-inactif' ?>">
                                    <?= $e['actif'] ? 'Actif' : 'Inactif' ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <button onclick="openEditModal(<?= $e['id'] ?>)" class="btn btn-sm btn-outline-primary" title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="?toggle=<?= $e['id'] ?>" class="btn btn-sm btn-outline-warning" title="<?= $e['actif'] ? 'Désactiver' : 'Activer' ?>">
                                    <i class="fas <?= $e['actif'] ? 'fa-ban' : 'fa-check' ?>"></i>
                                </a>
                                <button onclick="openDeleteModal(<?= $e['id'] ?>, '<?= addslashes($e['nom']) ?>')" class="btn btn-sm btn-outline-danger" title="Supprimer">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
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
                    <h5 class="modal-title"><i class="fas fa-plus-circle me-2 text-primary"></i>Ajouter un entrepôt</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nom <span class="text-danger">*</span></label>
                        <input type="text" name="nom" class="form-control" placeholder="Ex: Entrepôt Principal" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Code <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control" placeholder="Ex: WH-001" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Localisation</label>
                        <input type="text" name="localisation" class="form-control" placeholder="Ex: Paris, France">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Capacité (unités) <span class="text-danger">*</span></label>
                        <input type="number" name="capacite" class="form-control" placeholder="1000" required min="1">
                    </div>
                    <div class="mb-3">
                        <div class="form-check">
                            <input type="checkbox" name="actif" class="form-check-input" value="1" checked>
                            <label class="form-check-label">Entrepôt actif</label>
                        </div>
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
                    <h5 class="modal-title"><i class="fas fa-edit me-2 text-warning"></i>Modifier l'entrepôt</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nom <span class="text-danger">*</span></label>
                        <input type="text" name="nom" id="edit_nom" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Code <span class="text-danger">*</span></label>
                        <input type="text" name="code" id="edit_code" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Localisation</label>
                        <input type="text" name="localisation" id="edit_localisation" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Capacité (unités) <span class="text-danger">*</span></label>
                        <input type="number" name="capacite" id="edit_capacite" class="form-control" required min="1">
                    </div>
                    <div class="mb-3">
                        <div class="form-check">
                            <input type="checkbox" name="actif" id="edit_actif" class="form-check-input" value="1">
                            <label class="form-check-label">Entrepôt actif</label>
                        </div>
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

<!-- Modal SUPPRIMER -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="delete_id">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-trash-alt me-2 text-danger"></i>Confirmer la suppression</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Êtes-vous sûr de vouloir supprimer l'entrepôt <strong id="delete_name"></strong> ?</p>
                    <p class="text-danger small"><i class="fas fa-exclamation-triangle me-1"></i> Cette action est irréversible.</p>
                    <p class="text-warning small"><i class="fas fa-info-circle me-1"></i> Suppression impossible si l'entrepôt contient des stocks.</p>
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
    function openAddModal() {
        new bootstrap.Modal(document.getElementById('addModal')).show();
    }
    
    function openEditModal(id) {
        fetch('get_entrepot.php?id=' + id)
            .then(response => response.json())
            .then(data => {
                document.getElementById('edit_id').value = data.id;
                document.getElementById('edit_nom').value = data.nom;
                document.getElementById('edit_code').value = data.code;
                document.getElementById('edit_localisation').value = data.localisation || '';
                document.getElementById('edit_capacite').value = data.capacite;
                document.getElementById('edit_actif').checked = data.actif == 1;
                new bootstrap.Modal(document.getElementById('editModal')).show();
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('Erreur lors du chargement des données');
            });
    }
    
    function openDeleteModal(id, name) {
        document.getElementById('delete_id').value = id;
        document.getElementById('delete_name').innerText = name;
        new bootstrap.Modal(document.getElementById('deleteModal')).show();
    }
</script>
</body>
</html>