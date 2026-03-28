<?php
// a_propos.php - Page À propos
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>À propos - Gestion Stock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f5f7fa; font-family: 'Segoe UI', sans-serif; margin: 0; }
        
        /* Header fixe */
        .navbar {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: #2c3e50;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 1rem 0;
        }
        .navbar-brand { font-size: 1.5rem; font-weight: bold; color: white !important; }
        .navbar-brand i { color: #3498db; }
        .nav-link { color: rgba(255,255,255,0.8) !important; transition: all 0.3s; font-weight: 500; margin: 0 5px; }
        .nav-link:hover { color: white !important; }
        .nav-link.active { color: #3498db !important; }
        .btn-nav { padding: 8px 20px; border-radius: 30px; font-weight: 500; }
        .btn-outline-light:hover { background: #3498db; border-color: #3498db; }
        .btn-light { background: #3498db; border-color: #3498db; color: white; }
        .btn-light:hover { background: #2980b9; transform: translateY(-2px); }
        
        .page-header { background: linear-gradient(135deg, #2c3e50 0%, #3498db 100%); color: white; padding: 60px 0; text-align: center; }
        .about-section { padding: 60px 0; }
        .about-card { background: white; border-radius: 20px; padding: 30px; margin-bottom: 30px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .value-icon { width: 70px; height: 70px; background: #eef2ff; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; font-size: 28px; color: #3498db; }
        footer { background: #2c3e50; color: white; padding: 40px 0 20px; margin-top: 50px; }
        footer a { color: #94a3b8; text-decoration: none; }
        footer a:hover { color: white; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php"><i class="fas fa-warehouse me-2"></i>Gestionentrepot</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item"><a class="nav-link" href="index.php">Accueil</a></li>
                 <li class="nav-item"><a class="nav-link" href="catalogue.php">catalogue</a></li>
                <li class="nav-item"><a class="nav-link active" href="a_propos.php">À propos</a></li>
                <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                <li class="nav-item ms-2"><a href="login.php" class="btn btn-outline-light btn-nav">Connexion</a></li>
                <li class="nav-item ms-2"><a href="register.php" class="btn btn-light btn-nav">Inscription</a></li>
            </ul>
        </div>
    </div>
</nav>

<section class="page-header">
    <div class="container">
        <h1><i class="fas fa-info-circle me-2"></i>À propos de nous</h1>
        <p class="lead mb-0">Découvrez notre histoire et nos valeurs</p>
    </div>
</section>

<section class="about-section">
    <div class="container">
        <div class="row">
            <div class="col-lg-6 mb-4">
                <div class="about-card h-100">
                    <h3 class="mb-3">Notre Mission</h3>
                    <p class="text-muted">Simplifier la gestion logistique des entreprises grâce à une plateforme innovante et intuitive.</p>
                    <p class="text-muted mt-3">Gestion Stock est né de la volonté de moderniser la gestion des entrepôts en offrant une solution complète, temps réel et accessible à tous les acteurs de la chaîne logistique.</p>
                </div>
            </div>
            <div class="col-lg-6 mb-4">
                <div class="about-card h-100">
                    <h3 class="mb-3">Notre Vision</h3>
                    <p class="text-muted">Devenir la référence en matière de gestion de stock en offrant une expérience utilisateur exceptionnelle et des fonctionnalités innovantes.</p>
                    <p class="text-muted mt-3">Nous croyons en une gestion proactive qui anticipe les besoins et minimise les ruptures de stock.</p>
                </div>
            </div>
        </div>
        
        <div class="row mt-4">
            <div class="col-12">
                <div class="about-card text-center">
                    <h3 class="mb-4">Nos valeurs</h3>
                    <div class="row g-4">
                        <div class="col-md-4">
                            <div class="value-icon"><i class="fas fa-chart-line"></i></div>
                            <h5>Innovation</h5>
                            <p class="text-muted small">Des solutions toujours plus performantes</p>
                        </div>
                        <div class="col-md-4">
                            <div class="value-icon"><i class="fas fa-handshake"></i></div>
                            <h5>Confiance</h5>
                            <p class="text-muted small">Une relation transparente avec nos clients</p>
                        </div>
                        <div class="col-md-4">
                            <div class="value-icon"><i class="fas fa-rocket"></i></div>
                            <h5>Performance</h5>
                            <p class="text-muted small">Des résultats mesurables et durables</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<footer>
    <div class="container">
        <div class="row">
            <div class="col-md-4 mb-4">
                <h5><i class="fas fa-warehouse me-2"></i>Gestion Stock</h5>
                <p class="text-white-50 small">Solution professionnelle de gestion d'entrepôt et de stock en temps réel.</p>
            </div>
            <div class="col-md-4 mb-4">
                <h5>Liens rapides</h5>
                <ul class="list-unstyled">
                    <li><a href="index.php">Accueil</a></li>
                    <li><a href="produits.php">Produits</a></li>
                    <li><a href="a_propos.php">À propos</a></li>
                    <li><a href="contact.php">Contact</a></li>
                </ul>
            </div>
            <div class="col-md-4 mb-4">
                <h5>Contact</h5>
                <p class="text-white-50 small mb-1"><i class="fas fa-envelope me-2"></i>contact@gestionstock.com</p>
                <p class="text-white-50 small"><i class="fas fa-phone me-2"></i>+33 1 23 45 67 89</p>
            </div>
        </div>
        <hr class="bg-white-50">
        <div class="text-center small text-white-50">
            &copy; <?= date('Y') ?> Gestion de Stock d'Entrepôt - Tous droits réservés
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>