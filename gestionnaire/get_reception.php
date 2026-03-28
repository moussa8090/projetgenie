<?php
// gestionnaire/get_reception.php - Récupérer une réception pour modification
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('GESTIONNAIRE');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'ID invalide']);
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT id, fournisseur_id, entrepot_id, date_reception, notes FROM receptions WHERE id = ?");
    $stmt->execute([$id]);
    $reception = $stmt->fetch();
    
    if ($reception) {
        echo json_encode($reception);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Réception non trouvée']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur serveur']);
}
?>