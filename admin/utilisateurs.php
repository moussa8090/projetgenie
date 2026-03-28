<?php
// admin/utilisateurs.php - Gestion des utilisateurs avec modals
require_once '../config/database.php';
require_once '../config/auth.php';

if (!isset($_SESSION['user_id']) || !isAdmin()) {
    header('Location: ../login.php');
    exit();
}

$user_nom = $_SESSION['user_nom'] ?? '';
$user_prenom = $_SESSION['user_prenom'] ?? '';
$message = '';
$error = '';

// ========== AJOUTER UTILISATEUR ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'magasinier';
    $telephone = trim($_POST['telephone'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');
    
    $errors = [];
    if (empty($nom)) $errors[] = "Le nom est requis";
    if (empty($email)) $errors[] = "L'email est requis";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email invalide";
    if (empty($password)) $errors[] = "Le mot de passe est requis";
    if (strlen($password) < 4) $errors[] = "Mot de passe (min 4 caractères)";
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->rowCount() > 0) {
                $error = "Cet email est déjà utilisé";
            } else {
                $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom, prenom, email, mdp_hash, role, telephone, adresse, actif) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
                $stmt->execute([$nom, $prenom, $email, $password, $role, $telephone, $adresse]);
                $message = "Utilisateur ajouté avec succès";
            }
        } catch (PDOException $e) {
            $error = "Erreur lors de l'ajout: " . $e->getMessage();
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

// ========== MODIFIER UTILISATEUR ==========
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = intval($_POST['id'] ?? 0);
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'magasinier';
    $telephone = trim($_POST['telephone'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');
    $actif = isset($_POST['actif']) ? 1 : 0;
    
    $errors = [];
    if (empty($nom)) $errors[] = "Le nom est requis";
    if (empty($email)) $errors[] = "L'email est requis";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email invalide";
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ? AND id != ?");
            $stmt->execute([$email, $id]);
            if ($stmt->rowCount() > 0) {
                $error = "Cet email est déjà utilisé par un autre utilisateur";
            } else {
                $stmt = $pdo->prepare("UPDATE utilisateurs SET nom = ?, prenom = ?, email = ?, role = ?, telephone = ?, adresse = ?, actif = ? WHERE id = ?");
                $stmt->execute([$nom, $prenom, $email, $role, $telephone, $adresse, $actif, $id]);
                $message = "Utilisateur modifié avec succès";
            }
        } catch (PDOException $e) {
            $error = "Erreur lors de la modification: " . $e->getMessage();
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

// ========== SUPPRIMER UTILISATEUR ==========
if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    if ($id == $_SESSION['user_id']) {
        $error = "Vous ne pouvez pas supprimer votre propre compte";
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id = ?");
            $stmt->execute([$id]);
            $message = "Utilisateur supprimé avec succès";
        } catch (PDOException $e) {
            $error = "Erreur lors de la suppression";
        }
    }
}

// ========== ACTIVER/DÉSACTIVER ==========
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $id = intval($_GET['toggle']);
    if ($id != $_SESSION['user_id']) {
        try {
            $stmt = $pdo->prepare("SELECT actif FROM utilisateurs WHERE id = ?");
            $stmt->execute([$id]);
            $actif = $stmt->fetchColumn();
            $new_actif = $actif ? 0 : 1;
            $stmt = $pdo->prepare("UPDATE utilisateurs SET actif = ? WHERE id = ?");
            $stmt->execute([$new_actif, $id]);
            $message = "Utilisateur " . ($new_actif ? "activé" : "désactivé") . " avec succès";
        } catch (PDOException $e) {
            $error = "Erreur lors du changement de statut";
        }
    }
}

// Récupérer tous les utilisateurs
$utilisateurs = [];
try {
    $stmt = $pdo->query("SELECT * FROM utilisateurs ORDER BY id DESC");
    $utilisateurs = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Erreur chargement utilisateurs";
}

// Statistiques
$total = count($utilisateurs);
$actifs = 0;
$inactifs = 0;
$admins = 0;
$gestionnaires = 0;
$magasiniers = 0;

foreach ($utilisateurs as $u) {
    if ($u['actif']) $actifs++; else $inactifs++;
    switch (strtolower($u['role'])) {
        case 'admin': $admins++; break;
        case 'gestionnaire': $gestionnaires++; break;
        case 'magasinier': $magasiniers++; break;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Utilisateurs - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f5f7fa; font-family: 'Segoe UI', sans-serif; }
        
        /* Sidebar */
        .sidebar { width: 260px; position: fixed; left: 0; top: 0; height: 100vh; background: #2c3e50; color: white; z-index: 1000; overflow-y: auto; }
        .sidebar-header { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header h5 { margin: 0; font-weight: 700; }
        .sidebar-menu { list-style: none; padding: 0; margin: 0; }
        .sidebar-menu li a { display: block; padding: 12px 20px; color: rgba(255,255,255,0.8); text-decoration: none; transition: all 0.3s; }
        .sidebar-menu li a:hover, .sidebar-menu li a.active { background: rgba(255,255,255,0.1); color: white; }
        .sidebar-menu li a i { width: 25px; margin-right: 10px; }
        .sidebar-footer { position: absolute; bottom: 0; width: 100%; padding: 20px; border-top: 1px solid rgba(255,255,255,0.1); }
        
        /* Main Content */
        .main-content { margin-left: 260px; padding: 30px; min-height: 100vh; }
        
        /* Header */
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .header h1 { font-size: 28px; font-weight: 700; color: #0f172a; margin: 0; }
        .user-info { display: flex; align-items: center; gap: 16px; background: white; padding: 8px 20px; border-radius: 40px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .user-avatar { width: 40px; height: 40px; background: linear-gradient(135deg, #3498db, #2c3e50); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; }
        
        /* Stats Cards */
        .stats-grid { display: grid; grid-template-columns: repeat(6, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 16px; padding: 20px; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.05); transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-value { font-size: 28px; font-weight: 800; color: #2c3e50; }
        .stat-label { font-size: 12px; color: #64748b; margin-top: 5px; text-transform: uppercase; font-weight: 600; }
        .stat-icon { font-size: 24px; margin-bottom: 10px; color: #3498db; }
        
        /* Table */
        .card { background: white; border-radius: 16px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.05); overflow: hidden; margin-bottom: 20px; }
        .card-header { background: white; padding: 20px 24px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; }
        .card-header h3 { margin: 0; font-size: 18px; font-weight: 600; }
        .btn-add { background: #3498db; color: white; border: none; padding: 8px 24px; border-radius: 8px; font-weight: 500; transition: all 0.3s; cursor: pointer; }
        .btn-add:hover { background: #2980b9; transform: translateY(-2px); }
        
        .table-responsive { overflow-x: auto; }
        .table { width: 100%; border-collapse: collapse; }
        .table th { 
            padding: 14px 16px; 
            font-size: 12px; 
            font-weight: 700; 
            color: #64748b; 
            text-transform: uppercase; 
            background: #f8fafc; 
            border-bottom: 2px solid #e2e8f0;
            text-align: left;
        }
        .table td { 
            padding: 14px 16px; 
            font-size: 13px; 
            border-bottom: 1px solid #f1f5f9; 
            vertical-align: middle; 
        }
        .table tbody tr:hover td { background: #f8fafc; }
        
        .badge { padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-block; }
        .badge-admin { background: #fee2e2; color: #dc2626; }
        .badge-gestionnaire { background: #dcfce7; color: #166534; }
        .badge-magasinier { background: #e0e7ff; color: #4f46e5; }
        .badge-actif { background: #dcfce7; color: #166534; }
        .badge-inactif { background: #fee2e2; color: #dc2626; }
        
        /* Buttons */
        .btn-sm { padding: 4px 8px; font-size: 12px; border-radius: 6px; margin: 0 2px; }
        .btn-outline-primary { border: 1px solid #3498db; color: #3498db; background: transparent; }
        .btn-outline-primary:hover { background: #3498db; color: white; }
        .btn-outline-warning { border: 1px solid #f39c12; color: #f39c12; background: transparent; }
        .btn-outline-warning:hover { background: #f39c12; color: white; }
        .btn-outline-danger { border: 1px solid #e74c3c; color: #e74c3c; background: transparent; }
        .btn-outline-danger:hover { background: #e74c3c; color: white; }
        
        /* Modal Styles */
        .modal-content { border-radius: 20px; border: none; }
        .modal-header { border-bottom: 1px solid #e2e8f0; background: #f8fafc; padding: 20px 24px; }
        .modal-header h5 { font-weight: 700; }
        .modal-footer { border-top: 1px solid #e2e8f0; padding: 16px 24px; }
        .form-control { border-radius: 10px; border: 1px solid #e2e8f0; padding: 10px 15px; transition: all 0.3s; }
        .form-control:focus { border-color: #3498db; box-shadow: 0 0 0 3px rgba(52,152,219,0.1); outline: none; }
        .form-label { font-weight: 600; font-size: 13px; color: #2c3e50; margin-bottom: 6px; }
        
        @media (max-width: 1200px) { .stats-grid { grid-template-columns: repeat(3, 1fr); } }
        @media (max-width: 768px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; } .stats-grid { grid-template-columns: repeat(2, 1fr); } }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-header">
        <h5><i class="fas fa-crown me-2"></i>Administrateur</h5>
        <small class="text-white-50"><?= htmlspecialchars($user_nom . ' ' . $user_prenom) ?></small>
    </div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php"><i class="fas fa-chart-pie"></i> Tableau de bord</a></li>
        <li><a href="utilisateurs.php" class="active"><i class="fas fa-users"></i> Utilisateurs</a></li>
        <li><a href="entrepots.php"><i class="fas fa-warehouse"></i> Entrepôts</a></li>
        <li><a href="parametres.php"><i class="fas fa-cog"></i> Paramètres</a></li>
    </ul>
    <div class="sidebar-footer">
        <a href="../logout.php" class="text-white-50 text-decoration-none"><i class="fas fa-sign-out-alt me-2"></i> Déconnexion</a>
    </div>
</div>

<div class="main-content">
    <div class="header">
        <h1><i class="fas fa-users me-2" style="color: #3498db;"></i>Gestion des Utilisateurs</h1>
        <div class="user-info">
            <span><?= htmlspecialchars($user_nom . ' ' . $user_prenom) ?></span>
            <div class="user-avatar"><?= strtoupper(substr($user_nom, 0, 1)) ?></div>
        </div>
    </div>
    
    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show"><?= $message ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show"><?= $error ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-users"></i></div>
            <div class="stat-value"><?= $total ?></div>
            <div class="stat-label">Total</div>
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
            <div class="stat-icon"><i class="fas fa-crown text-warning"></i></div>
            <div class="stat-value text-warning"><?= $admins ?></div>
            <div class="stat-label">Administrateurs</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-chart-line text-info"></i></div>
            <div class="stat-value text-info"><?= $gestionnaires ?></div>
            <div class="stat-label">Gestionnaires</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-box text-secondary"></i></div>
            <div class="stat-value text-secondary"><?= $magasiniers ?></div>
            <div class="stat-label">Magasiniers</div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-list me-2 text-primary"></i>Liste des utilisateurs</h3>
            <button class="btn-add" onclick="openAddModal()"><i class="fas fa-plus me-2"></i>Nouvel utilisateur</button>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom complet</th>
                        <th>Email</th>
                        <th>Rôle</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($utilisateurs)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">Aucun utilisateur trouvé</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($utilisateurs as $u): 
                            $badge_role = match(strtolower($u['role'])) {
                                'admin' => 'badge-admin',
                                'gestionnaire' => 'badge-gestionnaire',
                                default => 'badge-magasinier'
                            };
                            $nom_complet = $u['nom'] . (!empty($u['prenom']) ? ' ' . $u['prenom'] : '');
                        ?>
                        <tr>
                            <td class="fw-bold">#<?= $u['id'] ?></td>
                            <td><strong><?= htmlspecialchars($nom_complet) ?></strong></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><span class="badge <?= $badge_role ?>"><?= ucfirst($u['role']) ?></span></td>
                            <td><span class="badge <?= $u['actif'] ? 'badge-actif' : 'badge-inactif' ?>"><?= $u['actif'] ? 'Actif' : 'Inactif' ?></span></td>
                            <td class="text-nowrap">
                                <button onclick="openEditModal(<?= $u['id'] ?>)" class="btn btn-sm btn-outline-primary me-1" title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <a href="?toggle=<?= $u['id'] ?>" class="btn btn-sm btn-outline-warning me-1" title="<?= $u['actif'] ? 'Désactiver' : 'Activer' ?>">
                                    <i class="fas <?= $u['actif'] ? 'fa-ban' : 'fa-check' ?>"></i>
                                </a>
                                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                <button onclick="openDeleteModal(<?= $u['id'] ?>, '<?= addslashes($nom_complet) ?>')" class="btn btn-sm btn-outline-danger" title="Supprimer">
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
            <form method="POST" id="addForm">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-plus me-2 text-primary"></i>Ajouter un utilisateur</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nom <span class="text-danger">*</span></label>
                            <input type="text" name="nom" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Prénom</label>
                            <input type="text" name="prenom" class="form-control">
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Mot de passe <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control" required minlength="4">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Rôle</label>
                            <select name="role" class="form-control">
                                <option value="magasinier">Magasinier</option>
                                <option value="gestionnaire">Gestionnaire</option>
                                <option value="admin">Administrateur</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Téléphone</label>
                            <input type="tel" name="telephone" class="form-control">
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Adresse</label>
                            <textarea name="adresse" class="form-control" rows="2"></textarea>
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
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" id="editForm">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-edit me-2 text-primary"></i>Modifier l'utilisateur</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nom <span class="text-danger">*</span></label>
                            <input type="text" name="nom" id="edit_nom" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Prénom</label>
                            <input type="text" name="prenom" id="edit_prenom" class="form-control">
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="edit_email" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Rôle</label>
                            <select name="role" id="edit_role" class="form-control">
                                <option value="magasinier">Magasinier</option>
                                <option value="gestionnaire">Gestionnaire</option>
                                <option value="admin">Administrateur</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Téléphone</label>
                            <input type="tel" name="telephone" id="edit_telephone" class="form-control">
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Adresse</label>
                            <textarea name="adresse" id="edit_adresse" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-md-12 mb-3">
                            <div class="form-check">
                                <input type="checkbox" name="actif" id="edit_actif" class="form-check-input" value="1">
                                <label class="form-check-label">Utilisateur actif</label>
                            </div>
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
                    <p>Êtes-vous sûr de vouloir supprimer <strong id="delete_name"></strong> ?</p>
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
    function openAddModal() {
        new bootstrap.Modal(document.getElementById('addModal')).show();
    }
    
    function openEditModal(id) {
        fetch('get_user.php?id=' + id)
            .then(response => response.json())
            .then(data => {
                document.getElementById('edit_id').value = data.id;
                document.getElementById('edit_nom').value = data.nom;
                document.getElementById('edit_prenom').value = data.prenom || '';
                document.getElementById('edit_email').value = data.email;
                document.getElementById('edit_role').value = data.role;
                document.getElementById('edit_telephone').value = data.telephone || '';
                document.getElementById('edit_adresse').value = data.adresse || '';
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