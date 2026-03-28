<?php
// index.php - Page d'accueil (Version Améliorée)
require_once 'config/database.php';
session_start();

// Récupérer les statistiques en temps réel
$stats = [
    'total_produits' => 0,
    'total_commandes' => 0,
    'total_clients' => 0,
    'stock_alerte' => 0
];

try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM produits WHERE actif = 1");
    $stats['total_produits'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM commandes");
    $stats['total_commandes'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM clients WHERE actif = 1");
    $stats['total_clients'] = $stmt->fetchColumn();
    
    $stmt = $pdo->query("
        SELECT COUNT(DISTINCT p.id) 
        FROM produits p 
        LEFT JOIN stocks s ON p.id = s.produit_id 
        WHERE p.actif = 1 
        AND COALESCE(s.quantite_disponible, 0) <= p.seuil_alerte
    ");
    $stats['stock_alerte'] = $stmt->fetchColumn();
    
} catch (PDOException $e) {
    error_log("Erreur stats: " . $e->getMessage());
}

// Récupérer les produits disponibles (avec stock > 0)
$produits_disponibles = [];
try {
    $stmt = $pdo->query("
        SELECT p.id, p.libelle, p.reference, p.prix_unitaire, p.description,
               COALESCE(s.quantite_disponible, 0) as stock,
               c.nom as categorie_nom
        FROM produits p
        LEFT JOIN stocks s ON p.id = s.produit_id
        LEFT JOIN categories c ON p.categorie_id = c.id
        WHERE p.actif = 1 
        AND COALESCE(s.quantite_disponible, 0) > 0
        ORDER BY p.created_at DESC
        LIMIT 6
    ");
    $produits_disponibles = $stmt->fetchAll();
} catch (PDOException $e) {
    $produits_disponibles = [];
}

// Récupérer les meilleures ventes (TOP 5 produits les plus commandés)
$meilleures_ventes = [];
try {
    $stmt = $pdo->query("
        SELECT p.id, p.libelle, p.reference, p.prix_unitaire,
               SUM(lc.quantite) as total_vendu,
               COUNT(DISTINCT lc.commande_id) as nb_commandes
        FROM produits p
        JOIN lignes_commande lc ON p.id = lc.produit_id
        WHERE p.actif = 1
        GROUP BY p.id
        ORDER BY total_vendu DESC
        LIMIT 5
    ");
    $meilleures_ventes = $stmt->fetchAll();
} catch (PDOException $e) {
    $meilleures_ventes = [];
}

// Récupérer les catégories populaires
$categories_populaires = [];
try {
    $stmt = $pdo->query("
        SELECT c.nom, c.id, COUNT(p.id) as nb_produits
        FROM categories c
        LEFT JOIN produits p ON c.id = p.categorie_id AND p.actif = 1
        WHERE c.actif = 1
        GROUP BY c.id
        ORDER BY nb_produits DESC
        LIMIT 8
    ");
    $categories_populaires = $stmt->fetchAll();
} catch (PDOException $e) {
    $categories_populaires = [];
}

// Récupérer les témoignages clients (avis)
$temoignages = [
    ['nom' => 'Jean Dupont', 'entreprise' => 'Tech Solutions', 'message' => 'Une solution exceptionnelle pour la gestion de notre entrepôt. Les alertes de stock nous ont permis de réduire les ruptures de 70% !', 'note' => 5],
    ['nom' => 'Sophie Martin', 'entreprise' => 'Distrib Center', 'message' => 'Interface intuitive et fonctionnalités complètes. L\'inventaire tournant nous fait gagner un temps précieux.', 'note' => 5],
    ['nom' => 'Pierre Bernard', 'entreprise' => 'LogiStore', 'message' => 'Le suivi des commandes et la préparation sont devenus un jeu d\'enfant. Je recommande vivement !', 'note' => 4]
];

// Récupérer un produit spécifique pour visualisation (AJAX)
if (isset($_GET['get_produit']) && is_numeric($_GET['get_produit'])) {
    $produit_id = intval($_GET['get_produit']);
    try {
        $stmt = $pdo->prepare("
            SELECT p.*, c.nom as categorie_nom, 
                   COALESCE(SUM(s.quantite_disponible), 0) as stock_total
            FROM produits p
            LEFT JOIN categories c ON p.categorie_id = c.id
            LEFT JOIN stocks s ON p.id = s.produit_id
            WHERE p.id = ? AND p.actif = 1
            GROUP BY p.id
        ");
        $stmt->execute([$produit_id]);
        $produit = $stmt->fetch(PDO::FETCH_ASSOC);
        
        header('Content-Type: application/json');
        echo json_encode($produit);
        exit();
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['error' => $e->getMessage()]);
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WarehousePro - Gestion de Stock d'Entrepôt</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #f5f7fa; font-family: 'Segoe UI', sans-serif; overflow-x: hidden; }
        
        .navbar {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: #ffffff;
            box-shadow: 0 2px 20px rgba(0,0,0,0.08);
            padding: 0.8rem 0;
        }
        .navbar-brand { font-size: 1.5rem; font-weight: 800; background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .navbar-brand i { background: none; color: #3498db; }
        .nav-link { color: #4a5568 !important; font-weight: 500; transition: all 0.3s; margin: 0 5px; }
        .nav-link:hover { color: #3498db !important; }
        .nav-link.active { color: #3498db !important; position: relative; }
        .nav-link.active::after { content: ''; position: absolute; bottom: -5px; left: 50%; transform: translateX(-50%); width: 30px; height: 2px; background: #3498db; border-radius: 2px; }
        .btn-nav { padding: 8px 24px; border-radius: 30px; font-weight: 600; transition: all 0.3s; }
        .btn-outline-primary-nav { border: 2px solid #3498db; color: #3498db; background: transparent; }
        .btn-outline-primary-nav:hover { background: #3498db; color: white; transform: translateY(-2px); }
        .btn-primary-nav { background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); color: white; border: none; }
        .btn-primary-nav:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(52,152,219,0.4); }
        
        .hero { background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%); color: white; padding: 100px 0; position: relative; overflow: hidden; }
        .hero::before { content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="rgba(255,255,255,0.1)" fill-opacity="1" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,154.7C960,171,1056,181,1152,165.3C1248,149,1344,107,1392,85.3L1440,64L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') no-repeat bottom; background-size: cover; opacity: 0.3; }
        .hero h1 { font-size: 3.5rem; font-weight: 800; margin-bottom: 20px; animation: fadeInUp 0.8s ease; }
        .hero p { font-size: 1.2rem; opacity: 0.95; margin-bottom: 30px; animation: fadeInUp 0.8s ease 0.2s both; }
        .btn-hero { background: white; color: #3498db; padding: 14px 40px; border-radius: 40px; font-weight: 700; text-decoration: none; transition: all 0.3s; display: inline-block; animation: fadeInUp 0.8s ease 0.4s both; box-shadow: 0 5px 20px rgba(0,0,0,0.2); }
        .btn-hero:hover { transform: translateY(-3px); box-shadow: 0 10px 30px rgba(0,0,0,0.3); }
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }
        
        .stats-section { background: white; padding: 60px 0; margin-top: -40px; position: relative; z-index: 10; }
        .stat-card { background: white; border-radius: 20px; padding: 25px; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.05); transition: all 0.3s; border: 1px solid #e9ecef; }
        .stat-card:hover { transform: translateY(-5px); box-shadow: 0 15px 40px rgba(0,0,0,0.1); }
        .stat-icon { width: 70px; height: 70px; background: linear-gradient(135deg, rgba(52,152,219,0.1) 0%, rgba(52,152,219,0.2) 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; }
        .stat-icon i { font-size: 32px; color: #3498db; }
        .stat-number { font-size: 2.5rem; font-weight: 800; color: #2c3e50; margin-bottom: 5px; }
        .stat-label { color: #6c757d; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 1px; }
        .stat-alert { color: #e74c3c; }
        
        .features { padding: 80px 0; background: #f8fafc; }
        .section-title { text-align: center; margin-bottom: 60px; }
        .section-title h2 { font-size: 2.2rem; font-weight: 800; color: #2c3e50; margin-bottom: 10px; }
        .section-title p { color: #64748b; font-size: 1.1rem; }
        .feature-card { background: white; border-radius: 20px; padding: 35px; text-align: center; box-shadow: 0 5px 20px rgba(0,0,0,0.05); transition: all 0.3s; height: 100%; border: 1px solid #e9ecef; }
        .feature-card:hover { transform: translateY(-10px); box-shadow: 0 20px 40px rgba(0,0,0,0.1); }
        .feature-icon { width: 80px; height: 80px; background: linear-gradient(135deg, #3498db 0%, #2980b9 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 25px; }
        .feature-icon i { font-size: 36px; color: white; }
        .feature-card h3 { font-size: 1.3rem; font-weight: 700; margin-bottom: 15px; color: #2c3e50; }
        .feature-card p { color: #6c757d; line-height: 1.6; }
        
        .products-preview { padding: 80px 0; background: white; }
        .product-card { background: white; border-radius: 16px; overflow: hidden; box-shadow: 0 5px 20px rgba(0,0,0,0.05); transition: all 0.3s; height: 100%; border: 1px solid #e9ecef; cursor: pointer; }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 15px 30px rgba(0,0,0,0.1); border-color: #3498db; }
        .product-img { height: 180px; background: linear-gradient(135deg, #f8fafc 0%, #e9ecef 100%); display: flex; align-items: center; justify-content: center; position: relative; }
        .product-img img { width: 100%; height: 100%; object-fit: cover; }
        .product-img i { font-size: 48px; color: #3498db; }
        .product-body { padding: 20px; }
        .product-title { font-weight: 700; margin-bottom: 5px; color: #2c3e50; }
        .product-ref { font-size: 11px; color: #94a3b8; font-family: monospace; margin-bottom: 10px; }
        .product-price { color: #3498db; font-weight: 800; font-size: 1.3rem; margin-bottom: 10px; }
        .product-category { font-size: 11px; color: #6c757d; margin-top: 5px; }
        
        .best-sellers { padding: 80px 0; background: #f8fafc; }
        .best-seller-card { background: white; border-radius: 12px; padding: 20px; margin-bottom: 15px; display: flex; align-items: center; justify-content: space-between; transition: all 0.3s; border: 1px solid #e9ecef; cursor: pointer; }
        .best-seller-card:hover { transform: translateX(5px); border-color: #3498db; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .best-seller-rank { width: 40px; height: 40px; background: #3498db; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; }
        .best-seller-info { flex: 1; margin-left: 15px; }
        .best-seller-name { font-weight: 700; color: #2c3e50; }
        .best-seller-stats { font-size: 12px; color: #6c757d; }
        .best-seller-price { font-weight: 700; color: #3498db; }
        
        .categories-section { padding: 80px 0; background: white; }
        .category-card { background: white; border-radius: 12px; padding: 25px; text-align: center; transition: all 0.3s; border: 1px solid #e9ecef; text-decoration: none; display: block; cursor: pointer; }
        .category-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0,0,0,0.1); border-color: #3498db; }
        .category-icon { width: 60px; height: 60px; background: rgba(52,152,219,0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; }
        .category-icon i { font-size: 28px; color: #3498db; }
        .category-name { font-weight: 700; color: #2c3e50; margin-bottom: 5px; }
        .category-count { font-size: 12px; color: #6c757d; }
        
        .testimonials { padding: 80px 0; background: #f8fafc; }
        .testimonial-card { background: white; border-radius: 16px; padding: 30px; text-align: center; box-shadow: 0 5px 20px rgba(0,0,0,0.05); height: 100%; }
        .testimonial-avatar { width: 70px; height: 70px; background: linear-gradient(135deg, #3498db 0%, #2c3e50 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px; color: white; font-size: 28px; font-weight: bold; }
        .testimonial-text { font-style: italic; color: #4a5568; margin-bottom: 15px; }
        .testimonial-name { font-weight: 700; color: #2c3e50; }
        .testimonial-entreprise { font-size: 12px; color: #6c757d; }
        .stars { color: #f39c12; margin-bottom: 10px; }
        
        .cta-section { padding: 80px 0; background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%); color: white; text-align: center; }
        .cta-section h2 { font-size: 2.2rem; font-weight: 800; margin-bottom: 15px; }
        .cta-section p { font-size: 1.1rem; opacity: 0.9; margin-bottom: 30px; }
        .btn-cta { background: white; color: #3498db; padding: 14px 40px; border-radius: 40px; font-weight: 700; text-decoration: none; display: inline-block; transition: all 0.3s; }
        .btn-cta:hover { transform: translateY(-3px); box-shadow: 0 10px 25px rgba(0,0,0,0.2); color: #2980b9; }
        
        .modal-content { border-radius: 16px; border: none; }
        .modal-header { background: #f8fafc; border-bottom: 1px solid #e9ecef; padding: 20px 24px; }
        .modal-body { padding: 24px; }
        .detail-row { display: flex; padding: 8px 0; border-bottom: 1px solid #e9ecef; }
        .detail-label { width: 120px; font-weight: 600; color: #4a5568; }
        .detail-value { flex: 1; color: #2c3e50; }
        
        footer { background: #1a2632; color: white; padding: 60px 0 30px; }
        footer h5 { font-weight: 700; margin-bottom: 20px; }
        footer a { color: #94a3b8; text-decoration: none; transition: color 0.3s; }
        footer a:hover { color: #3498db; }
        .footer-links { list-style: none; padding: 0; }
        .footer-links li { margin-bottom: 10px; }
        .social-icons a { display: inline-block; width: 36px; height: 36px; background: rgba(255,255,255,0.1); border-radius: 50%; text-align: center; line-height: 36px; margin-right: 10px; transition: all 0.3s; }
        .social-icons a:hover { background: #3498db; transform: translateY(-3px); }
        
        @media (max-width: 768px) { .hero h1 { font-size: 2rem; } .stat-number { font-size: 1.8rem; } .navbar .ms-auto { margin-top: 10px; } }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand" href="index.php"><i class="fas fa-warehouse me-2"></i>gestionentrepot<span style="color: #3498db;"></span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item"><a class="nav-link active" href="index.php">Accueil</a></li>
                <li class="nav-item"><a class="nav-link" href="catalogue.php">Catalogue</a></li>
                <li class="nav-item"><a class="nav-link" href="a_propos.php">À propos</a></li>
                <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                <li class="nav-item ms-2"><a href="login.php" class="btn btn-outline-primary-nav btn-nav">Connexion</a></li>
                <li class="nav-item ms-2"><a href="register.php" class="btn btn-primary-nav btn-nav">Inscription</a></li>
            </ul>
        </div>
    </div>
</nav>

<section class="hero">
    <div class="container text-center">
        <h1>Gestion de Stock d'Entrepôt</h1>
        <p>Minimisez les ruptures de stock grâce à une gestion proactive et intelligente</p>
        <a href="register.php" class="btn-hero">Commencer gratuitement <i class="fas fa-arrow-right ms-2"></i></a>
    </div>
</section>

<section class="stats-section">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-3 col-sm-6"><div class="stat-card"><div class="stat-icon"><i class="fas fa-boxes"></i></div><div class="stat-number"><?= number_format($stats['total_produits']) ?></div><div class="stat-label">Produits actifs</div></div></div>
            <div class="col-md-3 col-sm-6"><div class="stat-card"><div class="stat-icon"><i class="fas fa-shopping-cart"></i></div><div class="stat-number"><?= number_format($stats['total_commandes']) ?></div><div class="stat-label">Commandes</div></div></div>
            <div class="col-md-3 col-sm-6"><div class="stat-card"><div class="stat-icon"><i class="fas fa-users"></i></div><div class="stat-number"><?= number_format($stats['total_clients']) ?></div><div class="stat-label">Clients actifs</div></div></div>
            <div class="col-md-3 col-sm-6"><div class="stat-card"><div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div><div class="stat-number <?= $stats['stock_alerte'] > 0 ? 'stat-alert' : '' ?>"><?= number_format($stats['stock_alerte']) ?></div><div class="stat-label">Alertes stock</div></div></div>
        </div>
    </div>
</section>

<section class="features">
    <div class="container">
        <div class="section-title"><h2>Fonctionnalités principales</h2><p>Une solution complète pour optimiser votre gestion d'entrepôt</p></div>
        <div class="row g-4">
            <div class="col-md-4"><div class="feature-card"><div class="feature-icon"><i class="fas fa-truck-loading"></i></div><h3>Réception de marchandises</h3><p>Gérez les entrées de stock avec traçabilité complète, lots et numéros de série</p></div></div>
            <div class="col-md-4"><div class="feature-card"><div class="feature-icon"><i class="fas fa-clipboard-list"></i></div><h3>Inventaire tournant</h3><p>Comptez vos stocks par zone, identifiez les écarts et corrigez en temps réel</p></div></div>
            <div class="col-md-4"><div class="feature-card"><div class="feature-icon"><i class="fas fa-box-open"></i></div><h3>Préparation de commandes</h3><p>Optimisez le picking, préparez vos commandes et suivez les expéditions</p></div></div>
        </div>
    </div>
</section>

<?php if (!empty($produits_disponibles)): ?>
<section class="products-preview">
    <div class="container">
        <div class="section-title"><h2>Produits disponibles</h2><p>Découvrez nos produits en stock</p></div>
        <div class="row g-4">
            <?php foreach ($produits_disponibles as $p): 
                $image_path = "uploads/produits/" . $p['reference'] . ".jpg";
            ?>
            <div class="col-md-4 col-lg-4">
                <div class="product-card" onclick="viewProduit(<?= $p['id'] ?>)">
                    <div class="product-img">
                        <?php if (file_exists($image_path)): ?>
                            <img src="<?= $image_path ?>" alt="<?= htmlspecialchars($p['libelle']) ?>">
                        <?php else: ?>
                            <i class="fas fa-box-open"></i>
                        <?php endif; ?>
                    </div>
                    <div class="product-body">
                        <h5 class="product-title"><?= htmlspecialchars($p['libelle'] ?? 'Produit') ?></h5>
                        <div class="product-ref">Réf: <?= htmlspecialchars($p['reference'] ?? '-') ?></div>
                        <div class="product-price"><?= number_format($p['prix_unitaire'] ?? 0, 2) ?> €</div>
                        <div class="product-category"><i class="fas fa-tag me-1"></i><?= htmlspecialchars($p['categorie_nom'] ?? 'Non catégorisé') ?></div>
                        <div class="mt-2"><small class="text-muted"><i class="fas fa-box me-1"></i>Stock: <?= number_format($p['stock']) ?> unités</small></div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-5">
            <a href="catalogue.php" class="btn btn-outline-primary rounded-pill px-5 py-3">Voir tout le catalogue <i class="fas fa-arrow-right ms-2"></i></a>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if (!empty($meilleures_ventes)): ?>
<section class="best-sellers">
    <div class="container">
        <div class="section-title"><h2><i class="fas fa-trophy me-2 text-warning"></i>Meilleures ventes</h2><p>Les produits les plus commandés par nos clients</p></div>
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <?php $rank = 1; foreach ($meilleures_ventes as $mv): ?>
                <div class="best-seller-card" onclick="viewProduit(<?= $mv['id'] ?>)">
                    <div class="best-seller-rank"><?= $rank++ ?></div>
                    <div class="best-seller-info">
                        <div class="best-seller-name"><?= htmlspecialchars($mv['libelle']) ?></div>
                        <div class="best-seller-stats"><?= $mv['total_vendu'] ?> unités vendues • <?= $mv['nb_commandes'] ?> commandes</div>
                    </div>
                    <div class="best-seller-price"><?= number_format($mv['prix_unitaire'], 2) ?> €</div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if (!empty($categories_populaires)): ?>
<section class="categories-section">
    <div class="container">
        <div class="section-title"><h2>Catégories populaires</h2><p>Explorez nos catégories de produits</p></div>
        <div class="row g-4">
            <?php 
            $icons = ['Informatique' => 'fa-laptop', 'Smartphones' => 'fa-mobile-alt', 'Audio' => 'fa-headphones', 'Écrans / Moniteurs' => 'fa-tv', 'Périphériques' => 'fa-keyboard', 'Réseau' => 'fa-network-wired', 'Stockage' => 'fa-hdd', 'Accessoires' => 'fa-plug', 'Gaming' => 'fa-gamepad', 'Photo / Vidéo' => 'fa-camera'];
            foreach ($categories_populaires as $cat): 
                $icon = $icons[$cat['nom']] ?? 'fa-tag';
            ?>
            <div class="col-md-3 col-sm-6">
                <a href="catalogue.php?categorie=<?= $cat['id'] ?>" class="category-card">
                    <div class="category-icon"><i class="fas <?= $icon ?>"></i></div>
                    <div class="category-name"><?= htmlspecialchars($cat['nom']) ?></div>
                    <div class="category-count"><?= $cat['nb_produits'] ?> produits</div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="testimonials">
    <div class="container">
        <div class="section-title"><h2><i class="fas fa-quote-left me-2"></i>Ce que disent nos clients</h2><p>Ils nous font confiance</p></div>
        <div class="row g-4">
            <?php foreach ($temoignages as $t): ?>
            <div class="col-md-4">
                <div class="testimonial-card">
                    <div class="testimonial-avatar"><?= strtoupper(substr($t['nom'], 0, 1)) ?></div>
                    <div class="stars"><?= str_repeat('<i class="fas fa-star"></i>', $t['note']) ?><?= str_repeat('<i class="far fa-star"></i>', 5 - $t['note']) ?></div>
                    <div class="testimonial-text">"<?= htmlspecialchars($t['message']) ?>"</div>
                    <div class="testimonial-name"><?= htmlspecialchars($t['nom']) ?></div>
                    <div class="testimonial-entreprise"><?= htmlspecialchars($t['entreprise']) ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="cta-section">
    <div class="container">
        <h2>Prêt à optimiser votre gestion de stock ?</h2>
        <p>Rejoignez des milliers d'entreprises qui nous font confiance</p>
        <a href="register.php" class="btn-cta">Commencer maintenant <i class="fas fa-arrow-right ms-2"></i></a>
    </div>
</section>

<footer>
    <div class="container">
        <div class="row">
            <div class="col-md-4 mb-4"><h5><i class="fas fa-warehouse me-2"></i>WarehousePro</h5><p class="text-white-50 small">Solution professionnelle de gestion d'entrepôt et de stock en temps réel pour optimiser votre supply chain.</p><div class="social-icons mt-3"><a href="#"><i class="fab fa-facebook-f"></i></a><a href="#"><i class="fab fa-twitter"></i></a><a href="#"><i class="fab fa-linkedin-in"></i></a><a href="#"><i class="fab fa-github"></i></a></div></div>
            <div class="col-md-2 mb-4"><h5>Navigation</h5><ul class="footer-links"><li><a href="index.php">Accueil</a></li><li><a href="catalogue.php">Catalogue</a></li><li><a href="a_propos.php">À propos</a></li><li><a href="contact.php">Contact</a></li></ul></div>
            <div class="col-md-2 mb-4"><h5>Ressources</h5><ul class="footer-links"><li><a href="#">Support</a></li><li><a href="#">Documentation</a></li><li><a href="#">FAQ</a></li><li><a href="#">Blog</a></li></ul></div>
            <div class="col-md-4 mb-4"><h5>Contact</h5><ul class="footer-links"><li><i class="fas fa-envelope me-2"></i> contact@warehousepro.com</li><li><i class="fas fa-phone me-2"></i> +33 1 23 45 67 89</li><li><i class="fas fa-map-marker-alt me-2"></i> 123 Avenue de la Tech, 75001 Paris</li></ul></div>
        </div>
        <hr><div class="text-center small text-white-50">&copy; <?= date('Y') ?> WarehousePro - Gestion de Stock d'Entrepôt. Tous droits réservés.</div>
    </div>
</footer>

<!-- Modal Visualisation Produit -->
<div class="modal fade" id="viewProductModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-box me-2 text-primary"></i>Détails du produit</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="viewProductBody">
                <div class="text-center py-4"><div class="spinner-border text-primary"></div><p class="mt-2">Chargement...</p></div>
            </div>
            <div class="modal-footer">
                <a href="register.php" class="btn btn-primary">S'inscrire pour voir les prix</a>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    let viewProductModal;
    document.addEventListener('DOMContentLoaded', function() {
        viewProductModal = new bootstrap.Modal(document.getElementById('viewProductModal'));
    });
    
    function viewProduit(id) {
        const modalBody = document.getElementById('viewProductBody');
        modalBody.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary"></div><p class="mt-2">Chargement...</p></div>';
        viewProductModal.show();
        
        fetch('?get_produit=' + id)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    modalBody.innerHTML = '<div class="alert alert-danger">Erreur: ' + data.error + '</div>';
                    return;
                }
                
                let imagePath = 'uploads/produits/' + data.reference + '.jpg';
                let imageHtml = '';
                
                fetch(imagePath, { method: 'HEAD' })
                    .then(response => {
                        if (response.ok) {
                            imageHtml = '<div class="detail-row"><div class="detail-label">Image:</div><div class="detail-value"><img src="' + imagePath + '" style="max-height: 150px; border-radius: 8px;"></div></div>';
                        }
                        let html = `
                            <div class="mb-4">
                                <h6 class="mb-3">Informations générales</h6>
                                ${imageHtml}
                                <div class="detail-row"><div class="detail-label">Référence:</div><div class="detail-value"><code>${escapeHtml(data.reference || '-')}</code></div></div>
                                <div class="detail-row"><div class="detail-label">Libellé:</div><div class="detail-value"><strong>${escapeHtml(data.libelle || '-')}</strong></div></div>
                                <div class="detail-row"><div class="detail-label">Description:</div><div class="detail-value">${escapeHtml(data.description || '-')}</div></div>
                                <div class="detail-row"><div class="detail-label">Catégorie:</div><div class="detail-value">${escapeHtml(data.categorie_nom || '-')}</div></div>
                                <div class="detail-row"><div class="detail-label">Stock disponible:</div><div class="detail-value">${data.stock_total || 0} unités</div></div>
                            </div>
                        `;
                        modalBody.innerHTML = html;
                    });
            })
            .catch(error => {
                modalBody.innerHTML = '<div class="alert alert-danger">Erreur de chargement</div>';
            });
    }
    
    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/[&<>]/g, function(m) {
            if (m === '&') return '&amp;';
            if (m === '<') return '&lt;';
            if (m === '>') return '&gt;';
            return m;
        });
    }
</script>
</body>
</html>