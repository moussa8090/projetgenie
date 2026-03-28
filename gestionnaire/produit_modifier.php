<?php
// gestionnaire/produit_modifier.php
require_once '../config/database.php';
require_once '../config/auth.php';
requireRole('GESTIONNAIRE');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: produits.php');
    exit();
}

$id = intval($_POST['id'] ?? 0);
$reference = trim($_POST['reference'] ?? '');
$nom = trim($_POST['nom'] ?? '');
$description = trim($_POST['description'] ?? '');
$categorie_id = !empty($_POST['categorie_id']) ? intval($_POST['categorie_id']) : null;
$fournisseur_id = !empty($_POST['fournisseur_id']) ? intval($_POST['fournisseur_id']) : null;
$prix_achat = floatval($_POST['prix_achat'] ?? 0);
$prix_vente = floatval($_POST['prix_vente'] ?? 0);
$unite_mesure = trim($_POST['unite_mesure'] ?? 'pièce');
$seuil_minimum = intval($_POST['seuil_minimum'] ?? 5);
$seuil_critique = intval($_POST['seuil_critique'] ?? 2);
$actif = isset($_POST['actif']) ? 1 : 0;

$errors = [];
if (empty($reference)) $errors[] = "La référence est requise";
if (empty($nom)) $errors[] = "Le nom est requis";
if ($prix_vente <= 0) $errors[] = "Le prix de vente doit être supérieur à 0";

if (empty($errors)) {
    try {
        $stmt = $pdo->prepare("
            UPDATE produits 
            SET reference = ?, nom = ?, description = ?, categorie_id = ?, fournisseur_id = ?,
                prix_achat = ?, prix_vente = ?, unite_mesure = ?, seuil_minimum = ?, seuil_critique = ?, actif = ?
            WHERE id = ?
        ");
        $stmt->execute([$reference, $nom, $description, $categorie_id, $fournisseur_id,
                        $prix_achat, $prix_vente, $unite_mesure, $seuil_minimum, $seuil_critique, $actif, $id]);
        $_SESSION['message'] = "Produit modifié avec succès";
    } catch (PDOException $e) {
        $_SESSION['error'] = "Erreur: " . $e->getMessage();
    }
} else {
    $_SESSION['error'] = implode('<br>', $errors);
}

header('Location: produits.php');
exit();
?>