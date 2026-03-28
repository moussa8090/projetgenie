<?php
// includes/alertes_functions.php - Fonctions centralisées pour les alertes
// À inclure dans TOUS les dashboards

/**
 * Récupère toutes les alertes actives (sans distinction de rôle)
 * Utilise la table alertes qui est déjà synchronisée
 */
function getAlertesActives($pdo) {
    $stmt = $pdo->prepare("
        SELECT a.*, p.libelle, p.reference, p.seuil_alerte, p.seuil_critique,
               s.quantite_disponible, e.nom as entrepot_nom
        FROM alertes a
        JOIN produits p ON a.produit_id = p.id
        JOIN stocks s ON p.id = s.produit_id AND a.entrepot_id = s.entrepot_id
        JOIN entrepots e ON a.entrepot_id = e.id
        WHERE a.statut = 'active'
        ORDER BY a.niveau DESC, a.date_creation DESC
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Récupère le nombre total d'alertes actives
 */
function getNbAlertesActives($pdo) {
    $stmt = $pdo->query("
        SELECT COUNT(*) FROM alertes WHERE statut = 'active'
    ");
    return $stmt->fetchColumn();
}

/**
 * Récupère les statistiques de stock unifiées
 */
function getStatsStock($pdo) {
    $stats = [
        'total_produits' => 0,
        'stock_normal' => 0,
        'stock_faible' => 0,
        'stock_critique' => 0,
        'rupture' => 0
    ];
    
    // Total produits actifs
    $stmt = $pdo->query("SELECT COUNT(*) FROM produits WHERE actif = 1");
    $stats['total_produits'] = $stmt->fetchColumn();
    
    // Stock normal
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT p.id) 
        FROM produits p
        JOIN stocks s ON p.id = s.produit_id
        WHERE p.actif = 1 
        AND s.quantite_disponible > p.seuil_alerte
    ");
    $stats['stock_normal'] = $stmt->fetchColumn();
    
    // Stock faible
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT p.id) 
        FROM produits p
        JOIN stocks s ON p.id = s.produit_id
        WHERE p.actif = 1 
        AND s.quantite_disponible <= p.seuil_alerte
        AND s.quantite_disponible > p.seuil_critique
    ");
    $stats['stock_faible'] = $stmt->fetchColumn();
    
    // Stock critique / rupture
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT p.id) 
        FROM produits p
        JOIN stocks s ON p.id = s.produit_id
        WHERE p.actif = 1 
        AND s.quantite_disponible <= p.seuil_critique
    ");
    $stats['stock_critique'] = $stmt->fetchColumn();
    $stats['rupture'] = $stmt->fetchColumn();
    
    return $stats;
}
?>