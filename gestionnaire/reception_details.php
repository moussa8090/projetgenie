<?php
// gestionnaire/reception_details.php - Détails d'une réception (affichage sans header/footer pour modal)
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('GESTIONNAIRE');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$reception = null;
$lignes = [];

try {
    $stmt = $pdo->prepare("
        SELECT r.*, f.nom as fournisseur_nom, e.nom as entrepot_nom
        FROM receptions r
        LEFT JOIN fournisseurs f ON r.fournisseur_id = f.id
        LEFT JOIN entrepots e ON r.entrepot_id = e.id
        WHERE r.id = ?
    ");
    $stmt->execute([$id]);
    $reception = $stmt->fetch();
    
    if ($reception) {
        $stmt = $pdo->prepare("
            SELECT lr.*, p.reference, p.libelle as nom
            FROM lignes_reception lr
            JOIN produits p ON lr.produit_id = p.id
            WHERE lr.reception_id = ?
        ");
        $stmt->execute([$id]);
        $lignes = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>Erreur: " . $e->getMessage() . "</div>";
}

if (!$reception) {
    echo "<div class='alert alert-danger'>Réception non trouvée</div>";
    exit();
}
?>
<div class="container-fluid">
    <div class="row mb-3">
        <div class="col-md-3"><strong>Référence:</strong><br><?= htmlspecialchars($reception['reference']) ?></div>
        <div class="col-md-3"><strong>Fournisseur:</strong><br><?= htmlspecialchars($reception['fournisseur_nom'] ?? '-') ?></div>
        <div class="col-md-3"><strong>Entrepôt:</strong><br><?= htmlspecialchars($reception['entrepot_nom'] ?? '-') ?></div>
        <div class="col-md-3"><strong>Date:</strong><br><?= date('d/m/Y', strtotime($reception['date_reception'])) ?></div>
    </div>
    
    <h6 class="mt-3">Produits reçus</h6>
    <table class="table table-sm">
        <thead>
            32<th>Référence</th><th>Produit</th><th class="text-center">Quantité</th>
        </thead>
        <tbody>
            <?php foreach ($lignes as $l): ?>
            <tr>
                <td><code><?= htmlspecialchars($l['reference']) ?></code></td>
                <td><?= htmlspecialchars($l['nom']) ?></td>
                <td class="text-center"><?= $l['quantite_attendue'] ?> unités</td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>