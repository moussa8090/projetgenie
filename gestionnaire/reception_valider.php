<?php
// gestionnaire/reception_valider.php - Validation d'une réception
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('GESTIONNAIRE');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$error = '';

try {
    $pdo->beginTransaction();
    
    // Récupérer les lignes de réception
    $stmt = $pdo->prepare("
        SELECT lr.*, p.reference, p.libelle as nom, p.prix_unitaire 
        FROM lignes_reception lr
        JOIN produits p ON lr.produit_id = p.id
        WHERE lr.reception_id = ?
    ");
    $stmt->execute([$id]);
    $lignes = $stmt->fetchAll();
    
    // Récupérer l'entrepôt
    $stmt = $pdo->prepare("SELECT entrepot_id FROM receptions WHERE id = ?");
    $stmt->execute([$id]);
    $entrepot_id = $stmt->fetchColumn();
    
    // Mettre à jour les stocks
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
    echo "<script>parent.location.reload();</script>";
    exit();
    
} catch (PDOException $e) {
    $pdo->rollBack();
    $error = "Erreur: " . $e->getMessage();
}

if ($error) {
    echo "<div class='alert alert-danger'>$error</div>";
}
?>