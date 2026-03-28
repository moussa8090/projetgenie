<?php
// download_sports_images.php - Télécharger les images Sports & Loisirs
$upload_dir = 'uploads/produits/';
if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

$images = [
    'SP-001.jpg' => 'https://picsum.photos/id/100/300/300',
    'SP-002.jpg' => 'https://picsum.photos/id/101/300/300',
    'SP-003.jpg' => 'https://picsum.photos/id/102/300/300',
    'SP-004.jpg' => 'https://picsum.photos/id/103/300/300',
    'SP-005.jpg' => 'https://picsum.photos/id/104/300/300',
    'VELO-001.jpg' => 'https://picsum.photos/id/105/300/300',
    'VELO-002.jpg' => 'https://picsum.photos/id/106/300/300',
    'VELO-003.jpg' => 'https://picsum.photos/id/107/300/300',
    'VELO-004.jpg' => 'https://picsum.photos/id/108/300/300',
    'VELO-005.jpg' => 'https://picsum.photos/id/109/300/300',
    'CAMP-001.jpg' => 'https://picsum.photos/id/110/300/300',
    'CAMP-002.jpg' => 'https://picsum.photos/id/111/300/300',
    'CAMP-003.jpg' => 'https://picsum.photos/id/112/300/300',
    'CAMP-004.jpg' => 'https://picsum.photos/id/113/300/300',
    'CAMP-005.jpg' => 'https://picsum.photos/id/114/300/300',
    'FIT-001.jpg' => 'https://picsum.photos/id/115/300/300',
    'FIT-002.jpg' => 'https://picsum.photos/id/116/300/300',
    'FIT-003.jpg' => 'https://picsum.photos/id/117/300/300',
    'FIT-004.jpg' => 'https://picsum.photos/id/118/300/300',
    'FIT-005.jpg' => 'https://picsum.photos/id/119/300/300',
];

echo "<h1>Téléchargement des images Sports & Loisirs</h1>";
echo "<ul>";
foreach ($images as $filename => $url) {
    $path = $upload_dir . $filename;
    if (file_exists($path) && filesize($path) > 0) {
        echo "<li style='color:blue'>⏵ $filename - déjà existant</li>";
    } else {
        $content = @file_get_contents($url);
        if ($content && file_put_contents($path, $content)) {
            echo "<li style='color:green'>✓ $filename - téléchargé</li>";
        } else {
            echo "<li style='color:red'>✗ $filename - échec</li>";
        }
    }
}
echo "</ul>";
echo "<h2>✅ Téléchargement terminé !</h2>";
echo "<p>Images dans : " . realpath($upload_dir) . "</p>";
?>