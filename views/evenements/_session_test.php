<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/db.php';

// Basculer de rôle (ADMIN, CLUB, ETUDIANT)
if (isset($_GET['switch_role'])) {
    $role = strtoupper($_GET['switch_role']);

    if ($role === 'ADMIN') {
        $stmt = $pdo->query("SELECT id, nom FROM utilisateur WHERE role = 'ADMIN' LIMIT 1");
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        $_SESSION['user_id'] = $admin ? (int) $admin['id'] : 1;
        $_SESSION['role'] = 'ADMIN';
        $_SESSION['user_nom'] = $admin ? $admin['nom'] : 'Admin AEI';
    } elseif ($role === 'CLUB') {
        $clubId = isset($_GET['club_id']) ? (int) $_GET['club_id'] : 0;
        if ($clubId > 0) {
            $stmt = $pdo->prepare("SELECT u.id, u.nom FROM utilisateur u JOIN club c ON c.id = u.id WHERE u.id = :id AND u.role = 'CLUB'");
            $stmt->execute([':id' => $clubId]);
            $club = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $stmt = $pdo->query("SELECT u.id, u.nom FROM utilisateur u JOIN club c ON c.id = u.id WHERE u.role = 'CLUB' ORDER BY u.nom ASC LIMIT 1");
            $club = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        if ($club) {
            $_SESSION['user_id'] = (int) $club['id'];
            $_SESSION['role'] = 'CLUB';
            $_SESSION['user_nom'] = $club['nom'];
        }
    } elseif ($role === 'ETUDIANT') {
        $stmt = $pdo->query("SELECT u.id, CONCAT(e.prenom, ' ', u.nom) AS nom_complet FROM utilisateur u JOIN etudiant e ON e.id = u.id WHERE u.role = 'ETUDIANT' LIMIT 1");
        $etudiant = $stmt->fetch(PDO::FETCH_ASSOC);
        $_SESSION['user_id'] = $etudiant ? (int) $etudiant['id'] : 3;
        $_SESSION['role'] = 'ETUDIANT';
        $_SESSION['user_nom'] = $etudiant ? $etudiant['nom_complet'] : 'Étudiant Test';
    }
}

// Valeur par défaut au premier chargement
if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
    $stmt = $pdo->query("SELECT u.id, u.nom FROM utilisateur u JOIN club c ON c.id = u.id WHERE u.role = 'CLUB' ORDER BY u.nom ASC LIMIT 1");
    $club = $stmt->fetch(PDO::FETCH_ASSOC);
    $_SESSION['user_id'] = $club ? (int) $club['id'] : 2;
    $_SESSION['role'] = 'CLUB';
    $_SESSION['user_nom'] = $club ? $club['nom'] : 'Club';
}