<?php
// contact.php - Page Contact
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact - Gestion Stock</title>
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
        .contact-section { padding: 60px 0; }
        .contact-card { background: white; border-radius: 20px; padding: 30px; margin-bottom: 30px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); text-align: center; transition: all 0.3s; height: 100%; }
        .contact-card:hover { transform: translateY(-5px); }
        .contact-icon { width: 70px; height: 70px; background: #eef2ff; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; font-size: 28px; color: #3498db; }
        .form-control { border-radius: 12px; border: 1px solid #e2e8f0; padding: 12px 16px; }
        .form-control:focus { border-color: #3498db; box-shadow: 0 0 0 3px rgba(52,152,219,0.1); }
        .btn-send { background: #3498db; color: white; border: none; padding: 12px 30px; border-radius: 30px; font-weight: 600; transition: all 0.3s; }
        .btn-send:hover { background: #2980b9; transform: translateY(-2px); }
        footer { background: #2c3e50; color: white; padding: 40px 0 20px; margin-top: 50px; }
        footer a { color: #94a3b8; text-decoration: none; }
        footer a:hover { color: white; }
        .map-container { border-radius: 20px; overflow: hidden; margin-top: 30px; }
        .map-container iframe { width: 100%; height: 350px; border: none; }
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
                <li class="nav-item"><a class="nav-link" href="a_propos.php">À propos</a></li>
                <li class="nav-item"><a class="nav-link active" href="contact.php">Contact</a></li>
                <li class="nav-item ms-2"><a href="login.php" class="btn btn-outline-light btn-nav">Connexion</a></li>
                <li class="nav-item ms-2"><a href="register.php" class="btn btn-light btn-nav">Inscription</a></li>
            </ul>
        </div>
    </div>
</nav>

<section class="page-header">
    <div class="container">
        <h1><i class="fas fa-envelope me-2"></i>Contactez-nous</h1>
        <p class="lead mb-0">Une question ? N'hésitez pas à nous contacter</p>
    </div>
</section>

<section class="contact-section">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="contact-card">
                    <div class="contact-icon"><i class="fas fa-map-marker-alt"></i></div>
                    <h5>Adresse</h5>
                    <p class="text-muted">123 Avenue de la Logistique<br>75001 Paris, France</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="contact-card">
                    <div class="contact-icon"><i class="fas fa-phone-alt"></i></div>
                    <h5>Téléphone</h5>
                    <p class="text-muted">+33 1 23 45 67 89<br>Lun-Ven: 9h - 18h</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="contact-card">
                    <div class="contact-icon"><i class="fas fa-envelope"></i></div>
                    <h5>Email</h5>
                    <p class="text-muted">contact@gestionstock.com<br>support@gestionstock.com</p>
                </div>
            </div>
        </div>
        
        <div class="row mt-5">
            <div class="col-lg-6 mb-4">
                <div class="contact-card text-start h-100">
                    <h4 class="mb-4"><i class="fas fa-paper-plane me-2 text-primary"></i>Envoyez-nous un message</h4>
                    <form action="traitement_contact.php" method="POST">
                        <div class="mb-3">
                            <input type="text" name="nom" class="form-control" placeholder="Nom complet" required>
                        </div>
                        <div class="mb-3">
                            <input type="email" name="email" class="form-control" placeholder="Email" required>
                        </div>
                        <div class="mb-3">
                            <input type="text" name="sujet" class="form-control" placeholder="Sujet" required>
                        </div>
                        <div class="mb-3">
                            <textarea name="message" class="form-control" rows="5" placeholder="Votre message..." required></textarea>
                        </div>
                        <button type="submit" class="btn-send w-100">Envoyer le message <i class="fas fa-arrow-right ms-2"></i></button>
                    </form>
                </div>
            </div>
            <div class="col-lg-6 mb-4">
                <div class="contact-card h-100">
                    <h4 class="mb-4"><i class="fas fa-clock me-2 text-primary"></i>Horaires d'ouverture</h4>
                    <div class="d-flex justify-content-between mb-2 pb-2 border-bottom">
                        <span>Lundi - Vendredi</span>
                        <span class="fw-bold">9h00 - 18h00</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2 pb-2 border-bottom">
                        <span>Samedi</span>
                        <span class="fw-bold">10h00 - 13h00</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>Dimanche</span>
                        <span class="text-muted">Fermé</span>
                    </div>
                    
                    <hr class="my-4">
                    
                    <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-3">
                        <i class="fas fa-headset fa-2x text-primary"></i>
                        <div>
                            <div class="fw-bold">Support technique</div>
                            <small class="text-muted">Disponible 24h/24, 7j/7</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="map-container mt-4">
            <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d2624.9916256937595!2d2.292292615674151!3d48.85837007928745!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x47e66e2964e34e2d%3A0x8ddca9ee380ef7e0!2sTour%20Eiffel!5e0!3m2!1sfr!2sfr!4v1700000000000!5m2!1sfr!2sfr" allowfullscreen="" loading="lazy"></iframe>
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