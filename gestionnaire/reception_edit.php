<?php
// gestionnaire/reception_edit.php - Formulaire de modification en modal
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('GESTIONNAIRE');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$message = '';
$error = '';

// Traiter la modification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fournisseur_id = intval($_POST['fournisseur_id'] ?? 0);
    $entrepot_id = intval($_POST['entrepot_id'] ?? 0);
    $date_reception = $_POST['date_reception'] ?? date('Y-m-d');
    
    try {
        $stmt = $pdo->prepare("UPDATE receptions SET fournisseur_id = ?, entrepot_id = ?, date_reception = ? WHERE id = ? AND statut = 'brouillon'");
        $stmt->execute([$fournisseur_id, $entrepot_id, $date_reception, $id]);
        echo "<script>parent.location.reload();</script>";
        exit();
    } catch (PDOException $e) {
        $error = "Erreur: " . $e->getMessage();
    }
}

// Récupérer la réception
$reception = null;
$fournisseurs = [];
$entrepots = [];

try {
    $stmt = $pdo->prepare("SELECT * FROM receptions WHERE id = ?");
    $stmt->execute([$id]);
    $reception = $stmt->fetch();
    
    $stmt = $pdo->query("SELECT id, nom FROM fournisseurs WHERE actif = 1 ORDER BY nom");
    $fournisseurs = $stmt->fetchAll();
    
    $stmt = $pdo->query("SELECT id, nom FROM entrepots WHERE actif = 1 ORDER BY nom");
    $entrepots = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Erreur: " . $e->getMessage();
}

if (!$reception) {
    echo "<div class='alert alert-danger'>Réception non trouvée</div>";
    exit();
}
?>
<div class="container-fluid">
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Fournisseur *</label>
                <select name="fournisseur_id" class="form-select" required>
                    <option value="">-- Sélectionner --</option>
                    <?php foreach ($fournisseurs as $f): ?>
                        <option value="<?= $f['id'] ?>" <?= $reception['fournisseur_id'] == $f['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($f['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Entrepôt *</label>
                <select name="entrepot_id" class="form-select" required>
                    <option value="">-- Sélectionner --</option>
                    <?php foreach ($entrepots as $e): ?>
                        <option value="<?= $e['id'] ?>" <?= $reception['entrepot_id'] == $e['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($e['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Date de réception</label>
                <input type="date" name="date_reception" class="form-control" value="<?= $reception['date_reception'] ?>">
            </div>
        </div>
        <div class="text-end">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
        </div>
    </form>
</div>