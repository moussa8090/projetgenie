<?php
// admin/get_entrepot.php - Récupérer les informations d'un entrepôt
require_once '../config/database.php';
require_once '../config/auth.php';

// Vérifier si l'utilisateur est admin
if (!isset($_SESSION['user_id']) || !isAdmin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Non autorisé']);
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'ID invalide']);
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT id, nom, code, localisation, capacite, actif FROM entrepots WHERE id = ?");
    $stmt->execute([$id]);
    $entrepot = $stmt->fetch();
    
    if ($entrepot) {
        echo json_encode($entrepot);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Entrepôt non trouvé']);
    }
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur serveur']);
}
?>