<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requireRole($role) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../login.php');
        exit();
    }
    
    global $pdo;
    $stmt = $pdo->prepare("SELECT role FROM utilisateurs WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $userRole = $stmt->fetchColumn();
    
    if (strtolower($userRole) !== strtolower($role)) {
        die("Accès non autorisé. Rôle requis : $role");
    }
}

function requireRoleOuSuperieur($roleMin) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../login.php');
        exit();
    }
    
    global $pdo;
    $stmt = $pdo->prepare("SELECT role FROM utilisateurs WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $userRole = strtolower($stmt->fetchColumn());
    
    $roles = ['magasinier', 'gestionnaire', 'admin'];
    $currentLevel = array_search($userRole, $roles);
    $requiredLevel = array_search(strtolower($roleMin), $roles);
    
    if ($currentLevel === false || $currentLevel < $requiredLevel) {
        die("Accès non autorisé. Niveau requis : $roleMin");
    }
}

function isAdmin() {
    if (!isset($_SESSION['user_id'])) return false;
    global $pdo;
    $stmt = $pdo->prepare("SELECT role FROM utilisateurs WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $role = $stmt->fetchColumn();
    return strtolower($role) === 'admin';
}

function isGestionnaire() {
    if (!isset($_SESSION['user_id'])) return false;
    global $pdo;
    $stmt = $pdo->prepare("SELECT role FROM utilisateurs WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $role = $stmt->fetchColumn();
    return strtolower($role) === 'gestionnaire';
}

function isMagasinier() {
    if (!isset($_SESSION['user_id'])) return false;
    global $pdo;
    $stmt = $pdo->prepare("SELECT role FROM utilisateurs WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $role = $stmt->fetchColumn();
    return strtolower($role) === 'magasinier';
}
?>