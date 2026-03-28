<?php
// catalogue.php - Catalogue public des produits
require_once 'config/database.php';
session_start();

// Récupérer les filtres
$categorie_id = isset($_GET['categorie']) ? intval($_GET['categorie']) : 0;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Récupérer les produits disponibles (avec stock > 0) - LIMITÉ À 50
$produits = [];
try {
    $sql = "
        SELECT p.id, p.libelle, p.reference, p.prix_unitaire, p.description,
               COALESCE(s.quantite_disponible, 0) as stock,
               c.nom as categorie_nom,
               c.id as categorie_id
        FROM produits p
        LEFT JOIN stocks s ON p.id = s.produit_id
        LEFT JOIN categories c ON p.categorie_id = c.id
        WHERE p.actif = 1 
        AND COALESCE(s.quantite_disponible, 0) > 0
    ";
    
    if ($categorie_id > 0) {
        $sql .= " AND p.categorie_id = $categorie_id";
    }
    if (!empty($search)) {
        $escaped = addslashes($search);
        $sql .= " AND (p.reference LIKE '%$escaped%' OR p.libelle LIKE '%$escaped%')";
    }
    
    $sql .= " ORDER BY p.created_at DESC LIMIT 50";
    
    $stmt = $pdo->query($sql);
    $produits = $stmt->fetchAll();
} catch (PDOException $e) {
    $produits = [];
}

// Récupérer toutes les catégories pour le filtre
$categories = [];
try {
    $stmt = $pdo->query("SELECT id, nom FROM categories WHERE actif = 1 ORDER BY nom");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

// Compter les produits par catégorie
$produits_par_categorie = [];
try {
    $stmt = $pdo->query("
        SELECT c.id, c.nom, COUNT(p.id) as total
        FROM categories c
        LEFT JOIN produits p ON c.id = p.categorie_id AND p.actif = 1
        LEFT JOIN stocks s ON p.id = s.produit_id AND s.quantite_disponible > 0
        WHERE c.actif = 1
        GROUP BY c.id
        ORDER BY total DESC
        LIMIT 8
    ");
    $produits_par_categorie = $stmt->fetchAll();
} catch (PDOException $e) {
    $produits_par_categorie = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catalogue - WarehousePro</title>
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
        
        .products-preview { padding: 40px 0 80px; background: white; }
        .section-title { text-align: center; margin-bottom: 40px; }
        .section-title h2 { font-size: 2rem; font-weight: 800; color: #2c3e50; margin-bottom: 10px; }
        .section-title p { color: #64748b; font-size: 1rem; }
        
        .product-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: all 0.3s;
            height: 100%;
            border: 1px solid #e9ecef;
            cursor: pointer;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
            border-color: #3498db;
        }
        .product-img {
            height: 180px;
            background: linear-gradient(135deg, #f8fafc 0%, #e9ecef 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }
        .product-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .product-img i {
            font-size: 48px;
            color: #3498db;
        }
        .product-body { padding: 20px; }
        .product-title { font-weight: 700; margin-bottom: 5px; color: #2c3e50; }
        .product-ref { font-size: 11px; color: #94a3b8; font-family: monospace; margin-bottom: 5px; }
        .product-price { color: #3498db; font-weight: 800; font-size: 1.2rem; margin-bottom: 5px; }
        .product-category { font-size: 11px; color: #6c757d; margin-top: 5px; }
        .stock-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
        }
        .stock-badge.bg-success { background: #d4edda; color: #155724; }
        .stock-badge.bg-warning { background: #fef3c7; color: #b45309; }
        .stock-badge.bg-danger { background: #fee2e2; color: #dc2626; }
        
        .filter-bar {
            background: white;
            border-radius: 12px;
            padding: 15px 20px;
            margin-bottom: 30px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        .category-badge {
            background: white;
            border-radius: 30px;
            padding: 8px 20px;
            margin: 0 5px 10px 0;
            display: inline-block;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            transition: all 0.3s;
            text-decoration: none;
            color: #2c3e50;
            font-size: 14px;
        }
        .category-badge:hover { background: #3498db; color: white; transform: translateY(-2px); }
        .category-badge.active { background: #3498db; color: white; }
        .btn-commander {
            background: #3498db;
            color: white;
            border: none;
            padding: 8px 20px;
            border-radius: 8px;
            transition: all 0.3s;
            width: 100%;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        .btn-commander:hover { background: #2980b9; transform: translateY(-2px); color: white; }
        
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
        
        @media (max-width: 768px) {
            .product-img { height: 150px; }
            .navbar .ms-auto { margin-top: 10px; }
        }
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
                <li class="nav-item"><a class="nav-link" href="index.php">Accueil</a></li>
                <li class="nav-item"><a class="nav-link active" href="catalogue.php">Catalogue</a></li>
                <li class="nav-item"><a class="nav-link" href="a_propos.php">À propos</a></li>
                <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                <li class="nav-item ms-2"><a href="login.php" class="btn btn-outline-primary-nav btn-nav">Connexion</a></li>
                <li class="nav-item ms-2"><a href="register.php" class="btn btn-primary-nav btn-nav">Inscription</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="products-preview">
    <div class="container">
        <div class="section-title">
            <h2>Nos produits</h2>
            <p>Découvrez notre catalogue de produits disponibles</p>
        </div>
        
        <!-- Filtre par catégorie -->
        <div class="mb-4">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="?categorie=0" class="category-badge <?= $categorie_id == 0 ? 'active' : '' ?>">
                    <i class="fas fa-th-large me-1"></i>Tous
                </a>
                <?php foreach ($categories as $cat): ?>
                    <a href="?categorie=<?= $cat['id'] ?>" class="category-badge <?= $categorie_id == $cat['id'] ? 'active' : '' ?>">
                        <i class="fas fa-tag me-1"></i><?= htmlspecialchars($cat['nom']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="filter-bar">
            <form method="GET" class="row g-3">
                <?php if ($categorie_id > 0): ?>
                    <input type="hidden" name="categorie" value="<?= $categorie_id ?>">
                <?php endif; ?>
                <div class="col-md-10">
                    <input type="text" name="search" class="form-control" placeholder="Rechercher un produit par nom ou référence..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search me-2"></i>Filtrer</button>
                </div>
            </form>
        </div>
        
        <?php if (empty($produits)): ?>
            <div class="text-center py-5">
                <i class="fas fa-box-open fa-4x text-muted mb-3"></i>
                <h3>Aucun produit disponible</h3>
                <p>Revenez plus tard pour découvrir nos nouveautés.</p>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($produits as $p): 
                    $image_path = "uploads/produits/" . $p['reference'] . ".jpg";
                    $stock = intval($p['stock']);
                    $stock_class = '';
                    $stock_text = '';
                    if ($stock <= 0) { $stock_class = 'bg-danger'; $stock_text = 'Rupture'; }
                    elseif ($stock <= 5) { $stock_class = 'bg-warning'; $stock_text = 'Stock faible'; }
                    else { $stock_class = 'bg-success'; $stock_text = $stock . ' unités'; }
                ?>
                <div class="col-md-4 col-lg-3">
                    <div class="product-card" onclick="viewProduct(<?= $p['id'] ?>)">
                        <div class="product-img position-relative">
                            <?php if (file_exists($image_path)): ?>
                                <img src="<?= $image_path ?>" alt="<?= htmlspecialchars($p['libelle']) ?>">
                            <?php else: ?>
                                <i class="fas fa-box-open"></i>
                            <?php endif; ?>
                            <span class="stock-badge <?= $stock_class ?>"><?= $stock_text ?></span>
                        </div>
                        <div class="product-body">
                            <h5 class="product-title"><?= htmlspecialchars($p['libelle']) ?></h5>
                            <div class="product-ref">Réf: <?= htmlspecialchars($p['reference']) ?></div>
                            <div class="product-price"><?= number_format($p['prix_unitaire'], 2) ?> €</div>
                            <div class="product-category"><i class="fas fa-tag me-1"></i><?= htmlspecialchars($p['categorie_nom'] ?? 'Non catégorisé') ?></div>
                            <div class="mt-3">
                                <a href="register.php" class="btn-commander">Commander <i class="fas fa-arrow-right ms-2"></i></a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <?php if (count($produits) >= 50): ?>
                <div class="text-center mt-4">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Affichage des 50 premiers produits. Utilisez les filtres pour voir plus de produits.
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        
        <!-- Aperçu des catégories -->
        <div class="mt-5 pt-3">
            <hr>
            <h5 class="mb-3"><i class="fas fa-chart-bar me-2 text-primary"></i>Nos catégories</h5>
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($produits_par_categorie as $cat): ?>
                    <a href="?categorie=<?= $cat['id'] ?>" class="btn btn-outline-secondary rounded-pill">
                        <?= htmlspecialchars($cat['nom']) ?>
                        <span class="badge bg-primary ms-1"><?= $cat['total'] ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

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

<!-- Modal Détails produit -->
<div class="modal fade" id="productModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-box me-2 text-primary"></i>Détails du produit</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="productModalBody">
                <div class="text-center py-4"><div class="spinner-border text-primary"></div><p class="mt-2">Chargement...</p></div>
            </div>
            <div class="modal-footer">
                <a href="register.php" class="btn btn-primary">S'inscrire pour commander</a>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function viewProduct(id) {
        const modalBody = document.getElementById('productModalBody');
        modalBody.innerHTML = '<div class="text-center py-4"><div class="spinner-border text-primary"></div><p class="mt-2">Chargement...</p></div>';
        
        fetch('index.php?get_produit=' + id)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    modalBody.innerHTML = '<div class="alert alert-danger">Erreur de chargement</div>';
                    return;
                }
                let imagePath = 'uploads/produits/' + data.reference + '.jpg';
                let html = `
                    <div class="row">
                        <div class="col-md-5 text-center">
                            <img src="${imagePath}" style="max-height: 200px; max-width: 100%; border-radius: 8px;" onerror="this.src='https://via.placeholder.com/200'">
                        </div>
                        <div class="col-md-7">
                            <h4>${escapeHtml(data.libelle)}</h4>
                            <div class="detail-row"><div class="detail-label">Référence:</div><div class="detail-value"><code>${escapeHtml(data.reference)}</code></div></div>
                            <div class="detail-row"><div class="detail-label">Prix:</div><div class="detail-value"><span class="text-primary fs-4 fw-bold">${parseFloat(data.prix_unitaire).toFixed(2)} €</span></div></div>
                            <div class="detail-row"><div class="detail-label">Stock disponible:</div><div class="detail-value">${data.stock_total || 0} unités</div></div>
                            <div class="detail-row"><div class="detail-label">Catégorie:</div><div class="detail-value">${escapeHtml(data.categorie_nom || '-')}</div></div>
                            <div class="detail-row"><div class="detail-label">Description:</div><div class="detail-value">${escapeHtml(data.description || '-')}</div></div>
                        </div>
                    </div>
                `;
                modalBody.innerHTML = html;
                new bootstrap.Modal(document.getElementById('productModal')).show();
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