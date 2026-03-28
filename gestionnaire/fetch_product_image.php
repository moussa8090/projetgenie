<?php
// gestionnaire/fetch_product_image.php
header('Content-Type: application/json');

// Fonction pour récupérer depuis Unsplash (gratuit)
function fetchFromUnsplash($query) {
    return "https://source.unsplash.com/featured/500x500?" . urlencode($query);
}

// Fonction pour récupérer depuis Pexels (gratuit avec clé)
function fetchFromPexels($query) {
    // Inscrivez-vous sur https://www.pexels.com/api/ pour une clé gratuite
    // 200 requêtes par heure gratuit
    $api_key = "VOTRE_CLE_API_PEXELS"; // Remplacez par votre clé
    
    $url = "https://api.pexels.com/v1/search?query=" . urlencode($query) . "&per_page=1&orientation=square";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: ' . $api_key]);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    $data = json_decode($response, true);
    
    if (!empty($data['photos'][0]['src']['medium'])) {
        return $data['photos'][0]['src']['medium'];
    }
    return null;
}

// Fonction pour récupérer depuis Pixabay (gratuit)
function fetchFromPixabay($query) {
    // Inscrivez-vous sur https://pixabay.com/api/docs/ pour une clé gratuite
    $api_key = "VOTRE_CLE_API_PIXABAY";
    
    $url = "https://pixabay.com/api/?key=" . $api_key . "&q=" . urlencode($query) . "&image_type=photo&per_page=1";
    
    $response = file_get_contents($url);
    $data = json_decode($response, true);
    
    if (!empty($data['hits'][0]['webformatURL'])) {
        return $data['hits'][0]['webformatURL'];
    }
    return null;
}

// Fonction pour générer une image placeholder avec le nom du produit
function generatePlaceholder($query) {
    return "https://via.placeholder.com/500x500?text=" . urlencode($query);
}

// Récupérer la requête
$query = $_GET['query'] ?? '';
$reference = $_GET['reference'] ?? '';

if (empty($query)) {
    echo json_encode(['success' => false, 'message' => 'Nom du produit requis']);
    exit();
}

// Vérifier si l'image existe déjà en local
$image_path = "../uploads/produits/" . $reference . ".jpg";
if (!empty($reference) && file_exists($image_path)) {
    echo json_encode([
        'success' => true, 
        'image_url' => "uploads/produits/" . $reference . ".jpg",
        'source' => 'local'
    ]);
    exit();
}

// Essayer de récupérer l'image depuis différentes sources
$image_url = null;

// 1. D'abord Unsplash (le plus fiable sans clé)
$image_url = fetchFromUnsplash($query);

// 2. Si vous avez une clé Pexels, décommentez
// if (!$image_url) {
//     $image_url = fetchFromPexels($query);
// }

// 3. Si vous avez une clé Pixabay, décommentez
// if (!$image_url) {
//     $image_url = fetchFromPixabay($query);
// }

// 4. En dernier recours, un placeholder
if (!$image_url) {
    $image_url = generatePlaceholder($query);
}

echo json_encode([
    'success' => true,
    'image_url' => $image_url,
    'source' => 'unsplash',
    'query' => $query
]);
?>