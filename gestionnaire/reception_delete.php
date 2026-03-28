<?php
// gestionnaire/reception_delete.php - Suppression d'une réception
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('GESTIONNAIRE');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$error = '';

try {
    $stmt = $pdo->prepare("DELETE FROM lignes_reception WHERE reception_id = ?");
    $stmt->execute([$id]);
    $stmt = $pdo->prepare("DELETE FROM receptions WHERE id = ? AND statut = 'brouillon'");
    $stmt->execute([$id]);
    echo "<script>parent.location.reload();</script>";
    exit();
} catch (PDOException $e) {
    $error = "Erreur: " . $e->getMessage();
}

if ($error) {
    echo "<div class='alert alert-danger'>$error</div>";
}
?>